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
        $producto = Producto::factory()->create();
        $quantity = fake()->numberBetween(1, 10);

        return [
            'producto_id' => $producto->id,
            'albaran_id' => Albaran::factory(),
            'quantity' => $quantity,
            'importe' => $quantity * $producto->price,
        ];
    }
}
