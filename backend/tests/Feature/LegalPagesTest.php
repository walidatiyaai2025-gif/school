<?php
namespace Tests\Feature;

use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    public function test_public_privacy_support_and_deletion_pages_show_official_contact(): void
    {
        foreach (['/privacy', '/support', '/data-deletion', '/delete-account', '/terms'] as $path) {
            $this->get($path)->assertOk()
                ->assertSee('info@50sols.com')
                ->assertSee('School PDF');
        }
    }

    public function test_deletion_page_explains_offline_privacy_and_online_homework_account_deletion(): void
    {
        $this->get('/data-deletion')->assertOk()
            ->assertSee('Delete server device record')
            ->assertSee('Delete local profile and PDFs')
            ->assertSee('Delete a homework student account:')
            ->assertSee('mailto:info@50sols.com', false);
    }

    public function test_privacy_page_has_a_deletion_link_and_is_not_a_draft(): void
    {
        $this->get('/privacy')->assertOk()
            ->assertSee('/data-deletion')
            ->assertDontSee('Draft v1.1.1');
    }
}
