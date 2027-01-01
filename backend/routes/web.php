<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CampaignController;use App\Http\Controllers\Admin\AdsController;
use App\Http\Controllers\Admin\SystemUpdateController;
use App\Http\Controllers\Admin\DailyFactController;
use App\Http\Controllers\Admin\FirebaseSettingsController;
use App\Http\Controllers\Admin\StoreReportController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\MarketingImageController;
use App\Http\Controllers\Admin\MarketingController as AdminMarketingController;
Route::get('/',fn()=>view('legal.home'));
Route::get('/ads.txt',[\App\Http\Controllers\WebAdsController::class,'sellers'])->name('web.ads.sellers');
Route::get('/{locale}/images-to-pdf',fn(string $locale)=>response()->view('tools.images-to-pdf',compact('locale'))->header('Referrer-Policy','no-referrer'))->whereIn('locale',array_keys(\App\Services\MarketingPages::locales()))->name('web.images-to-pdf');
Route::redirect('/images-to-pdf','/en/images-to-pdf',301);
Route::view('/privacy','legal.privacy')->name('privacy');
Route::view('/terms','legal.terms');
Route::view('/support','legal.support');
Route::view('/data-deletion','legal.data-deletion')->name('data-deletion');
Route::view('/delete-account','legal.data-deletion'); // Explain both local-only PDFs and optional teacher-managed Homework accounts.
Route::middleware('installed')->prefix('admin')->name('admin.')->group(function(){
 Route::get('login',[AuthController::class,'loginPage'])->name('login');
 Route::post('login',[AuthController::class,'login'])->middleware('throttle:5,1')->name('login.submit');
 Route::middleware('admin')->group(function(){
  Route::get('/',[DashboardController::class,'index'])->name('dashboard');
  Route::get('app-news',[\App\Http\Controllers\Admin\AppNewsController::class,'index'])->name('app-news.index');
  Route::get('daily-facts',[DailyFactController::class,'index'])->name('daily-facts.index');
  Route::get('notifications',[\App\Http\Controllers\Admin\NotificationLogController::class,'index'])->name('notifications.index');
  Route::get('notifications/{send}',[\App\Http\Controllers\Admin\NotificationLogController::class,'show'])->whereNumber('send')->name('notifications.show');
  Route::post('notifications/test-devices',[\App\Http\Controllers\Admin\TestDeviceController::class,'update'])->middleware('throttle:20,1,notification-test-devices')->name('notifications.test-devices');
  Route::post('notifications/test-send',[\App\Http\Controllers\Admin\TestSendController::class,'send'])->middleware('throttle:5,1,notification-test-send')->name('notifications.test-send');
  Route::post('notifications/{send}/retry',[\App\Http\Controllers\Admin\RetryNotificationController::class,'__invoke'])->whereNumber('send')->middleware('throttle:10,1,notification-retry')->name('notifications.retry');
  Route::post('daily-facts/settings',[DailyFactController::class,'settings'])->name('daily-facts.settings');
  Route::post('daily-facts',[DailyFactController::class,'save'])->name('daily-facts.create');
  Route::post('daily-facts/{fact}',[DailyFactController::class,'save'])->whereNumber('fact')->name('daily-facts.update');
  Route::delete('daily-facts/{fact}',[DailyFactController::class,'destroy'])->whereNumber('fact')->name('daily-facts.destroy');
  Route::prefix('practice')->name('practice.')->group(function(){
   $c=\App\Http\Controllers\Admin\PublicPracticeAdminController::class;
   $i=\App\Http\Controllers\Admin\PublicPracticeImportController::class;
   Route::get('/',[$c,'index'])->name('index');
   Route::post('settings',[$c,'settings'])->name('settings');
   Route::post('achievement-settings',[$c,'achievementSettings'])->name('achievement-settings');
   Route::post('topics',[$c,'topic'])->name('topic');
   Route::post('topics/{topic}/publish',[$c,'publishTopic'])->whereNumber('topic')->name('publish-topic');
   Route::post('topics/{topic}/publish-all',[$c,'publishAll'])->whereNumber('topic')->name('publish-all');
   Route::post('questions',[$c,'question'])->name('question');
   Route::post('questions/bulk',[$c,'bulkQuestions'])->middleware('throttle:20,1,practice-admin-bulk')->name('bulk-questions');
   Route::post('questions/{question}/resolve-reports',[$c,'resolveQuestionReports'])->whereNumber('question')->middleware('throttle:30,1,practice-resolve-reports')->name('resolve-reports');
   Route::post('questions/{question}/publish',[$c,'publishQuestion'])->whereNumber('question')->name('publish-question');
   Route::get('students',[$c,'students'])->name('students');
   Route::get('content', [\App\Http\Controllers\Admin\PublicPracticeContentController::class,'index'])->name('content');
   Route::get('reports',[\App\Http\Controllers\Admin\PublicPracticeReportController::class,'index'])->name('reports');
   Route::get('reports/export',[\App\Http\Controllers\Admin\PublicPracticeReportController::class,'export'])->middleware('throttle:10,1,practice-admin-reports-export')->name('reports.export');
   Route::get('students/{student}',[$c,'student'])->whereNumber('student')->name('student');
   Route::get('students/{student}/export',[$c,'exportStudent'])->whereNumber('student')->middleware('throttle:10,1,practice-admin-student-export')->name('student.export');
   Route::get('import/template',[$i,'template'])->name('import.template');
   Route::post('import/preview',[$i,'preview'])->middleware('throttle:60,1,practice-import-preview')->name('import.preview');
   Route::get('import/review',[$i,'review'])->name('import.review');
   Route::post('import/confirm',[$i,'confirm'])->middleware('throttle:60,1,practice-import-confirm')->name('import.confirm');
  });
  Route::post('app-news/settings',[\App\Http\Controllers\Admin\AppNewsController::class,'settings'])->name('app-news.settings');
  Route::post('app-news',[\App\Http\Controllers\Admin\AppNewsController::class,'save'])->name('app-news.create');
  Route::post('app-news/{news}',[\App\Http\Controllers\Admin\AppNewsController::class,'save'])->whereNumber('news')->name('app-news.update');
  Route::delete('app-news/{news}',[\App\Http\Controllers\Admin\AppNewsController::class,'destroy'])->whereNumber('news')->name('app-news.destroy');
  // Read-only Super Admin oversight, never a teacher impersonation endpoint.
  Route::get('homework', [\App\Http\Controllers\Admin\HomeworkOversightController::class,'index'])->name('homework.index');
  Route::get('homework/teachers/{teacher}', [\App\Http\Controllers\Admin\HomeworkOversightController::class,'teacher'])->whereNumber('teacher')->name('homework.teacher');
  Route::get('homework/groups/{group}', [\App\Http\Controllers\Admin\HomeworkOversightController::class,'group'])->whereNumber('group')->name('homework.group');
  Route::get('homework/assignments/{assignment}', [\App\Http\Controllers\Admin\HomeworkOversightController::class,'assignment'])->whereNumber('assignment')->name('homework.assignment');
  Route::post('campaigns',[CampaignController::class,'create'])->name('campaign.create');
  Route::post('campaigns/{campaign}/send',[CampaignController::class,'send'])->name('campaign.send');
  Route::post('queue/process',[CampaignController::class,'process'])->name('queue.process');
  Route::post('store-report/import',[StoreReportController::class,'import'])->name('store.import');
  Route::get('marketing',[AdminMarketingController::class,'index'])->name('marketing');
  Route::post('marketing/save',[AdminMarketingController::class,'save'])->name('marketing.save');
  Route::post('marketing/media/upload',[AdminMarketingController::class,'upload'])->middleware('throttle:12,1')->name('marketing.media.upload');
  Route::post('marketing/publish',[AdminMarketingController::class,'publish'])->name('marketing.publish');
  Route::get('marketing/preview/{locale}/{slug}',[AdminMarketingController::class,'preview'])->name('marketing.preview');
  Route::get('adsense',[\App\Http\Controllers\WebAdsController::class,'index'])->name('adsense');
  Route::get('ads',[AdsController::class,'index'])->name('ads');
  Route::post('ads',[AdsController::class,'save'])->name('ads.save');
  Route::post('ads/policy',[AdsController::class,'policy'])->middleware('throttle:5,1')->name('ads.policy');
  Route::post('ads/web-verification',[\App\Http\Controllers\WebAdsController::class,'save'])->middleware('throttle:10,1,web-ads-verification')->name('ads.web-verification');
  Route::post('ads/sellers',[AdsController::class,'sellers'])->name('ads.sellers');
  Route::get('firebase',[FirebaseSettingsController::class,'index'])->name('firebase.index');
  Route::post('firebase',[FirebaseSettingsController::class,'save'])->middleware('throttle:3,1')->name('firebase.save');
  Route::post('firebase/verify',[FirebaseSettingsController::class,'verify'])->middleware('throttle:3,1')->name('firebase.verify');
  Route::post('firebase/remove',[FirebaseSettingsController::class,'remove'])->middleware('throttle:3,1')->name('firebase.remove');
  Route::get('mobile-updates',[\App\Http\Controllers\Admin\MobileUpdatePolicyController::class,'index'])->name('mobile-updates.index');
  Route::post('mobile-updates',[\App\Http\Controllers\Admin\MobileUpdatePolicyController::class,'save'])->middleware('throttle:8,1')->name('mobile-updates.save');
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


// The teacher/student portal is separate from the super-admin dashboard.
Route::middleware('installed')->group(function () {
 Route::get('/teacher/login',[\App\Http\Controllers\Homework\TeacherController::class,'loginPage'])->name('homework.teacher.login');
 Route::post('/teacher/login',[\App\Http\Controllers\Homework\TeacherController::class,'login'])->middleware('throttle:5,1')->name('homework.teacher.login.post');
 Route::get('/teacher/signup',[\App\Http\Controllers\Homework\TeacherController::class,'signupPage'])->name('homework.teacher.signup');
 Route::post('/teacher/signup',[\App\Http\Controllers\Homework\TeacherController::class,'signup'])->middleware('throttle:3,1')->name('homework.teacher.signup.post');
 Route::prefix('teacher')->middleware('teacher')->group(function(){
  Route::get('/',[\App\Http\Controllers\Homework\TeacherController::class,'dashboard'])->name('homework.teacher.dashboard');
  Route::get('/results/export',[\App\Http\Controllers\Homework\TeacherController::class,'exportResults'])->name('homework.teacher.results.export');
  Route::post('/logout',[\App\Http\Controllers\Homework\TeacherController::class,'logout'])->name('homework.teacher.logout');
  Route::post('/subjects',[\App\Http\Controllers\Homework\TeacherController::class,'storeSubject'])->name('homework.subjects.create');
  Route::patch('/subjects/{subject}',[\App\Http\Controllers\Homework\TeacherController::class,'renameSubject'])->whereNumber('subject')->name('homework.subjects.update');
  Route::post('/groups',[\App\Http\Controllers\Homework\TeacherController::class,'storeGroup'])->name('homework.groups.create');
  Route::delete('/groups/{group}',[\App\Http\Controllers\Homework\TeacherController::class,'deleteGroup'])->name('homework.groups.delete');
  Route::post('/groups/{group}/students',[\App\Http\Controllers\Homework\TeacherController::class,'storeStudent'])->name('homework.students.create');
  Route::delete('/groups/{group}/students/{student}',[\App\Http\Controllers\Homework\TeacherController::class,'deleteStudent'])->name('homework.students.delete');
  Route::post('/groups/{group}/students/{student}/access-link',[\App\Http\Controllers\Homework\StudentAccessController::class,'issue'])->middleware('throttle:12,1')->name('homework.students.access.issue');
  Route::post('/groups/{group}/students/{student}/access-link/revoke',[\App\Http\Controllers\Homework\StudentAccessController::class,'revoke'])->middleware('throttle:12,1')->name('homework.students.access.revoke');
  Route::post('/groups/{group}/students/{student}/password',[\App\Http\Controllers\Homework\TeacherController::class,'resetStudent'])->name('homework.students.password');
  Route::post('/groups/{group}/students/{student}/logout',[\App\Http\Controllers\Homework\TeacherController::class,'revokeStudent'])->name('homework.students.logout');
  // Teacher-owned Excel bank upload: get template, preview, and explicitly confirm.
  Route::get('/questions/import/template',[\App\Http\Controllers\Homework\QuestionBankImportController::class,'template'])->name('homework.questions.import.template');
  Route::post('/questions/import/preview',[\App\Http\Controllers\Homework\QuestionBankImportController::class,'preview'])->middleware('throttle:10,1')->name('homework.questions.import.preview');
  Route::get('/questions/import/review',[\App\Http\Controllers\Homework\QuestionBankImportController::class,'review'])->name('homework.questions.import.review');
  Route::post('/questions/import/confirm',[\App\Http\Controllers\Homework\QuestionBankImportController::class,'confirm'])->middleware('throttle:10,1')->name('homework.questions.import.confirm');
  Route::post('/questions/import/cancel',[\App\Http\Controllers\Homework\QuestionBankImportController::class,'cancel'])->name('homework.questions.import.cancel');
  // Explicit preview and one-time confirmation before changing subject ownership in the teacher's bank.
  Route::post('/questions/bulk-subjects/preview',[\App\Http\Controllers\Homework\BulkQuestionSubjectsController::class,'preview'])->middleware('throttle:12,1')->name('homework.questions.bulk.subjects.preview');
  Route::post('/questions/bulk-subjects/confirm',[\App\Http\Controllers\Homework\BulkQuestionSubjectsController::class,'confirm'])->middleware('throttle:6,1')->name('homework.questions.bulk.subjects.confirm');
  Route::post('/questions',[\App\Http\Controllers\Homework\TeacherController::class,'storeQuestion'])->name('homework.questions.create');
  Route::get('/questions/{question}/edit',[\App\Http\Controllers\Homework\QuestionEditorController::class,'edit'])->whereNumber('question')->name('homework.questions.edit');
  Route::patch('/questions/{question}',[\App\Http\Controllers\Homework\QuestionEditorController::class,'update'])->whereNumber('question')->name('homework.questions.update');
  Route::get('/assignments/{assignment}/edit',[\App\Http\Controllers\Homework\AssignmentEditorController::class,'edit'])->whereNumber('assignment')->name('homework.assignments.edit');
  Route::patch('/assignments/{assignment}',[\App\Http\Controllers\Homework\AssignmentEditorController::class,'update'])->whereNumber('assignment')->name('homework.assignments.update');
  Route::patch('/assignments/{assignment}/questions',[\App\Http\Controllers\Homework\AssignmentEditorController::class,'replaceQuestions'])->whereNumber('assignment')->name('homework.assignments.update.questions');
  Route::delete('/questions/{question}',[\App\Http\Controllers\Homework\TeacherController::class,'deleteQuestion'])->name('homework.questions.delete');
  Route::post('/assignments',[\App\Http\Controllers\Homework\TeacherController::class,'storeAssignment'])->name('homework.assignments.create');
  Route::post('/assignments/{assignment}/publish',[\App\Http\Controllers\Homework\TeacherController::class,'publish'])->name('homework.assignments.publish');
  Route::post('/assignments/{assignment}/remind',[\App\Http\Controllers\Homework\TeacherController::class,'remindUnsubmitted'])->whereNumber('assignment')->middleware('throttle:5,1')->name('homework.assignments.remind');
  Route::delete('/assignments/{assignment}',[\App\Http\Controllers\Homework\TeacherController::class,'deleteAssignment'])->name('homework.assignments.delete');
 });
 Route::get('/student/access/{token}',[\App\Http\Controllers\Homework\StudentAccessController::class,'landing'])->where('token','[a-f0-9]{64}')->middleware('throttle:30,1')->name('homework.student.access');
 Route::post('/student/access/{token}',[\App\Http\Controllers\Homework\StudentAccessController::class,'browserRedeem'])->where('token','[a-f0-9]{64}')->middleware('throttle:10,1')->name('homework.student.access.redeem');
 Route::get('/student/login',[\App\Http\Controllers\Homework\StudentController::class,'loginPage'])->name('homework.student.login');
 Route::post('/student/login',[\App\Http\Controllers\Homework\StudentController::class,'login'])->middleware('throttle:8,1')->name('homework.student.login.post');
 Route::get('/student',[\App\Http\Controllers\Homework\StudentController::class,'dashboard'])->name('homework.student.dashboard');
 Route::get('/student/homework/{assignment}',[\App\Http\Controllers\Homework\StudentController::class,'show'])->name('homework.student.show');
 Route::post('/student/homework/{assignment}/submit',[\App\Http\Controllers\Homework\StudentController::class,'submit'])->name('homework.student.submit');
 Route::post('/student/logout',[\App\Http\Controllers\Homework\StudentController::class,'logout'])->name('homework.student.logout');
});
