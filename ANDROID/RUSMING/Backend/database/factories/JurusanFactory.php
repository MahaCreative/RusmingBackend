<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Jurusan>
 */
class JurusanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        static $counter = 0;
        $jurusans = [
            'Teknik Informatika',
            'Teknik Jaringan Komputer',
            'Rekayasa Perangkat Lunak',
            'Administrasi Perkantoran',
            'Akuntansi',
            'Pemasaran',
            'Tata Kecantikan',
            'Tata Boga',
        ];

        $selected = $jurusans[$counter % count($jurusans)];
        $counter++;

        return [
            'nama_jurusan' => $selected,
        ];
    }
}
