<?php
namespace App\Http\Middleware;
use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
class AuthenticateGlowDevice {
 public function handle(Request $request, Closure $next) {
  $device=Device::where('device_key',(string)$request->route('deviceKey'))->first();
  $token=(string)$request->header('X-DEVICE-TOKEN','');
  if(!$device || $token==='' || !Hash::check($token,$device->api_token)) return response()->json(['message'=>'Perangkat tidak terautentikasi.'],401);
  $request->attributes->set('glowDevice',$device);
  return $next($request);
 }
}
