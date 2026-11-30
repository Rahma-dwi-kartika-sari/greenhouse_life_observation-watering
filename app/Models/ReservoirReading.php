<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ReservoirReading extends Model {
 public $timestamps=false;
 protected $fillable=['device_id','available','recorded_at'];
 protected function casts(): array { return ['available'=>'boolean','recorded_at'=>'datetime']; }
}
