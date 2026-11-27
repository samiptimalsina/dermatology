<?php

namespace Tests\Feature;

use App\Models\GalleryImage;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminGalleryCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_gallery_filters_images_by_category_and_displays_category_counts(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->givePermissionTo('manage gallery');

        GalleryImage::create([
            'title' => 'Clinic interior',
            'image' => 'gallery/clinic.jpg',
            'category' => 'clinic',
        ]);
        GalleryImage::create([
            'title' => 'Treatment session',
            'image' => 'gallery/treatment.jpg',
            'category' => 'treatment',
        ]);
        GalleryImage::create([
            'title' => 'More treatment',
            'image' => 'gallery/treatment-two.jpg',
            'category' => 'treatment',
        ]);
        GalleryImage::create([
            'title' => 'Other gallery image',
            'image' => 'gallery/other.jpg',
            'category' => 'others',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.gallery.index', ['category' => 'treatment']))
            ->assertOk()
            ->assertSee('Treatment session')
            ->assertSee('More treatment')
            ->assertDontSee('Clinic interior')
            ->assertSee('name="category"', false)
            ->assertSee('Show Treatment category on public gallery')
            ->assertDontSee('Show Clinic category on public gallery')
            ->assertSee('2', false);

        $this->get(route('admin.gallery.index', ['category' => 'others']))
            ->assertOk()
            ->assertSee('Other gallery image')
            ->assertDontSee('Treatment session')
            ->assertSee('Show Others category on public gallery')
            ->assertDontSee('Show Treatment category on public gallery')
            ->assertSee('Others');

        $this->get(route('admin.gallery.index', ['category' => 'events']))
            ->assertOk()
            ->assertSee('No images in this category yet.')
            ->assertDontSee('Show Events category on public gallery');
    }

    public function test_admin_can_upload_gallery_images_to_others_category(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('public');

        $admin = User::factory()->create();
        $admin->givePermissionTo('manage gallery');

        $this->actingAs($admin)
            ->post(route('admin.gallery.store'), [
                'images' => [UploadedFile::fake()->image('other.jpg')],
                'category' => 'others',
            ])
            ->assertRedirect(route('admin.gallery.index'));

        $image = GalleryImage::query()->sole();

        $this->assertSame('others', $image->category);
        Storage::disk('public')->assertExists($image->image);
    }

    public function test_admin_can_hide_a_gallery_category_from_the_public_gallery(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->givePermissionTo('manage gallery');

        GalleryImage::create([
            'title' => 'Clinic interior',
            'image' => 'gallery/clinic.jpg',
            'category' => 'clinic',
        ]);
        GalleryImage::create([
            'title' => 'Treatment session',
            'image' => 'gallery/treatment.jpg',
            'category' => 'treatment',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.gallery.categories.visibility', 'clinic'), [
                'is_visible' => '0',
            ])
            ->assertRedirect();

        $this->assertSame(
            '{"clinic":false,"treatment":true,"team":true,"events":true,"others":true}',
            SiteSetting::get('gallery_category_visibility')
        );

        $this->get(route('gallery'))
            ->assertOk()
            ->assertDontSee('Clinic interior')
            ->assertSee('Treatment session')
            ->assertDontSee('>Clinic</h2>', false);
    }

    public function test_admin_can_change_an_uploaded_images_category(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->givePermissionTo('manage gallery');
        $image = GalleryImage::create([
            'title' => 'Clinic interior',
            'image' => 'gallery/clinic.jpg',
            'category' => 'clinic',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.gallery.category', $image), ['category' => 'others'])
            ->assertRedirect();

        $this->assertDatabaseHas('gallery_images', [
            'id' => $image->id,
            'category' => 'others',
        ]);
    }

    public function test_admin_can_toggle_and_delete_gallery_images_from_visible_card_controls(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->givePermissionTo('manage gallery');
        $image = GalleryImage::create([
            'title' => 'Clinic interior',
            'image' => 'gallery/clinic.jpg',
            'category' => 'clinic',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.gallery.toggle', $image))
            ->assertRedirect();

        $this->assertDatabaseHas('gallery_images', [
            'id' => $image->id,
            'is_active' => false,
        ]);

        $this->delete(route('admin.gallery.destroy', $image))
            ->assertRedirect(route('admin.gallery.index'));

        $this->assertDatabaseMissing('gallery_images', ['id' => $image->id]);
    }

    public function test_admin_gallery_rejects_unknown_category_filters(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->givePermissionTo('manage gallery');

        $this->actingAs($admin)
            ->get(route('admin.gallery.index', ['category' => 'unknown']))
            ->assertNotFound();
    }
}
