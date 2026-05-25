<?php

namespace Database\Factories;

use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Producto>
 */
class ProductoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */

    public function definition(): array
    {
        return [
            'name' => $this->faker->word(),
            'barcode' => $this->faker->unique()->numerify('#############'), // 13 dígitos
            'price' => $this->faker->randomFloat(2, 1, 100),
            'description' => $this->faker->sentence(),
        ];
    }
}
