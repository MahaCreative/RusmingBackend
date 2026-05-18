<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Materi;
use App\Models\MateriProgress;
use App\Models\User;
use Illuminate\Http\Request;

class MateriProgressController extends Controller
{
    /**
     * List progress (for guru/admin).
     */
    public function index(Request $request)
    {
        $query = MateriProgress::with('siswa', 'materi.mapel', 'materi.kelas', 'materi.guru');

        if ($request->has('siswa_id')) {
            $query->where('siswa_id', $request->siswa_id);
        }

        if ($request->has('materi_id')) {
            $query->where('materi_id', $request->materi_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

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

        $progress = $query->paginate(20);

        return response()->json([
            'message' => 'Materi progress retrieved successfully',
            'data' => $progress,
        ]);
    }

    /**
     * Upsert progress for siswa.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'siswa_id' => 'required|exists:users,id',
            'materi_id' => 'required|exists:materis,id',
            'status' => 'nullable|in:in_progress,completed',
            'progress_percent' => 'nullable|integer|min:0|max:100',
        ]);

        $progress = MateriProgress::updateOrCreate(
            [
                'siswa_id' => $validated['siswa_id'],
                'materi_id' => $validated['materi_id'],
            ],
            [
                'status' => $validated['status'] ?? 'in_progress',
                'progress_percent' => $validated['progress_percent'] ?? 0,
                'started_at' => now(),
                'finished_at' => ($validated['status'] ?? null) === 'completed' ? now() : null,
            ],
        );

        return response()->json([
            'message' => 'Materi progress saved successfully',
            'data' => $progress->load('siswa', 'materi'),
        ], 201);
    }

    /**
     * Update progress.
     */
    public function update(Request $request, MateriProgress $materiProgress)
    {
        $validated = $request->validate([
            'status' => 'nullable|in:in_progress,completed',
            'progress_percent' => 'nullable|integer|min:0|max:100',
        ]);

        if (isset($validated['status']) && $validated['status'] === 'completed') {
            $validated['finished_at'] = now();
            $validated['progress_percent'] = 100;
        }

        $materiProgress->update($validated);

        return response()->json([
            'message' => 'Materi progress updated successfully',
            'data' => $materiProgress->load('siswa', 'materi'),
        ]);
    }

    /**
     * Summary progress (avg for guru or detail per materi).
     */
    public function summary(Request $request)
    {
        if ($request->has('materi_id')) {
            $materi = Materi::find($request->materi_id);
            if (!$materi) {
                return response()->json([
                    'message' => 'Materi not found',
                ], 404);
            }

            $total = User::where('role', 'siswa')
                ->where('kelas_id', $materi->kelas_id)
                ->count();
            $completed = MateriProgress::where('materi_id', $materi->id)
                ->where('status', 'completed')
                ->count();
            $belum = max(0, $total - $completed);

            return response()->json([
                'message' => 'Materi progress summary',
                'data' => [
                    'total' => $total,
                    'completed' => $completed,
                    'belum' => $belum,
                ],
            ]);
        }

        $query = Materi::query();
        if ($request->has('guru_id')) {
            $query->where('guru_id', $request->guru_id);
        }
        if ($request->has('kelas_id')) {
            $query->where('kelas_id', $request->kelas_id);
        }
        if ($request->has('mapel_id')) {
            $query->where('mapel_id', $request->mapel_id);
        }
        $materis = $query->get(['id', 'kelas_id']);

        $sumTotal = 0;
        $sumCompleted = 0;
        foreach ($materis as $m) {
            $total = User::where('role', 'siswa')
                ->where('kelas_id', $m->kelas_id)
                ->count();
            $completed = MateriProgress::where('materi_id', $m->id)
                ->where('status', 'completed')
                ->count();
            $sumTotal += $total;
            $sumCompleted += $completed;
        }

        $totalAll = (int) $sumTotal;
        $completedAll = (int) $sumCompleted;
        $belumAll = max(0, $totalAll - $completedAll);

        return response()->json([
            'message' => 'Materi progress summary',
            'data' => [
                'total' => $totalAll,
                'completed' => $completedAll,
                'belum' => $belumAll,
                'count_materi' => $materis->count(),
            ],
        ]);
    }
}
