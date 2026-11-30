<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class EnvironmentReading extends Model {
 public $timestamps=false;
 protected $fillable=['device_id','temperature','air_humidity','recorded_at'];
 protected function casts(): array { return ['temperature'=>'float','air_humidity'=>'float','recorded_at'=>'datetime']; }
}
