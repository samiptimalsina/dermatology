<?php

namespace Database\Factories;

use App\Models\UrlRedirect;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UrlRedirect>
 */
class UrlRedirectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'from_path' => '/'.fake()->unique()->slug(3),
            'to_url' => '/'.fake()->slug(2),
            'status_code' => 301,
            'is_active' => true,
        ];
    }

    public function temporary(): static
    {
        return $this->state(fn (): array => ['status_code' => 302]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
