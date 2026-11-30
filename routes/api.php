<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\GlowApiController;
use App\Http\Middleware\AuthenticateGlowDevice;
Route::get('/devices', [GlowApiController::class, 'devices']);
Route::get('/dashboard/{deviceKey}', [GlowApiController::class, 'dashboard']);
Route::get(
    '/expert-analysis/{deviceKey}',
    [GlowApiController::class, 'expertAnalysis']
);
Route::get('/history/{deviceKey}', [GlowApiController::class, 'history']);Route::middleware(AuthenticateGlowDevice::class)->group(function () {
    Route::post('/telemetry/{deviceKey}', [GlowApiController::class, 'telemetry']);
    Route::get('/devices/{deviceKey}/commands/next', [GlowApiController::class, 'nextCommand']);
    Route::post('/devices/{deviceKey}/commands/{commandId}/ack', [GlowApiController::class, 'ackCommand']);
    Route::post('/devices/{deviceKey}/commands/{commandId}/complete', [GlowApiController::class, 'completeCommand']);
});
