<?php

namespace Database\Factories;

use App\Models\Jurusan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Kelas>
 */
class KelasFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $grades = ['X', 'XI', 'XII'];
        $streams = ['A', 'B', 'C', 'D'];
        $grade = fake()->randomElement($grades);
        $stream = fake()->randomElement($streams);

        return [
            'jurusan_id' => Jurusan::inRandomOrder()->first()?->id ?? Jurusan::factory()->create()->id,
            'nama_kelas' => $grade . ' ' . $stream,
        ];
    }
}
