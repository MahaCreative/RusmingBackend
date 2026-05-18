<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Nilai;
use App\Models\Kuis;
use App\Models\Materi;
use App\Models\User;
use Illuminate\Http\Request;

class NilaiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Nilai::with('siswa', 'kuis.materi', 'kuis.materi.mapel', 'kuis.materi.kelas');

        if ($request->has('siswa_id')) {
            $query->where('siswa_id', $request->siswa_id);
        }

        if ($request->has('kuis_id')) {
            $query->where('kuis_id', $request->kuis_id);
        }

        if ($request->has('guru_id')) {
            $query->whereHas('kuis.materi', function ($q) use ($request) {
                $q->where('guru_id', $request->guru_id);
            });
        }

        if ($request->has('materi_id')) {
            $query->whereHas('kuis', function ($q) use ($request) {
                $q->where('materi_id', $request->materi_id);
            });
        }

        if ($request->has('kelas_id')) {
            $query->whereHas('kuis.materi', function ($q) use ($request) {
                $q->where('kelas_id', $request->kelas_id);
            });
        }

        if ($request->has('mapel_id')) {
            $query->whereHas('kuis.materi', function ($q) use ($request) {
                $q->where('mapel_id', $request->mapel_id);
            });
        }

        $nilais = $query->paginate(20);

        return response()->json([
            'message' => 'Nilais retrieved successfully',
            'data' => $nilais,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'siswa_id' => 'required|exists:users,id',
            'kuis_id' => 'required|exists:kuis,id',
            'nilai' => 'required|numeric|min:0|max:100',
            'durasi_pengerjaan' => 'required',
            'grade' => 'required|in:A,B,C,D,E',
        ]);

        $validated['tanggal_pekerjaan'] = now()->format('Y-m-d');
        $validated['status'] = $validated['nilai'] >= 70 ? 'lulus' : 'gagal';

        $nilai = Nilai::create($validated);

        return response()->json([
            'message' => 'Nilai created successfully',
            'data' => $nilai->load('siswa', 'kuis'),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Nilai $nilai)
    {
        $nilai->load('siswa', 'kuis');

        return response()->json([
            'message' => 'Nilai retrieved successfully',
            'data' => $nilai,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Nilai $nilai)
    {
        $validated = $request->validate([
            'nilai' => 'sometimes|numeric|min:0|max:100',
            'durasi_pengerjaan' => 'sometimes',
            'grade' => 'sometimes|in:A,B,C,D,E',
        ]);

        if (isset($validated['nilai'])) {
            $validated['status'] = $validated['nilai'] >= 70 ? 'lulus' : 'gagal';
        }

        $nilai->update($validated);

        return response()->json([
            'message' => 'Nilai updated successfully',
            'data' => $nilai->load('siswa', 'kuis'),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Nilai $nilai)
    {
        $nilai->delete();

        return response()->json([
            'message' => 'Nilai deleted successfully',
        ]);
    }

    /**
     * Get nilais for a specific student
     */
    public function getNilaiByStudent($studentId)
    {
        $nilais = Nilai::where('siswa_id', $studentId)
            ->with('kuis')
            ->paginate(20);

        return response()->json([
            'message' => 'Nilais retrieved successfully',
            'data' => $nilais,
        ]);
    }

    /**
     * Submit kuis answer and calculate score
     */
    public function submitKuis(Request $request, $kuisId)
    {
        $validated = $request->validate([
            'siswa_id' => 'required|exists:users,id',
            'jawaban' => 'required|array', // array of {soal_id: answer}
            'durasi_pengerjaan' => 'required',
        ]);

        $kuis = Kuis::findOrFail($kuisId);
        $soals = $kuis->soals;

        // Calculate score
        $benar = 0;
        foreach ($validated['jawaban'] as $soalId => $jawaban) {
            $soal = $soals->find($soalId);
            if ($soal && $soal->jawaban_benar === $jawaban) {
                $benar++;
            }
        }

        $nilai = ($benar / $soals->count()) * 100;
        $grade = $this->hitungGrade($nilai);
        $status = $nilai >= $kuis->passing_grade ? 'lulus' : 'gagal';

        // Save to database
        $nilaiData = Nilai::create([
            'siswa_id' => $validated['siswa_id'],
            'kuis_id' => $kuisId,
            'nilai' => ceil($nilai),
            'tanggal_pekerjaan' => now()->format('Y-m-d'),
            'durasi_pengerjaan' => $validated['durasi_pengerjaan'],
            'grade' => $grade,
            'status' => $status,
        ]);

        return response()->json([
            'message' => 'Kuis submitted successfully',
            'data' => [
                'nilai' => ceil($nilai),
                'benar' => $benar,
                'total' => $soals->count(),
                'grade' => $grade,
                'status' => $status,
                'record' => $nilaiData->load('siswa', 'kuis'),
            ],
        ]);
    }

    /**
     * Summary nilai (avg for guru or detail per kuis).
     */
    public function summary(Request $request)
    {
        if ($request->has('kuis_id')) {
            $kuis = Kuis::with('materi')->find($request->kuis_id);
            if (!$kuis || !$kuis->materi) {
                return response()->json([
                    'message' => 'Kuis not found',
                ], 404);
            }
            $total = User::where('role', 'siswa')
                ->where('kelas_id', $kuis->materi->kelas_id)
                ->count();
            $lulus = Nilai::where('kuis_id', $kuis->id)
                ->where('status', 'lulus')
                ->count();
            $gagal = Nilai::where('kuis_id', $kuis->id)
                ->where('status', 'gagal')
                ->count();

            return response()->json([
                'message' => 'Nilai summary',
                'data' => [
                    'total' => $total,
                    'lulus' => $lulus,
                    'gagal' => $gagal,
                ],
            ]);
        }

        $query = Kuis::with('materi');
        if ($request->has('guru_id')) {
            $query->whereHas('materi', function ($q) use ($request) {
                $q->where('guru_id', $request->guru_id);
            });
        }
        if ($request->has('kelas_id')) {
            $query->whereHas('materi', function ($q) use ($request) {
                $q->where('kelas_id', $request->kelas_id);
            });
        }
        if ($request->has('mapel_id')) {
            $query->whereHas('materi', function ($q) use ($request) {
                $q->where('mapel_id', $request->mapel_id);
            });
        }
        if ($request->has('materi_id')) {
            $query->where('materi_id', $request->materi_id);
        }
        $kuisList = $query->get();

        $sumTotal = 0;
        $sumLulus = 0;
        $sumGagal = 0;
        foreach ($kuisList as $k) {
            if (!$k->materi) continue;
            $total = User::where('role', 'siswa')
                ->where('kelas_id', $k->materi->kelas_id)
                ->count();
            $lulus = Nilai::where('kuis_id', $k->id)
                ->where('status', 'lulus')
                ->count();
            $gagal = Nilai::where('kuis_id', $k->id)
                ->where('status', 'gagal')
                ->count();
            $sumTotal += $total;
            $sumLulus += $lulus;
            $sumGagal += $gagal;
        }

        $totalAll = (int) $sumTotal;
        $lulusAll = (int) $sumLulus;
        $gagalAll = (int) $sumGagal;

        return response()->json([
            'message' => 'Nilai summary',
            'data' => [
                'total' => $totalAll,
                'lulus' => $lulusAll,
                'gagal' => $gagalAll,
                'count_kuis' => $kuisList->count(),
            ],
        ]);
    }

    /**
     * Calculate grade from score
     */
    private function hitungGrade($nilai)
    {
        if ($nilai >= 90) return 'A';
        if ($nilai >= 80) return 'B';
        if ($nilai >= 70) return 'C';
        if ($nilai >= 60) return 'D';
        return 'E';
    }
}
