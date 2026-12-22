<?php

namespace Database\Factories;

use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => 1,
            'invoice_id' => 'INV-' . fake()->unique()->bothify('??###'),
            'invoice_number' => 'INV-' . fake()->bothify('??###'),
            'invoice_date' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'shipment_date' => null,
            'due_date' => fake()->dateTimeBetween('now', '+30 days')->format('Y-m-d'),
            'total_amount' => fake()->randomFloat(2, 50, 5000),
            'total_vat' => fake()->randomFloat(2, 10, 1000),
            'status' => fake()->randomElement(['open', 'paid', 'cancelled', 'credit']),
            'fiscal_year' => null,
            'calendar_year' => null,
            'notes' => fake()->sentence(),
        ];
    }
}
