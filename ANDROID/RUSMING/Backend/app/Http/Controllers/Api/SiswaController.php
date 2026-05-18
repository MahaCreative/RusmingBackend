<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kuis;
use App\Models\Materi;
use App\Models\MateriProgress;
use App\Models\Nilai;
use App\Models\User;
use Illuminate\Http\Request;

class SiswaController extends Controller
{
    private function buildSummary(User $siswa)
    {
        $siswa->load('kelasRel.jurusan');
        $kelasId = $siswa->kelas_id;

        $materiTotal = Materi::where('kelas_id', $kelasId)->count();
        $materiCompleted = MateriProgress::where('siswa_id', $siswa->id)
            ->where('status', 'completed')
            ->count();
        $materiBelum = max(0, $materiTotal - $materiCompleted);

        $kuisTotal = Kuis::whereHas('materi', function ($q) use ($kelasId) {
            $q->where('kelas_id', $kelasId);
        })->count();

        $nilaiQuery = Nilai::where('siswa_id', $siswa->id)
            ->whereHas('kuis.materi', function ($q) use ($kelasId) {
                $q->where('kelas_id', $kelasId);
            });

        $kuisDikerjakan = (clone $nilaiQuery)->count();
        $kuisLulus = (clone $nilaiQuery)->where('status', 'lulus')->count();
        $kuisGagal = (clone $nilaiQuery)->where('status', 'gagal')->count();
        $kuisBelum = max(0, $kuisTotal - $kuisDikerjakan);

        $materiDoneList = MateriProgress::with('materi.mapel', 'materi.kelas')
            ->where('siswa_id', $siswa->id)
            ->latest()
            ->limit(5)
            ->get();

        $nilaiList = Nilai::with('kuis.materi')
            ->where('siswa_id', $siswa->id)
            ->latest()
            ->limit(5)
            ->get();

        return [
            'siswa' => $siswa,
            'materi' => [
                'total' => $materiTotal,
                'completed' => $materiCompleted,
                'belum' => $materiBelum,
                'list' => $materiDoneList,
            ],
            'kuis' => [
                'total' => $kuisTotal,
                'dikerjakan' => $kuisDikerjakan,
                'lulus' => $kuisLulus,
                'gagal' => $kuisGagal,
                'belum' => $kuisBelum,
                'list' => $nilaiList,
            ],
        ];
    }
    /**
     * List siswa (view only) for guru.
     */
    public function index(Request $request)
    {
        $query = User::with('kelasRel.jurusan')
            ->where('role', 'siswa');

        if ($request->has('kelas_id')) {
            $query->where('kelas_id', $request->kelas_id);
        }

        if ($request->has('guru_id')) {
            $guruId = $request->guru_id;
            $query->whereIn('kelas_id', function ($q) use ($guruId) {
                $q->select('kelas_id')->from('guru_kelas')->where('guru_id', $guruId);
            });
        }

        $siswas = $query->paginate(20);

        return response()->json([
            'message' => 'Siswas retrieved successfully',
            'data' => $siswas,
        ]);
    }

    /**
     * Show siswa info.
     */
    public function show(User $siswa)
    {
        $siswa->load('kelasRel.jurusan');

        return response()->json([
            'message' => 'Siswa retrieved successfully',
            'data' => $siswa,
        ]);
    }

    /**
     * Summary for siswa detail.
     */
    public function summary(User $siswa)
    {
        return response()->json([
            'message' => 'Siswa summary retrieved successfully',
            'data' => $this->buildSummary($siswa),
        ]);
    }

    /**
     * Summary for authenticated siswa.
     */
    public function mySummary(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        return response()->json([
            'message' => 'Siswa summary retrieved successfully',
            'data' => $this->buildSummary($user),
        ]);
    }
}
