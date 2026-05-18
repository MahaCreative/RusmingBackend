<?php

namespace Database\Factories;

use App\Models\Kuis;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Soal>
 */
class SoalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $opsi = [
            fake()->sentence(),
            fake()->sentence(),
            fake()->sentence(),
            fake()->sentence(),
        ];

        return [
            'kuis_id' => Kuis::inRandomOrder()->first()?->id ?? Kuis::factory()->create()->id,
            'pertanyaan' => fake()->sentence() . '?',
            'image' => null,
            'opsi_a' => $opsi[0],
            'opsi_b' => $opsi[1],
            'opsi_c' => $opsi[2],
            'opsi_d' => $opsi[3],
            'jawaban_benar' => fake()->randomElement(['A', 'B', 'C', 'D']),
        ];
    }
}
