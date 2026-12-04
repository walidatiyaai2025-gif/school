<?php
namespace Tests\Feature;

use App\Models\FirebaseCredential;
use App\Models\User;
use App\Services\FcmSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class FirebaseSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::query()->create([
            'name'=>'Administrator',
            'email'=>'schoolpdf-admin@example.com',
            'password'=>'test-password',
            'role'=>'super_admin',
            'is_active'=>true,
        ]);
    }

    private function keyJson(string $project = 'schoolpdf-50sols'): string
    {
        $private = openssl_pkey_new(['private_key_bits'=>2048,'private_key_type'=>OPENSSL_KEYTYPE_RSA]);
        $this->assertNotFalse($private);
        openssl_pkey_export($private, $pem);
        return json_encode([
            'type'=>'service_account',
            'project_id'=>$project,
            'client_email'=>'firebase-adminsdk-fbsvc@'.$project.'.iam.gserviceaccount.com',
            'private_key'=>$pem,
        ], JSON_THROW_ON_ERROR);
    }

    public function test_configuration_requires_super_admin(): void
    {
        $this->get('/admin/firebase')->assertRedirect('/admin/login');
        $this->post('/admin/firebase', [])->assertRedirect('/admin/login');
        $user=$this->admin();
        $user->update(['role'=>'admin']);
        $this->actingAs($user)->get('/admin/firebase')->assertForbidden();
    }

    public function test_invalid_file_does_not_replace_credentials(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/firebase', [
            'service_account'=>UploadedFile::fake()->createWithContent('key.json','{"type":"other"}'),
        ])->assertSessionHasErrors('service_account');
        $this->assertDatabaseCount('firebase_credentials', 0);
        $this->post('/admin/firebase', [
            'service_account'=>UploadedFile::fake()->createWithContent('key.json', $this->keyJson('other-project')),
        ])->assertSessionHasErrors('service_account');
        $this->assertDatabaseCount('firebase_credentials', 0);
    }

    public function test_encrypts_secret_and_uses_it_for_fcm_send_without_env_changes(): void
    {
        $this->actingAs($this->admin());
        $json=$this->keyJson();
        Http::fake([
            'https://oauth2.googleapis.com/token'=>Http::response(['access_token'=>'mock-token'], 200),
            'https://fcm.googleapis.com/*'=>Http::response(['name'=>'projects/schoolpdf-50sols/messages/1'], 200),
        ]);
        $this->post('/admin/firebase', [
            'service_account'=>UploadedFile::fake()->createWithContent('key.json',$json),
        ])->assertRedirect('/admin/firebase')->assertSessionHasNoErrors();
        $db=\Illuminate\Support\Facades\DB::table('firebase_credentials')->first();
        $this->assertNotNull($db);
        $this->assertStringNotContainsString('BEGIN PRIVATE KEY',$db->service_account);
        $this->assertSame('schoolpdf-50sols',FirebaseCredential::query()->find(1)->project_id);
        $this->get('/admin/firebase')->assertOk()->assertDontSee('BEGIN PRIVATE KEY');
        $message=app(FcmSender::class)->send('test-device-token','Test','Message');
        $this->assertSame('projects/schoolpdf-50sols/messages/1',$message);
        $this->post('/admin/firebase/verify')->assertRedirect()->assertSessionHasNoErrors();
        Http::assertSentCount(4);
        $this->post('/admin/firebase/remove')->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('firebase_credentials',0);
    }

    public function test_authentication_failure_preserves_previous_credential(): void
    {
        $this->actingAs($this->admin());
        $before=$this->keyJson();
        FirebaseCredential::query()->create(['id'=>1,'project_id'=>'schoolpdf-50sols','service_account'=>$before]);
        Http::fake(['https://oauth2.googleapis.com/token'=>Http::response(['error'=>'invalid_grant'],401)]);
        $this->post('/admin/firebase', [
            'service_account'=>UploadedFile::fake()->createWithContent('key.json',$this->keyJson()),
        ])->assertSessionHasErrors('service_account');
        $this->assertSame($before,FirebaseCredential::query()->find(1)->service_account);
    }
}
