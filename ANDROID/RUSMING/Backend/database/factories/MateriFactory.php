<?php

namespace Database\Factories;

use App\Models\Mapel;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Materi>
 */
class MateriFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $kelas = \App\Models\Kelas::inRandomOrder()->first()
            ?? \App\Models\Kelas::factory()->create();
        $mapel = Mapel::where('kelas_id', $kelas->id)->inRandomOrder()->first()
            ?? Mapel::factory()->create(['kelas_id' => $kelas->id]);

        return [
            'guru_id' => User::where('role', 'guru')->inRandomOrder()->first()?->id ?? User::factory()->guru()->create()->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'judul_materi' => fake()->sentence(3),
            'isi_materi' => [
                'paragraf_1' => fake()->paragraphs(3, true),
                'paragraf_2' => fake()->paragraphs(3, true),
            ],
            'tanggal_dibuat' => fake()->dateTime()->format('Y-m-d'),
            'tanggal_diperbarui' => null,
            'status' => fake()->randomElement(['draft', 'published']),
            'thumbnail' => '/storage/image/thumbnail_default.png',
        ];
    }

    /**
     * Indicate that the materi is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'published',
        ]);
    }
}
