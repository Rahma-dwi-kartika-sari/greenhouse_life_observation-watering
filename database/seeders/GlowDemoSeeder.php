<?php
namespace Database\Seeders;
use App\Models\Device;use App\Models\Sensor;use App\Models\SoilReading;use App\Models\EnvironmentReading;use App\Models\ReservoirReading;
use Illuminate\Database\Seeder;use Illuminate\Support\Facades\Hash;use Illuminate\Support\Carbon;
class GlowDemoSeeder extends Seeder {
 public function run(): void {
  $d=Device::updateOrCreate(['device_key'=>'ESP32-01'],['name'=>'ESP32-01 (Blok A)','location'=>'Greenhouse Blok A','api_token'=>Hash::make('glow-demo-device-token-change-me'),'last_seen_at'=>now(),'pump_is_on'=>false,'irrigation_mode'=>'automatic','rssi'=>-62]);
  $d->soilReadings()->delete();$d->environmentReadings()->delete();$d->reservoirReadings()->delete();
  $defs=[['SM-01','Sensor 01',68,62.4,2140],['SM-02','Sensor 02',64,82.5,1820],['SM-03','Sensor 03',55,38.5,3120]];
  foreach($defs as [$key,$name,$start,$end,$adc]){
   $s=Sensor::updateOrCreate(['device_id'=>$d->id,'sensor_key'=>$key],['name'=>$name,'type'=>'soil_moisture','is_active'=>true]);
   for($i=0;$i<=720;$i++){$p=$i/720;$v=$start+(($end-$start)*$p)+((sin($i/19)*1.1+cos($i/37)*.55)*(1-$p));if($i===720)$v=$end;$raw=$i===720?$adc:(int)round(4095-($v/100*3000));SoilReading::create(['device_id'=>$d->id,'sensor_id'=>$s->id,'adc_raw'=>max(0,min(4095,$raw)),'moisture'=>round(max(0,min(100,$v)),1),'recorded_at'=>Carbon::now()->subHours(720-$i)]);}
  }
  for($i=0;$i<=720;$i++){$p=$i/720;$temp=26.5+1.3*$p+sin($i/31)*.8;$hum=68+3.5*$p+cos($i/27)*2.2;if($i===720){$temp=27.8;$hum=71.5;}EnvironmentReading::create(['device_id'=>$d->id,'temperature'=>round($temp,1),'air_humidity'=>round($hum,1),'recorded_at'=>Carbon::now()->subHours(720-$i)]);ReservoirReading::create(['device_id'=>$d->id,'available'=>true,'recorded_at'=>Carbon::now()->subHours(720-$i)]);}
 }
}
