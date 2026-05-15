<?php

namespace Database\Factories;

use App\Models\AlbaranLinea;
use App\Models\Albaran;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AlbaranLinea>
 */
class AlbaranLineaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    protected $model = AlbaranLinea::class;

    public function definition(): array
    {
        $quantity = fake()->numberBetween(1, 10);
        $price = fake()->randomFloat(2, 1, 100);

        return [
            'producto_id' => Producto::factory(),
            'albaran_id' => Albaran::factory(),
            'quantity' => $quantity,
            'importe' => $quantity * $price,
        ];
    }
}
