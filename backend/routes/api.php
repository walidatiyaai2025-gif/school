<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\DeviceController;use App\Http\Controllers\Api\ConfigController;
Route::middleware('installed')->prefix('v1')->group(function(){
 Route::post('documents/convert',[\App\Http\Controllers\Api\OfficeConversionController::class,'convert'])->middleware('throttle:3,1');
 Route::get('config',ConfigController::class)->middleware('throttle:60,1');
 Route::get('app-news',\App\Http\Controllers\Api\AppNewsController::class)->middleware('throttle:60,1');
 Route::get('facts',\App\Http\Controllers\Api\DailyFactController::class)->middleware('throttle:60,1');
 // Google AdMob sends a signed GET; do not protect the callback with CSRF.
 Route::get('ads/rewarded/ssv', [\App\Http\Controllers\Api\RewardedSsvController::class,'callback'])->middleware('throttle:120,1');
 Route::post('ads/rewarded/attempt', [\App\Http\Controllers\Api\RewardedSsvController::class,'issue'])->middleware('throttle:30,1');
 Route::get('ads/rewarded/status/{token}', [\App\Http\Controllers\Api\RewardedSsvController::class,'status'])->middleware('throttle:60,1');

 Route::post('device/register',[DeviceController::class,'register'])->middleware('throttle:10,1');
 Route::post('device/heartbeat',[DeviceController::class,'heartbeat'])->middleware('throttle:30,1');
 Route::delete('device',[DeviceController::class,'delete'])->middleware('throttle:10,1');
});


// Student API: bearer sessions are server-revocable, one active session/student.
Route::middleware('installed')->prefix('v1/homework')->group(function(){
 Route::post('/access',[\App\Http\Controllers\Homework\StudentAccessController::class,'apiRedeem'])->middleware('throttle:10,1');
 Route::post('/login',[\App\Http\Controllers\Homework\StudentController::class,'apiLogin'])->middleware('throttle:8,1');
 Route::get('/me',[\App\Http\Controllers\Homework\StudentController::class,'apiMe'])->middleware('throttle:60,1');
 Route::get('/assignments',[\App\Http\Controllers\Homework\StudentController::class,'apiAssignments'])->middleware('throttle:60,1');
 Route::get('/assignments/{assignment}',[\App\Http\Controllers\Homework\StudentController::class,'apiShow'])->middleware('throttle:60,1');
 Route::post('/assignments/{assignment}/submit',[\App\Http\Controllers\Homework\StudentController::class,'apiSubmit'])->middleware('throttle:15,1');
 Route::get('/notifications',[\App\Http\Controllers\Homework\StudentController::class,'apiNotices'])->middleware('throttle:60,1');
 Route::post('/notifications/token',[\App\Http\Controllers\Homework\StudentController::class,'apiPushToken'])->middleware('throttle:10,1');
 Route::post('/logout',[\App\Http\Controllers\Homework\StudentController::class,'apiLogout'])->middleware('throttle:20,1');
});

// Separate IP budgets by operation; browsing cannot consume email, submission or admin quotas.
Route::middleware('installed')->prefix('v1/practice')->group(function(){
 $controller=\App\Http\Controllers\Api\PublicPracticeController::class;
 Route::get('catalog',[$controller,'catalog'])->middleware('throttle:60,1,practice-catalog');
 Route::post('profile',[$controller,'deviceProfile'])->middleware('throttle:10,1,practice-device-profile');
 Route::put('profile/email',[$controller,'changeDeviceEmail'])->middleware('throttle:5,1,practice-device-email');
 Route::post('email/request',[$controller,'requestCode'])->middleware('throttle:5,1,practice-email-send');
 Route::post('email/verify',[$controller,'verifyCode'])->middleware('throttle:10,1,practice-email-verify');
 Route::post('email/change/request',[$controller,'requestChange'])->middleware('throttle:5,1,practice-email-send');
 Route::post('email/change/verify',[$controller,'verifyChange'])->middleware('throttle:10,1,practice-email-verify');
 Route::get('me',[$controller,'me'])->middleware('throttle:60,1,practice-profile');
 Route::delete('me',[$controller,'delete'])->middleware('throttle:5,1,practice-delete');
 Route::get('attempts',[$controller,'history'])->middleware('throttle:60,1,practice-history');
 Route::post('attempts',[$controller,'start'])->middleware('throttle:15,1,practice-start');
 Route::get('attempts/{attempt}',[$controller,'show'])->whereNumber('attempt')->middleware('throttle:60,1,practice-detail');
 Route::delete('attempts/{attempt}',[$controller,'abandon'])->whereNumber('attempt')->middleware('throttle:15,1,practice-discard');
 Route::post('attempts/{attempt}/submit',[$controller,'submit'])->whereNumber('attempt')->middleware('throttle:15,1,practice-submit');
 Route::get('achievement',[$controller,'achievement'])->middleware('throttle:30,1,practice-achievement');
 Route::get('favorites',[$controller,'favorites'])->middleware('throttle:60,1,practice-favorites-read');
 Route::put('items/{item}/favorite',[$controller,'favorite'])->whereNumber('item')->middleware('throttle:60,1,practice-favorites-write');
 Route::delete('favorites/{question}',[$controller,'removeFavorite'])->whereNumber('question')->middleware('throttle:60,1,practice-favorites-write');
 Route::put('items/{item}/like',[$controller,'like'])->whereNumber('item')->middleware('throttle:60,1,practice-likes');
 Route::post('items/{item}/report',[$controller,'reportQuestion'])->whereNumber('item')->middleware('throttle:20,1,practice-question-reports');
 Route::put('goal',[$controller,'goal'])->middleware('throttle:15,1,practice-goal');
});
