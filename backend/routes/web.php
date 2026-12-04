<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CampaignController;use App\Http\Controllers\Admin\AdsController;
use App\Http\Controllers\Admin\SystemUpdateController;
use App\Http\Controllers\Admin\FirebaseSettingsController;
use App\Http\Controllers\Admin\StoreReportController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\MarketingImageController;
use App\Http\Controllers\Admin\MarketingController as AdminMarketingController;
Route::get('/',fn()=>view('legal.home'));
Route::view('/privacy','legal.privacy')->name('privacy');
Route::view('/terms','legal.terms');
Route::view('/support','legal.support');
Route::view('/data-deletion','legal.data-deletion')->name('data-deletion');
Route::view('/delete-account','legal.data-deletion'); // No consumer accounts: explain local and device-data deletion.
Route::middleware('installed')->prefix('admin')->name('admin.')->group(function(){
 Route::get('login',[AuthController::class,'loginPage'])->name('login');
 Route::post('login',[AuthController::class,'login'])->middleware('throttle:5,1')->name('login.submit');
 Route::middleware('admin')->group(function(){
  Route::get('/',[DashboardController::class,'index'])->name('dashboard');
  Route::post('campaigns',[CampaignController::class,'create'])->name('campaign.create');
  Route::post('campaigns/{campaign}/send',[CampaignController::class,'send'])->name('campaign.send');
  Route::post('queue/process',[CampaignController::class,'process'])->name('queue.process');
  Route::post('store-report/import',[StoreReportController::class,'import'])->name('store.import');
  Route::get('marketing',[AdminMarketingController::class,'index'])->name('marketing');
  Route::post('marketing/save',[AdminMarketingController::class,'save'])->name('marketing.save');
  Route::post('marketing/media/upload',[AdminMarketingController::class,'upload'])->middleware('throttle:12,1')->name('marketing.media.upload');
  Route::post('marketing/publish',[AdminMarketingController::class,'publish'])->name('marketing.publish');
  Route::get('marketing/preview/{locale}/{slug}',[AdminMarketingController::class,'preview'])->name('marketing.preview');
  Route::get('ads',[AdsController::class,'index'])->name('ads');
  Route::post('ads',[AdsController::class,'save'])->name('ads.save');
  Route::post('ads/policy',[AdsController::class,'policy'])->middleware('throttle:5,1')->name('ads.policy');
  Route::post('ads/sellers',[AdsController::class,'sellers'])->name('ads.sellers');
  Route::get('firebase',[FirebaseSettingsController::class,'index'])->name('firebase.index');
  Route::post('firebase',[FirebaseSettingsController::class,'save'])->middleware('throttle:3,1')->name('firebase.save');
  Route::post('firebase/verify',[FirebaseSettingsController::class,'verify'])->middleware('throttle:3,1')->name('firebase.verify');
  Route::post('firebase/remove',[FirebaseSettingsController::class,'remove'])->middleware('throttle:3,1')->name('firebase.remove');
  Route::get('system-updates',[SystemUpdateController::class,'index'])->name('updates');
  Route::post('system-updates/verify',[SystemUpdateController::class,'verify'])->middleware('throttle:5,1')->name('updates.verify');
  Route::post('system-updates/backup',[SystemUpdateController::class,'backup'])->middleware('throttle:2,1')->name('updates.backup');
  Route::post('system-updates/install',[SystemUpdateController::class,'install'])->middleware('throttle:2,1')->name('updates.install');
  Route::post('system-updates/backup/verify',[SystemUpdateController::class,'verifyBackup'])->middleware('throttle:5,1')->name('updates.backup.verify');
  Route::get('system-updates/backup/{id}/download',[SystemUpdateController::class,'downloadBackup'])->middleware('throttle:5,1')->name('updates.backup.download');
  Route::post('logout',[AuthController::class,'logout'])->name('logout');
 });
});

// Keep locale routes after all fixed legal/admin paths.
Route::get('/marketing-illustrations/{name}.svg',[MarketingImageController::class,'illustration'])->where('name','[a-z]+')->name('marketing.illustration');
Route::get('/marketing-media/{token}',[MarketingImageController::class,'uploaded'])->where('token','[a-f0-9]{32}')->name('marketing.media');
Route::get('/sitemap.xml',[MarketingController::class,'sitemap'])->name('marketing.sitemap');
Route::get('/{locale}',[MarketingController::class,'page'])->where('locale','ar|en|id|hi|pt-BR|es-419|vi|bn|tr|ur|th|fr|de|fil')->name('marketing.home');
Route::get('/{locale}/{slug}',[MarketingController::class,'page'])->where(['locale'=>'ar|en|id|hi|pt-BR|es-419|vi|bn|tr|ur|th|fr|de|fil','slug'=>'[a-z0-9-]+'])->name('marketing.page');
