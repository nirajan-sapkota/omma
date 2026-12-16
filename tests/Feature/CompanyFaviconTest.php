<?php

namespace Tests\Feature;

use App\Livewire\Admin\CompanySettings;
use App\Models\CompanyDetail;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyFaviconTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // SettingsService caches the company in a static property, which
        // would otherwise leak the previous test's record into this one.
        app(SettingsService::class)->forget();
    }

    private function pngUpload(): UploadedFile
    {
        return UploadedFile::fake()->image('favicon.png', 32, 32);
    }

    public function test_admin_can_upload_favicon_and_it_is_served(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true]);

        Livewire::actingAs($admin)
            ->test(CompanySettings::class)
            ->set('favicon', $this->pngUpload())
            ->call('save')
            ->assertHasNoErrors();

        $company = CompanyDetail::current();
        $this->assertNotEmpty($company->favicon_path);
        Storage::disk('public')->assertExists($company->favicon_path);

        // Served publicly (needed on the login page, before sign-in).
        $this->get(route('company.favicon'))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');

    }

    public function test_login_page_links_uploaded_favicon(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('branding/favicon.png', 'fake-png-bytes');

        $company = CompanyDetail::current();
        $company->update(['favicon_path' => 'branding/favicon.png']);
        app(SettingsService::class)->forget();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('rel="icon" href="'.route('company.favicon'), false);
    }

    public function test_admin_can_remove_favicon(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true]);

        Livewire::actingAs($admin)
            ->test(CompanySettings::class)
            ->set('favicon', $this->pngUpload())
            ->call('save')
            ->assertHasNoErrors();

        $oldPath = CompanyDetail::current()->favicon_path;
        $this->assertNotEmpty($oldPath);

        Livewire::actingAs($admin)
            ->test(CompanySettings::class)
            ->call('removeFaviconNow')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull(CompanyDetail::current()->favicon_path);
        Storage::disk('public')->assertMissing($oldPath);

        $this->get(route('company.favicon'))->assertNotFound();
    }

    public function test_favicon_upload_rejects_non_image_files(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true]);

        $textUpload = UploadedFile::fake()->create('favicon.txt', 1, 'text/plain');

        Livewire::actingAs($admin)
            ->test(CompanySettings::class)
            ->set('favicon', $textUpload)
            ->call('save')
            ->assertHasErrors(['favicon']);
    }

    public function test_login_uses_default_icon_when_no_favicon_uploaded(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data:image/svg+xml', false)
            ->assertDontSee('branding/favicon', false);
    }
}
