<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DailyFactsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'super_admin'): User
    {
        return User::create(['name'=>$role, 'email'=>"$role@example.invalid",
            'password'=>Hash::make('secret123'), 'role'=>$role, 'is_active'=>true]);
    }

    private function payload(): array
    {
        $row = DB::table('daily_facts')->orderBy('publish_date')->first();
        return ['translations'=>json_decode($row->translations, true), 'publish_date'=>$row->publish_date,
            'category'=>'science', 'source_url'=>$row->source_url, 'enabled'=>1];
    }

    public function test_seeded_arabic_and_ordered_previews_have_no_full_content(): void
    {
        $this->assertDatabaseCount('daily_facts', 14);
        $data = $this->payload();
        $response = $this->getJson('/api/v1/facts?locale=ar')->assertOk()->assertJsonPath('enabled', true)
            ->assertJsonPath('today.question', $data['translations']['ar']['question'])
            ->assertJsonPath('today.deeper', $data['translations']['ar']['deeper'])
            ->assertJsonPath('today.date', today()->toDateString())->assertJsonPath('today.locale','ar')
            ->assertJsonCount(13,'upcoming');
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
        $this->assertSame(300, $response->getMaxAge());
        foreach ($response->json('upcoming') as $i=>$item) {
            $this->assertSame(today()->addDays($i + 1)->toDateString(), $item['date']);
            $this->assertStringStartsWith('https://', $item['source_url']);
            $this->assertArrayNotHasKey('body', $item);
            $this->assertArrayNotHasKey('deeper', $item);
        }
        $this->getJson('/api/v1/facts?days=2')->assertJsonCount(2,'upcoming');
    }

    public function test_locale_fallback_is_per_field_and_sources_are_https_only(): void
    {
        $data = $this->payload();
        foreach (['fr', 'bad'] as $locale) {
            $this->getJson('/api/v1/facts?locale='.$locale)->assertJsonPath('today.locale','en')
                ->assertJsonPath('today.question', $data['translations']['en']['question']);
        }
        $data['translations']['fr'] = ['question'=>'Pourquoi ?', 'body'=>'  '];
        DB::table('daily_facts')->where('id',1)->update(['translations'=>json_encode($data['translations'])]);
        DB::table('daily_facts')->where('id',2)->update(['source_url'=>'http://invalid.example']);
        $this->getJson('/api/v1/facts?locale=fr')->assertJsonPath('today.question','Pourquoi ?')
            ->assertJsonPath('today.body',$data['translations']['en']['body'])->assertDontSee('invalid.example');
    }

    public function test_latest_fact_history_window_and_global_switch(): void
    {
        DB::table('daily_facts')->where('id',1)->update(['publish_date'=>today()->subDay()->toDateString()]);
        $this->getJson('/api/v1/facts')->assertJsonPath('today.date', today()->subDay()->toDateString());
        $this->travel(9)->days();
        DB::table('daily_fact_settings')->update(['archive_days'=>7]);
        $this->getJson('/api/v1/facts?archive=1')->assertJsonCount(7,'archive')
            ->assertJsonPath('archive_days',7)->assertJsonPath('archive.0.date',today()->subDay()->toDateString())
            ->assertJsonStructure(['archive'=>[['body','deeper','source_url']]]);
        DB::table('daily_fact_settings')->update(['enabled'=>false]);
        $this->getJson('/api/v1/facts?archive=1')->assertExactJson(['enabled'=>false,'today'=>null,'upcoming'=>[]]);
    }

    public function test_access_validation_and_coverage_links(): void
    {
        $this->get('/admin/daily-facts')->assertRedirect('/admin/login');
        $this->actingAs($this->user('teacher'))->get('/admin/daily-facts')->assertForbidden();
        $this->post('/admin/daily-facts/settings',['enabled'=>0,'archive_days'=>10])->assertForbidden();
        $this->actingAs($this->user())->get('/admin/daily-facts?edit=1')->assertOk()
            ->assertViewHas('coverage', fn ($days) => count($days)===14 && count(array_filter(array_column($days,'has_fact')))===14)
            ->assertSee('id="fact-1"  open', false);
        $data = $this->payload();
        $this->postJson('/admin/daily-facts',$data)->assertUnprocessable()
            ->assertJsonPath('errors.publish_date.0','That date already has a published fact');
        $data['source_url'] = 'http://example.com';
        $data['translations']['ar']['body'] = '';
        $data['translations']['en']['question'] = str_repeat('x',141);
        $data['translations']['fr']['teaser'] = str_repeat('x',161);
        $this->postJson('/admin/daily-facts',$data)->assertJsonValidationErrors(
            ['source_url','translations.ar.body','translations.en.question','translations.fr.teaser']);
        $this->postJson('/admin/daily-facts/settings',['enabled'=>1,'archive_days'=>91])->assertUnprocessable();
    }

    public function test_editor_can_replace_tomorrow_and_delete_and_change_settings(): void
    {
        $this->actingAs($this->user());
        $data = $this->payload();
        $data['publish_date'] = today()->addDay()->toDateString();
        $data['enabled'] = 0;
        $this->post('/admin/daily-facts/2',$data)->assertSessionHasNoErrors()->assertRedirect();
        $this->get('/admin/daily-facts')->assertViewHas('coverage',fn ($days)=>!$days[1]['has_fact']);
        $data['enabled'] = 1;
        $this->post('/admin/daily-facts',$data)->assertSessionHasNoErrors()->assertRedirect();
        $id = DB::table('daily_facts')->max('id');
        $this->post('/admin/daily-facts/'.$id,$data)->assertSessionHasNoErrors();
        $this->delete('/admin/daily-facts/'.$id)->assertRedirect();
        $this->delete('/admin/daily-facts/'.$id)->assertNotFound();
        $this->post('/admin/daily-facts/settings',['enabled'=>0,'archive_days'=>7])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('daily_fact_settings',['enabled'=>0,'archive_days'=>7]);
    }

    public function test_optional_link_has_localized_text_and_is_never_in_previews(): void
    {
        $this->actingAs($this->user());
        $data = $this->payload();
        $this->getJson('/api/v1/facts')->assertJsonMissingPath('today.link_url');
        $data['link_url'] = 'http://example.com';
        $this->postJson('/admin/daily-facts/1',$data)->assertJsonValidationErrors(
            ['link_url','translations.ar.link_text','translations.en.link_text']);
        $data['link_url'] = 'https://science.nasa.gov/moon/';
        $data['translations']['ar']['link_text'] = 'استكشف القمر';
        $data['translations']['en']['link_text'] = 'Explore the Moon';
        $this->post('/admin/daily-facts/1',$data)->assertSessionHasNoErrors();
        $this->getJson('/api/v1/facts?locale=ar')->assertJsonPath('today.link_text','استكشف القمر')
            ->assertJsonPath('today.link_url',$data['link_url']);
        $this->getJson('/api/v1/facts?locale=fr')->assertJsonPath('today.link_text','Explore the Moon');
        $this->travel(-1)->days();
        $this->getJson('/api/v1/facts')->assertJsonMissingPath('upcoming.0.link_url')->assertJsonMissingPath('upcoming.0.link_text');
        $this->travelBack();
        $data['link_url'] = null;
        $this->postJson('/admin/daily-facts/1',$data)->assertJsonValidationErrors('translations.ar.link_text');
        unset($data['translations']['ar']['link_text'], $data['translations']['en']['link_text']);
        $this->post('/admin/daily-facts/1',$data)->assertSessionHasNoErrors();
        $this->getJson('/api/v1/facts')->assertJsonMissingPath('today.link_text');
    }

    public function test_error_responses_cannot_be_cached(): void
    {
        unlink(storage_path('app/private/install.lock'));
        $response = $this->getJson('/api/v1/facts')->assertStatus(503);
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }
}
