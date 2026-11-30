<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('devices',function(Blueprint $t){$t->id();$t->string('device_key',80)->unique();$t->string('name');$t->string('location')->nullable();$t->string('api_token');$t->timestamp('last_seen_at')->nullable();$t->boolean('pump_is_on')->default(false);$t->string('irrigation_mode')->default('automatic');$t->smallInteger('rssi')->nullable();$t->timestamps();});
  Schema::create('sensors',function(Blueprint $t){$t->id();$t->foreignId('device_id')->constrained()->cascadeOnDelete();$t->string('sensor_key',50);$t->string('name');$t->string('type')->default('soil_moisture');$t->boolean('is_active')->default(true);$t->timestamps();$t->unique(['device_id','sensor_key']);});
  Schema::create('soil_readings',function(Blueprint $t){$t->id();$t->foreignId('device_id')->constrained()->cascadeOnDelete();$t->foreignId('sensor_id')->constrained()->cascadeOnDelete();$t->unsignedSmallInteger('adc_raw');$t->decimal('moisture',5,2);$t->timestamp('recorded_at')->index();$t->index(['device_id','sensor_id','recorded_at']);});
  Schema::create('environment_readings',function(Blueprint $t){$t->id();$t->foreignId('device_id')->constrained()->cascadeOnDelete();$t->decimal('temperature',5,2);$t->decimal('air_humidity',5,2);$t->timestamp('recorded_at')->index();$t->index(['device_id','recorded_at']);});
  Schema::create('reservoir_readings',function(Blueprint $t){$t->id();$t->foreignId('device_id')->constrained()->cascadeOnDelete();$t->boolean('available');$t->timestamp('recorded_at')->index();$t->index(['device_id','recorded_at']);});
  Schema::create('irrigation_commands',function(Blueprint $t){$t->id();$t->foreignId('device_id')->constrained()->cascadeOnDelete();$t->uuid('command_key')->unique();$t->string('source')->default('web');$t->unsignedSmallInteger('duration_seconds')->default(2);$t->string('status')->default('pending')->index();$t->string('reason',500)->nullable();$t->timestamp('requested_at')->index();$t->timestamp('acknowledged_at')->nullable();$t->timestamp('completed_at')->nullable();$t->timestamps();$t->index(['device_id','status','requested_at']);});
 }
 public function down(): void {Schema::dropIfExists('irrigation_commands');Schema::dropIfExists('reservoir_readings');Schema::dropIfExists('environment_readings');Schema::dropIfExists('soil_readings');Schema::dropIfExists('sensors');Schema::dropIfExists('devices');}
};
