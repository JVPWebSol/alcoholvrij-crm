<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $sku = 'SKU-' . strtoupper($this->faker->unique()->bothify('??###'));

        return [
            'sku' => $sku,
            'barcode' => $this->faker->ean13(),
            'name' => $this->faker->words(3, true),
            'brand' => $this->faker->randomElement(['Jupiler', 'Stella Artois', 'Leffe', 'Grimbergen', 'Westmalle', 'Chimay']),
            'category' => $this->faker->randomElement(['Beer', 'Soft Drinks', 'Water', 'Wine', 'Spirits']),
            'supplier' => $this->faker->company(),
            'packaging' => $this->faker->randomElement(['bottle', 'box', 'pallet']),
            'purchase_price' => $this->faker->randomFloat(2, 1, 50),
            'sales_price' => $this->faker->randomFloat(2, 2, 100),
            'base_unit' => 'bottle',
            'unit_conversion_factor' => 12.0,
            'shelf_life_days' => $this->faker->numberBetween(30, 730),
            'safety_stock' => $this->faker->numberBetween(10, 100),
            'notes' => $this->faker->sentence(),
        ];
    }
}
