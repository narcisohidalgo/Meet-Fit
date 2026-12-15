<?php

namespace Database\Factories;

use App\Models\Lugar;
use App\Models\Municipio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lugar>
 */
class LugarFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'latitud' => '37.8915500',
            'longitud' => '-4.7727500',
            'tipo' => fake()->randomElement(['Pista', 'Polideportivo']),
            'id_municipio' => fake()->randomElement(Municipio::all())['id'],

        ];
    }
}
