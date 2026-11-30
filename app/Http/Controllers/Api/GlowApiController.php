<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Sensor;
use App\Models\SoilReading;
use App\Models\EnvironmentReading;
use App\Models\ReservoirReading;
use App\Models\IrrigationCommand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Services\GlowExpertSystem;
use App\Services\HistoricalAnalyzer;

class GlowApiController extends Controller {
 public function devices(){ return response()->json(['data'=>Device::orderBy('name')->get(['device_key','name','location'])]); }
 public function dashboard(string $deviceKey){
  $d=Device::with('sensors')->where('device_key',$deviceKey)->firstOrFail();
  $online=config('glow.demo_mode') || ($d->last_seen_at && $d->last_seen_at->diffInSeconds(now())<=config('glow.device_online_seconds'));
  $soil=$d->sensors->where('type','soil_moisture')->where('is_active',true)->map(function($s){
   $last=$s->soilReadings()->latest('recorded_at')->first(); $prev=$s->soilReadings()->latest('recorded_at')->skip(1)->first(); 
  $v = $last?->moisture;
$raw = $last?->adc_raw;

$status = $raw === null || $raw < 50
    ? 'unavailable'
    : ($raw > config('glow.dry_adc_threshold')
        ? 'dry'
        : ($raw < config('glow.wet_adc_threshold')
            ? 'wet'
            : 'normal'));
   return ['sensor_key'=>$s->sensor_key,'name'=>$s->name,'moisture'=>$v,'adc_raw'=>$last?->adc_raw,'status'=>$status,'trend'=>($last&&$prev)?round($last->moisture-$prev->moisture,1):null,'recorded_at'=>$last?->recorded_at?->toIso8601String()];
  })->values();
  $env=$d->environmentReadings()->latest('recorded_at')->first(); $res=$d->reservoirReadings()->latest('recorded_at')->first();
  return response()->json(['device'=>['device_key'=>$d->device_key,'name'=>$d->name,'location'=>$d->location,'online'=>(bool)$online,'last_seen_at'=>$d->last_seen_at?->toIso8601String(),'pump_is_on'=>$d->pump_is_on,'irrigation_mode'=>$d->irrigation_mode,'rssi'=>$d->rssi],
   'soil_sensors'=>$soil,'environment'=>$env?['temperature'=>$env->temperature,'air_humidity'=>$env->air_humidity,'recorded_at'=>$env->recorded_at?->toIso8601String()]:null,
   'reservoir'=>$res?['available'=>$res->available,'recorded_at'=>$res->recorded_at?->toIso8601String()]:null,'demo_mode'=>(bool)config('glow.demo_mode'),'thresholds'=>['dry'=>(float)config('glow.dry_threshold'),'wet'=>(float)config('glow.wet_threshold')]]);
 }

public function expertAnalysis(
    string $deviceKey,
    GlowExpertSystem $expertSystem,
    HistoricalAnalyzer $historicalAnalyzer
) {
    $dashboard = $this->dashboard($deviceKey);
    $data = $dashboard->getData(true);

    $device = $data['device'] ?? [];
    $sensors = $data['soil_sensors'] ?? [];
    $environment = $data['environment'] ?? null;
    $reservoir = $data['reservoir'] ?? null;

    $deviceRecord = Device::where('device_key', $deviceKey)->firstOrFail();
    $historical = [];

    foreach ($deviceRecord->sensors()
        ->where('type', 'soil_moisture')
        ->where('is_active', true)
        ->orderBy('sensor_key')
        ->get() as $sensor) {
        $readings = SoilReading::query()
            ->where('device_id', $deviceRecord->id)
            ->where('sensor_id', $sensor->id)
            ->whereBetween('moisture', [0, 100])
            ->orderByDesc('recorded_at')
            ->limit(30)
            ->get(['moisture', 'recorded_at'])
            ->map(fn ($reading) => [
                'moisture' => $reading->moisture,
                'recorded_at' => $reading->recorded_at,
            ])
            ->all();

        $historical[$sensor->sensor_key] = $historicalAnalyzer->analyze($readings);
    }

    $result = $expertSystem->analyze(
        $sensors,
        $environment,
        $reservoir,
        (bool) ($device['online'] ?? false),
        (float) config('glow.dry_threshold'),
        (float) config('glow.wet_threshold'),
        $historical
    );

    return response()->json([
        'device_key' => $deviceKey,
        'analyzed_at' => now()->toIso8601String(),
        'analysis' => $result,
    ]);
}

