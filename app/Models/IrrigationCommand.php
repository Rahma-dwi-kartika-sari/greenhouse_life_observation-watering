<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class IrrigationCommand extends Model {
 protected $fillable=['device_id','command_key','source','duration_seconds','status','reason','requested_at','acknowledged_at','completed_at'];
 protected function casts(): array { return ['requested_at'=>'datetime','acknowledged_at'=>'datetime','completed_at'=>'datetime']; }
}
