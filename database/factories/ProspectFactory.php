<?php

namespace Database\Factories;

use App\Models\Prospect;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Prospect>
 */
class ProspectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'company' => fake()->company(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'source' => fake()->randomElement(['website', 'cold_call', 'event', 'referral']),
            'score' => fake()->numberBetween(0, 100),
            'pipeline_status' => 'new',
            'target_group' => fake()->randomElement(['horeca', 'retail', 'catering', 'events']),
            'call_results' => null,
            'responsible_sales' => null,
            'enrichment' => null,
            'is_converted_to_client' => false,
        ];
    }
}
