<?php

namespace Database\Factories;

use App\Models\Kuis;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Nilai>
 */
class NilaiFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nilai = fake()->numberBetween(40, 100);
        $grade = $this->getGrade($nilai);

        return [
            'siswa_id' => User::where('role', 'siswa')->inRandomOrder()->first()?->id ?? User::factory()->create()->id,
            'kuis_id' => Kuis::inRandomOrder()->first()?->id ?? Kuis::factory()->create()->id,
            'nilai' => $nilai,
            'tanggal_pekerjaan' => fake()->dateTime()->format('Y-m-d'),
            'durasi_pengerjaan' => fake()->randomElement(['25', '30', '35', '40', '45']) . ' menit',
            'grade' => $grade,
            'status' => $nilai >= 70 ? 'lulus' : 'gagal',
        ];
    }

    /**
     * Get grade based on nilai (score).
     */
    private function getGrade(int $nilai): string
    {
        if ($nilai >= 90) return 'A';
        if ($nilai >= 80) return 'B';
        if ($nilai >= 70) return 'C';
        if ($nilai >= 60) return 'D';
        return 'E';
    }
}
