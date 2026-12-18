<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteFaviconTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploaded_favicon_is_used_on_frontend_admin_and_login_pages(): void
    {
        SiteSetting::query()->create([
            'key' => 'site_favicon',
            'value' => 'settings/brand-icon.png',
            'type' => 'image',
            'group' => 'general',
            'label' => 'Favicon',
        ]);
        $faviconLink = '<link rel="icon" type="image/png" href="'.asset('storage/settings/brand-icon.png').'">';

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee($faviconLink, false)
            ->assertSee('src="'.asset('storage/settings/brand-icon.png').'"', false);

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee($faviconLink, false);

        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->givePermissionTo('manage settings');

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee($faviconLink, false)
            ->assertSee('apple-touch-icon', false);
    }

    public function test_default_favicon_is_used_when_none_is_uploaded(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('<link rel="icon" type="image/x-icon" href="'.asset('favicon.ico').'">', false)
            ->assertDontSee('apple-touch-icon', false);
    }
}
