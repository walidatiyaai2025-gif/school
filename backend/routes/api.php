<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\DeviceController;use App\Http\Controllers\Api\ConfigController;
Route::middleware('installed')->prefix('v1')->group(function(){
 Route::post('documents/convert',[\App\Http\Controllers\Api\OfficeConversionController::class,'convert'])->middleware('throttle:3,1');
 Route::get('config',ConfigController::class)->middleware('throttle:60,1');
 // Google AdMob sends a signed GET; do not protect the callback with CSRF.
 Route::get('ads/rewarded/ssv', [\App\Http\Controllers\Api\RewardedSsvController::class,'callback'])->middleware('throttle:120,1');
 Route::post('ads/rewarded/attempt', [\App\Http\Controllers\Api\RewardedSsvController::class,'issue'])->middleware('throttle:30,1');
 Route::get('ads/rewarded/status/{token}', [\App\Http\Controllers\Api\RewardedSsvController::class,'status'])->middleware('throttle:60,1');

 Route::post('device/register',[DeviceController::class,'register'])->middleware('throttle:10,1');
 Route::post('device/heartbeat',[DeviceController::class,'heartbeat'])->middleware('throttle:30,1');
 Route::delete('device',[DeviceController::class,'delete'])->middleware('throttle:10,1');
});
