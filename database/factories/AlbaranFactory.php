<?php

namespace Database\Factories;

use App\Models\Albaran;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Albaran>
 */
class AlbaranFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */

    protected $model = Albaran::class;

    public function definition(): array
    {
        return [
            'bill_number' => fake()->unique()->numerify('ALB-#####'),
            'date' => fake()->date(),
            'empresa_id' => Empresa::factory(),
            'user_id' => User::factory(),
        ];
    }
}