 public function history(Request $request,string $deviceKey){
  $d=Device::where('device_key',$deviceKey)->firstOrFail(); $range=$request->query('range','24h');
  if(!in_array($range,['24h','7d','30d'],true)) return response()->json(['message'=>'Rentang tidak valid'],422);
  $start=now()->subHours(24); if($range==='7d')$start=now()->subDays(7); if($range==='30d')$start=now()->subDays(30);
  $fmt=$range==='30d'?'%Y-%m-%d':'%Y-%m-%d %H:00:00';
  $rows=DB::table('soil_readings')->join('sensors','soil_readings.sensor_id','=','sensors.id')->where('soil_readings.device_id',$d->id)->where('soil_readings.recorded_at','>=',$start)->selectRaw("DATE_FORMAT(soil_readings.recorded_at,'{$fmt}') bucket,sensors.sensor_key,AVG(soil_readings.moisture) value")->groupBy('bucket','sensors.sensor_key')->orderBy('bucket')->get();
  $labels=$rows->pluck('bucket')->unique()->values(); $keys=$d->sensors()->where('type','soil_moisture')->where('is_active',true)->orderBy('sensor_key')->pluck('sensor_key');
  $sets=$keys->map(function($key)use($rows,$labels){$map=$rows->where('sensor_key',$key)->keyBy('bucket');return ['sensor_key'=>$key,'label'=>str_replace('SM-','Sensor ',$key),'data'=>$labels->map(fn($l)=>isset($map[$l])?round((float)$map[$l]->value,1):null)->values()];});
  return response()->json(['labels'=>$labels,'datasets'=>$sets,'threshold'=>(float)config('glow.dry_threshold'),'range'=>$range]);
 }
 public function telemetry(Request $request){
  $d=$request->attributes->get('glowDevice');
  $v=$request->validate(['soil_sensors'=>'required|array|min:1','soil_sensors.*.sensor_key'=>'required|string|max:50','soil_sensors.*.adc_raw'=>'required|integer|min:0|max:4095','soil_sensors.*.moisture'=>'required|numeric|min:0|max:100','environment.temperature'=>'nullable|numeric|between:-10,80','environment.air_humidity'=>'nullable|numeric|between:0,100','reservoir.available'=>'nullable|boolean','actuator.pump_on'=>'nullable|boolean','actuator.mode'=>'nullable|in:automatic,manual','actuator.rssi'=>'nullable|integer|between:-120,0']);
  $at=now(); foreach($v['soil_sensors'] as $item){$s=Sensor::firstOrCreate(['device_id'=>$d->id,'sensor_key'=>$item['sensor_key']],['name'=>str_replace('SM-','Sensor ',$item['sensor_key']),'type'=>'soil_moisture','is_active'=>true]);SoilReading::create(['device_id'=>$d->id,'sensor_id'=>$s->id,'adc_raw'=>$item['adc_raw'],'moisture'=>$item['moisture'],'recorded_at'=>$at]);}
  if(data_get($v,'environment.temperature')!==null && data_get($v,'environment.air_humidity')!==null) EnvironmentReading::create(['device_id'=>$d->id,'temperature'=>data_get($v,'environment.temperature'),'air_humidity'=>data_get($v,'environment.air_humidity'),'recorded_at'=>$at]);
  if(data_get($v,'reservoir.available')!==null) ReservoirReading::create(['device_id'=>$d->id,'available'=>data_get($v,'reservoir.available'),'recorded_at'=>$at]);
  $a=$v['actuator']??[]; $d->update(['last_seen_at'=>$at,'pump_is_on'=>$a['pump_on']??$d->pump_is_on,'irrigation_mode'=>$a['mode']??$d->irrigation_mode,'rssi'=>$a['rssi']??$d->rssi]);
  return response()->json(['message'=>'Telemetri diterima','recorded_at'=>$at->toIso8601String()],201);
 }
 public function requestWater(string $deviceKey){
  $d=Device::where('device_key',$deviceKey)->firstOrFail();
  if(config('glow.demo_mode')){IrrigationCommand::create(['device_id'=>$d->id,'command_key'=>(string)Str::uuid(),'source'=>'web_demo','duration_seconds'=>config('glow.default_irrigation_seconds'),'status'=>'simulated','reason'=>'Mode demo; pompa fisik tidak diaktifkan.','requested_at'=>now()]);return response()->json(['status'=>'simulated','message'=>'Simulasi dicatat. Pompa fisik tidak diaktifkan.']);}
  if(!config('glow.web_control_enabled')) return response()->json(['message'=>'Kontrol website belum diaktifkan. Tambahkan autentikasi operator sebelum kontrol pompa dibuka.'],403);
  $online=config('glow.demo_mode') || ($d->last_seen_at && $d->last_seen_at->diffInSeconds(now())<=config('glow.device_online_seconds')); $res=$d->reservoirReadings()->latest('recorded_at')->first();
  if(!$online)return response()->json(['message'=>'ESP32 sedang offline.'],409); if(!$res||!$res->available)return response()->json(['message'=>'Air reservoir tidak tersedia atau belum diketahui.'],409);
  $c=IrrigationCommand::create(['device_id'=>$d->id,'command_key'=>(string)Str::uuid(),'source'=>'web','duration_seconds'=>config('glow.default_irrigation_seconds'),'status'=>'pending','requested_at'=>now()]);
  return response()->json(['status'=>'pending','command_id'=>$c->id,'message'=>'Permintaan tercatat; menunggu validasi ESP32.'],202);
 }
 public function nextCommand(Request $request){$d=$request->attributes->get('glowDevice');$c=$d->irrigationCommands()->where('status','pending')->oldest('requested_at')->first();return response()->json(['command'=>$c?['id'=>$c->id,'command_key'=>$c->command_key,'duration_seconds'=>$c->duration_seconds,'source'=>$c->source]:null]);}
 public function ackCommand(Request $request,string $deviceKey,int $commandId){return $this->updateCommand($request,$commandId,['accepted','rejected'], 'acknowledged_at');}
 public function completeCommand(Request $request,string $deviceKey,int $commandId){return $this->updateCommand($request,$commandId,['completed','failed'], 'completed_at');}
 private function updateCommand(Request $request,int $commandId,array $allowed,string $timeField){$d=$request->attributes->get('glowDevice');$v=$request->validate(['status'=>['required',Rule::in($allowed)],'reason'=>'nullable|string|max:500']);$c=$d->irrigationCommands()->findOrFail($commandId);$c->update(['status'=>$v['status'],'reason'=>$v['reason']??null,$timeField=>now()]);return response()->json(['status'=>$c->status,'message'=>'Status perintah diperbarui']);}
}