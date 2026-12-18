<?php

namespace Tests\Feature;

use App\Models\UrlRedirect;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UrlRedirectManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_seo_manager_can_create_a_redirect_that_applies_on_the_frontend(): void
    {
        $this->actingAs($this->seoManager())
            ->get(route('admin.redirects.index'))
            ->assertOk()
            ->assertSee('Add Redirect');

        $this->post(route('admin.redirects.store'), [
            'from_path' => 'https://example.com/Old-Page/',
            'to_url' => '/our-services',
            'status_code' => '301',
            'is_active' => '1',
        ])->assertRedirect(route('admin.redirects.index'));

        $this->assertDatabaseHas('url_redirects', [
            'from_path' => '/old-page',
            'to_url' => '/our-services',
            'status_code' => 301,
            'is_active' => true,
        ]);

        $this->get('/old-page/?ref=newsletter')
            ->assertStatus(301)
            ->assertRedirect(url('/our-services').'?ref=newsletter');

        $this->assertSame(1, UrlRedirect::query()->value('hits'));
    }

    public function test_temporary_redirect_to_external_url_uses_302(): void
    {
        UrlRedirect::factory()->temporary()->create([
            'from_path' => '/book-now',
            'to_url' => 'https://booking.example.com/clinic',
        ]);

        $this->get('/book-now')
            ->assertStatus(302)
            ->assertRedirect('https://booking.example.com/clinic');
    }

    public function test_updating_and_disabling_a_redirect_takes_effect_immediately(): void
    {
        $redirect = UrlRedirect::factory()->create(['from_path' => '/old-blog', 'to_url' => '/blog']);

        $this->get('/old-blog')->assertRedirect(url('/blog'));

        $this->actingAs($this->seoManager())
            ->put(route('admin.redirects.update', $redirect), [
                'from_path' => '/old-blog',
                'to_url' => '/contact',
                'status_code' => '301',
                'is_active' => '1',
            ])->assertRedirect(route('admin.redirects.index'));

        $this->get('/old-blog')->assertRedirect(url('/contact'));

        $this->patch(route('admin.redirects.toggle', $redirect))->assertRedirect();

        $this->get('/old-blog')->assertNotFound();
    }

    public function test_invalid_redirects_are_rejected(): void
    {
        UrlRedirect::factory()->create(['from_path' => '/existing']);
        $this->actingAs($this->seoManager());

        $this->post(route('admin.redirects.store'), ['from_path' => '/admin/users', 'to_url' => '/', 'status_code' => '301'])
            ->assertSessionHasErrors('from_path');
        $this->post(route('admin.redirects.store'), ['from_path' => '/', 'to_url' => '/blog', 'status_code' => '301'])
            ->assertSessionHasErrors('from_path');
        $this->post(route('admin.redirects.store'), ['from_path' => '/Existing/', 'to_url' => '/blog', 'status_code' => '301'])
            ->assertSessionHasErrors('from_path');
        $this->post(route('admin.redirects.store'), ['from_path' => '/loop', 'to_url' => '/loop/', 'status_code' => '301'])
            ->assertSessionHasErrors('to_url');
        $this->post(route('admin.redirects.store'), ['from_path' => '/bad', 'to_url' => 'javascript:alert(1)', 'status_code' => '301'])
            ->assertSessionHasErrors('to_url');
        $this->post(route('admin.redirects.store'), ['from_path' => '/bad', 'to_url' => '/blog', 'status_code' => '307'])
            ->assertSessionHasErrors('status_code');

        $this->assertSame(1, UrlRedirect::query()->count());
    }

    public function test_users_without_seo_permission_cannot_manage_redirects(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.redirects.index'))
            ->assertForbidden();
    }

    private function seoManager(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();
        $user->givePermissionTo('manage seo');

        return $user;
    }
}
