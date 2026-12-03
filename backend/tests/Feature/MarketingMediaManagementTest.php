<?php
namespace Tests\Feature;

use App\Models\MarketingMedia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class MarketingMediaManagementTest extends TestCase
{
    use RefreshDatabase;

    private function upload(): UploadedFile
    {
        // Valid 1x1 PNG without requiring GD extension in shared hosting or CI.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8z8AAAgMBASnJg2sAAAAASUVORK5CYII=');
        return UploadedFile::fake()->createWithContent('sample.png', $png);
    }

    public function test_super_admin_can_upload_choose_order_preview_and_publish_real_images(): void
    {
        $this->post('/admin/marketing/media/upload', [])->assertRedirect('/admin/login');
        $admin = User::create([
            'name'=>'Media Admin', 'email'=>'media-admin@example.invalid',
            'password'=>Hash::make('test-password'),
            'role'=>'super_admin', 'is_active'=>true,
        ]);
        $this->actingAs($admin);
        $this->post('/admin/marketing/media/upload', [
            'locale'=>'ar', 'slug'=>'home', 'alt_text'=>'لقطة تطبيق School PDF',
            'image'=>$this->upload(),
        ])->assertRedirect();
        $media = MarketingMedia::query()->sole();
        $id = 'upload-'.$media->token;
        $path = storage_path('app/private/marketing-media/'.$media->token.'.png');
        $this->assertFileExists($path);
        $this->assertSame(hash_file('sha256',$path), $media->sha256);
        $this->assertSame('image/png', $media->mime_type);

        $this->get('/admin/marketing?locale=ar&slug=home')->assertOk()
            ->assertSee('type="file"', false)
            ->assertSee($media->original_name)
            ->assertSee('/marketing-media/'.$media->token, false);
        $this->get('/marketing-media/'.$media->token)->assertOk()
            ->assertHeader('X-Content-Type-Options','nosniff');

        Auth::logout();
        $this->get('/marketing-media/'.$media->token)->assertNotFound();

        $this->actingAs($admin);
        $this->post('/admin/marketing/save', [
            'locale'=>'ar', 'slug'=>'home',
            'title'=>'تطبيق School PDF لإنشاء ملفات المستندات',
            'summary'=>str_repeat('تطبيق يساعد في تنظيم المستندات المدرسية. ', 3),
            'body'=>str_repeat('يمكنك استخدام التطبيق لتصوير الأوراق والملفات. ', 3),
            'gallery_selection'=>1,
            'gallery'=>[$id, 'capture'],
            'gallery_order'=>[$id=>1, 'capture'=>2],
            'gallery_alt'=>[$id=>'صورة واقعية من شاشة School PDF', 'capture'=>'واجهة التصوير'],
        ])->assertRedirect();

        $this->get('/ar')->assertDontSee('/marketing-media/'.$media->token);
        $this->get('/admin/marketing/preview/ar/home')->assertOk()
            ->assertSee('/marketing-media/'.$media->token, false)
            ->assertSee('صورة واقعية من شاشة School PDF')
            ->assertHeader('X-Robots-Tag','noindex, nofollow');
        Auth::logout();
        $this->get('/marketing-media/'.$media->token)->assertNotFound();

        $this->actingAs($admin);
        $this->post('/admin/marketing/publish', ['locale'=>'ar','slug'=>'home'])->assertRedirect();
        Auth::logout();
        $this->get('/ar')->assertOk()->assertSee('/marketing-media/'.$media->token, false)
            ->assertSee('صورة واقعية من شاشة School PDF');
        $this->get('/marketing-media/'.$media->token)->assertOk()
            ->assertHeader('Content-Type','image/png');
        // Static sitemap deliberately does not depend on media DB state; Google
        // discovers published uploads through the indexable page HTML instead.
        $this->get('/sitemap.xml')->assertOk()
            ->assertDontSee('/marketing-media/'.$media->token, false);
    }

    public function test_rejects_invalid_upload_and_unauthorized_gallery_ids(): void
    {
        $admin=User::create([
            'name'=>'Media Admin', 'email'=>'security-admin@example.invalid',
            'password'=>Hash::make('test-password'), 'role'=>'super_admin','is_active'=>true,
        ]);
        $this->actingAs($admin);
        $this->post('/admin/marketing/media/upload', [
            'locale'=>'ar', 'slug'=>'home', 'alt_text'=>'Uploaded test image',
            'image'=>UploadedFile::fake()->createWithContent('malicious.png','<?php echo 1;'),
        ])->assertSessionHasErrors('image');
        $this->assertDatabaseCount('marketing_media', 0);

        $this->post('/admin/marketing/save',[
            'locale'=>'ar','slug'=>'home',
            'title'=>'اختبار صورة داخل المحتوى التسويقي',
            'summary'=>str_repeat('نص تعريفي عن المميزات. ',4),
            'body'=>str_repeat('خطوات العمل في التطبيق. ',4),
            'gallery_selection'=>1, 'gallery'=>['upload-'.str_repeat('a',32)],
        ])->assertSessionHasErrors('gallery.0');
        $this->get('/marketing-media/'.str_repeat('a',32))->assertNotFound();
    }
}
