<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceSchemaMarkupTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_service_schema_markup_and_it_renders_on_the_service_page(): void
    {
        $service = Service::query()->create([
            'title' => 'Chemical Peeling',
            'slug' => 'chemical-peeling',
            'category' => 'skin',
            'short_description' => 'Peel treatment.',
            'is_active' => true,
        ]);

        $this->actingAs($this->serviceManager())
            ->get(route('admin.services.edit', $service))
            ->assertOk()
            ->assertSee('Schema Markup (JSON-LD)');

        $schema = '{"@context":"https://schema.org","@type":"FAQPage","name":"Peel FAQ </script>"}';

        $this->put(route('admin.services.update', $service), [
            'title' => 'Chemical Peeling',
            'category' => 'skin',
            'short_description' => 'Peel treatment.',
            'schema_markup' => $schema,
            'is_active' => '1',
            'is_featured' => '0',
            'sort_order' => 0,
        ])->assertRedirect(route('admin.services.index'));

        $this->assertSame($schema, $service->fresh()->schema_markup);

        $this->get(route('our-services.show', $service))
            ->assertOk()
            ->assertSee('"@type":"FAQPage"', false)
            ->assertDontSee('Peel FAQ </script>', false);
    }

    public function test_invalid_service_schema_markup_is_rejected(): void
    {
        $service = Service::query()->create([
            'title' => 'Hydra Facial',
            'slug' => 'hydra-facial',
            'category' => 'skin',
            'short_description' => 'Facial.',
        ]);

        $this->actingAs($this->serviceManager())
            ->put(route('admin.services.update', $service), [
                'title' => 'Hydra Facial',
                'category' => 'skin',
                'short_description' => 'Facial.',
                'schema_markup' => '{not valid json',
            ])->assertSessionHasErrors('schema_markup');
    }

    private function serviceManager(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();
        $user->givePermissionTo('manage services');

        return $user;
    }
}
