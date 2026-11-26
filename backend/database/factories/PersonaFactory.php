<?php

namespace Database\Factories;

use App\Models\Persona;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Persona>
 */
class PersonaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nombres' => fake()->firstName().' '.fake()->firstName(),
            'apellidos' => fake()->lastName().' '.fake()->lastName(),
            'identificacion' => self::identificacionValida(),
            'fecha_nacimiento' => fake()->dateTimeBetween('-60 years', '-18 years')->format('Y-m-d'),
        ];
    }

    /**
     * Diez dígitos sin cuatro iguales consecutivos, como exige el enunciado.
     */
    public static function identificacionValida(): string
    {
        do {
            $numero = fake()->unique()->numerify('##########');
        } while (preg_match('/(\d)\1{3}/', $numero));

        return $numero;
    }
}
