<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SoilReading extends Model {
 public $timestamps=false;
 protected $fillable=['device_id','sensor_id','adc_raw','moisture','recorded_at'];
 protected function casts(): array { return ['moisture'=>'float','recorded_at'=>'datetime']; }
}
