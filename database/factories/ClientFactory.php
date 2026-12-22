<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'billit_id' => 'billit-' . fake()->unique()->bothify('??###'),
            'vat_number' => 'BE' . fake()->numerify('#######'),
            'responsible_aftersales' => fake()->randomElement(['davy', 'cedric']),
            'client_category_id' => null,
            'client_subcategory_id' => null,
            'category' => fake()->randomElement(['Horeca', 'Retail', 'Wholesale', 'Catering']),
            'notes' => fake()->sentence(),
            'is_prospect_converted' => false,
            'is_active' => true,
            'last_purchase_at' => null,
            'total_revenue' => 0.00,
        ];
    }
}
