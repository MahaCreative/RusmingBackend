<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Jurusan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Mapel>
 */
class MapelFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $mapels = [
            ['Matematika', 'MTH'],
            ['Bahasa Inggris', 'BEN'],
            ['Fisika', 'PHY'],
            ['Kimia', 'CHM'],
            ['Biologi', 'BIO'],
            ['Sejarah', 'HST'],
            ['Geografi', 'GGF'],
            ['Ekonomi', 'ECN'],
            ['Sosiologi', 'SOC'],
            ['Pancasila', 'PNC'],
        ];

        $selected = fake()->randomElement($mapels);

        return [
            'kelas_id' => \App\Models\Kelas::inRandomOrder()->first()?->id
                ?? \App\Models\Kelas::factory()->create()->id,
            'nama_mapel' => $selected[0],
            'kode_mapel' => fake()->unique()->regexify($selected[1] . '[0-9]{4}'),
            'jenis_mapel' => fake()->randomElement(['umum','jurusan']),
        ];
    }

    /**
     * Attach one or more gurus to the mapel after creation.
     */
    public function configure(): static
    {
        return $this->afterCreating(function ($mapel) {
            $guruIds = User::where('role', 'guru')->inRandomOrder()->limit(2)->pluck('id');
            if ($guruIds->isEmpty()) {
                $guruIds = collect([User::factory()->guru()->create()->id]);
            }
            $mapel->gurus()->sync($guruIds->all());

            // Attach one or two jurusans to this mapel for many-to-many relation
            $jurusanIds = Jurusan::inRandomOrder()->limit(2)->pluck('id');
            if ($jurusanIds->isEmpty()) {
                $jurusanIds = collect([Jurusan::factory()->create()->id]);
            }
            $mapel->jurusans()->sync($jurusanIds->all());
        });
    }
}
