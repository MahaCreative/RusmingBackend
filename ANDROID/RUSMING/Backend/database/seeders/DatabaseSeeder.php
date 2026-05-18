<?php

namespace Database\Seeders;

use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\Mapel;
use App\Models\Materi;
use App\Models\MateriProgress;
use App\Models\Nilai;
use App\Models\Soal;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create admin and teachers
        User::factory()->admin()->create([
            'username' => 'admin',
            'first_name' => 'Admin',
            'last_name' => 'Aplikasi',
        ]);

        // Create jurusans (each with 3 kelas, each kelas with 5 guru + 5 siswa)
        $jurusans = Jurusan::factory(3)->create();
        $kelasNames = ['X A', 'XI A', 'XII A'];

        foreach ($jurusans as $jurusan) {
            foreach ($kelasNames as $namaKelas) {
                $kelas = Kelas::create([
                    'jurusan_id' => $jurusan->id,
                    'nama_kelas' => $namaKelas . ' ' . $jurusan->id,
                ]);

                // 5 guru per kelas
                $gurus = User::factory(5)->guru()->create();
                foreach ($gurus as $guru) {
                    $guru->kelas()->syncWithoutDetaching([$kelas->id]);
                }

                // 5 siswa per kelas
                $siswas = User::factory(5)->create(['kelas_id' => $kelas->id]);

                // Mapel for kelas + link jurusan & guru
                $mapels = Mapel::factory(3)->create(['kelas_id' => $kelas->id]);
                foreach ($mapels as $mapel) {
                    $mapel->jurusans()->sync([$jurusan->id]);
                    $mapel->gurus()->sync($gurus->pluck('id')->random(2)->all());

                    // Materi for mapel
                    $materis = Materi::factory(2)->published()->create([
                        'kelas_id' => $kelas->id,
                        'mapel_id' => $mapel->id,
                        'guru_id' => $gurus->random()->id,
                    ]);

                    foreach ($materis as $materi) {
                        // Materi progress (some students completed)
                        foreach ($siswas as $idx => $siswa) {
                            MateriProgress::create([
                                'siswa_id' => $siswa->id,
                                'materi_id' => $materi->id,
                                'status' => $idx % 2 === 0 ? 'completed' : 'in_progress',
                                'progress_percent' => $idx % 2 === 0 ? 100 : 50,
                                'started_at' => now(),
                                'finished_at' => $idx % 2 === 0 ? now() : null,
                            ]);
                        }

                        // Kuis for materi
                        $kuis = Kuis::factory()->published()->create([
                            'materi_id' => $materi->id,
                        ]);

                        // Soals for kuis
                        Soal::factory(5)->create(['kuis_id' => $kuis->id]);
                        $kuis->update(['jumlah_soal' => $kuis->soals()->count()]);

                        // Nilai for some students in this kelas
                        foreach ($siswas as $siswa) {
                            if (fake()->boolean(70)) {
                                Nilai::factory()->create([
                                    'siswa_id' => $siswa->id,
                                    'kuis_id' => $kuis->id,
                                ]);
                            }
                        }
                    }
                }
            }
        }
    }
}
