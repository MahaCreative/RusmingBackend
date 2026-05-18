<?php

namespace Database\Factories;

use App\Models\Materi;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Kuis>
 */
class KuisFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'materi_id' => Materi::inRandomOrder()->first()?->id ?? Materi::factory()->create()->id,
            'judul_kuis' => fake()->sentence(3),
            'deskripsi_kuis' => fake()->paragraph(),
            'tanggal_dibuat' => fake()->dateTime()->format('Y-m-d'),
            'tanggal_diperbarui' => null,
            'status' => fake()->randomElement(['draft', 'published']),
            'waktu_pengerjaan' => fake()->randomElement(['30', '45', '60', '90', '120']),
            'jumlah_soal' => 0,
            'passing_grade' => fake()->randomElement([60, 65, 70, 75, 80]),
            'thumbnail' => 'thumbnail_default.png',
            'kode_kuis' => fake()->unique()->regexify('KZS[0-9]{6}'),
        ];
    }

    /**
     * Indicate that the kuis is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'published',
        ]);
    }
}
