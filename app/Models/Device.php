<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Device extends Model {
 protected $fillable=['device_key','name','location','api_token','last_seen_at','pump_is_on','irrigation_mode','rssi'];
 protected $hidden=['api_token'];
 protected function casts(): array { return ['last_seen_at'=>'datetime','pump_is_on'=>'boolean']; }
 public function sensors(){return $this->hasMany(Sensor::class);}
 public function soilReadings(){return $this->hasMany(SoilReading::class);}
 public function environmentReadings(){return $this->hasMany(EnvironmentReading::class);}
 public function reservoirReadings(){return $this->hasMany(ReservoirReading::class);}
 public function irrigationCommands(){return $this->hasMany(IrrigationCommand::class);}
}
