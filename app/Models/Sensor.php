<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Sensor extends Model {
 protected $fillable=['device_id','sensor_key','name','type','is_active'];
 protected function casts(): array { return ['is_active'=>'boolean']; }
 public function soilReadings(){return $this->hasMany(SoilReading::class);}
}
