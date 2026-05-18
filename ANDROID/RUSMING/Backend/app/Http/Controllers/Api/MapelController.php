<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Mapel;
use App\Models\Kelas;
use App\Models\Jurusan;
use Illuminate\Http\Request;

class MapelController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Mapel::with('gurus', 'jurusans')
            ->withCount('materis');

        if ($request->has('jurusan_id')) {
            $jurusanId = $request->jurusan_id;
            $query->whereHas('jurusans', function ($q) use ($jurusanId) {
                $q->where('jurusan_id', $jurusanId);
            });
        }

        if ($request->has('jenis_mapel')) {
            $query->where('jenis_mapel', $request->jenis_mapel);
        }

        if ($request->has('guru_id')) {
            $guruId = $request->guru_id;
            $query->whereHas('gurus', function ($q) use ($guruId) {
                $q->where('users.id', $guruId);
            });
        }

        $mapels = $query->get();

      
        return response()->json([
            'message' => 'Mapels retrieved successfully',
            'data' => $mapels,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'guru_ids' => 'nullable|array',
            'guru_ids.*' => 'exists:users,id',
            'guru_id' => 'nullable|exists:users,id',
            'jurusan_ids' => 'required_without_all:jurusan_id,items|array|min:1',
            'jurusan_ids.*' => 'exists:jurusans,id',
            'jurusan_id' => 'required_without_all:jurusan_ids,items|exists:jurusans,id',
            'nama_mapel' => 'required_without:items',
            'jenis_mapel' => 'nullable|in:umum,jurusan',
            'items' => 'sometimes|array|min:1',
            'items.*.nama_mapel' => 'required|string',
            'items.*.jenis_mapel' => 'nullable|in:umum,jurusan',
            'items.*.jurusan_ids' => 'required|array|min:1',
            'items.*.jurusan_ids.*' => 'exists:jurusans,id',
        ]);

        $jurusanIds = $request->input('jurusan_ids');
        if (empty($jurusanIds) && $request->filled('jurusan_id')) {
            $jurusanIds = [$request->input('jurusan_id')];
        }
        $jurusanIds = $jurusanIds ?? [];

        $guruIds = $request->input('guru_ids');
        if (empty($guruIds) && $request->filled('guru_id')) {
            $guruIds = [$request->input('guru_id')];
        }
        $guruIds = $guruIds ?? [];

        $created = [];
        if (!empty($validated['items'])) {
            foreach ($validated['items'] as $item) {
                $jenis = $item['jenis_mapel'] ?? 'umum';
                $itemJurusanIds = $item['jurusan_ids'] ?? [];
                if (!$this->validateUniqueNamaMapel($item['nama_mapel'], $jenis, $itemJurusanIds)) {
                    return response()->json([
                        'message' => 'Validasi gagal',
                        'errors' => [
                            'nama_mapel' => ['Nama mapel sudah ada sesuai aturan jenis mapel.'],
                        ],
                    ], 422);
                }

                $mapel = Mapel::create([
                    'kode_mapel' => $this->generateKodeMapel($item['nama_mapel']),
                    'nama_mapel' => $item['nama_mapel'],
                    'jenis_mapel' => $jenis,
                ]);
                if (!empty($guruIds)) {
                    $mapel->gurus()->sync($guruIds);
                }
                $mapel->jurusans()->sync($itemJurusanIds);
                $created[] = $mapel->load('gurus', 'jurusans');
            }
        } else {
            $jenis = $validated['jenis_mapel'] ?? 'umum';
            if (!$this->validateUniqueNamaMapel($validated['nama_mapel'], $jenis, $jurusanIds)) {
                return response()->json([
                    'message' => 'Validasi gagal',
                    'errors' => [
                        'nama_mapel' => ['Nama mapel sudah ada sesuai aturan jenis mapel.'],
                    ],
                ], 422);
            }

            $mapel = Mapel::create([
                'kode_mapel' => $this->generateKodeMapel($validated['nama_mapel']),
                'nama_mapel' => $validated['nama_mapel'],
                'jenis_mapel' => $jenis,
            ]);
            if (!empty($guruIds)) {
                $mapel->gurus()->sync($guruIds);
            }
            $mapel->jurusans()->sync($jurusanIds);
            $created[] = $mapel->load('gurus', 'jurusans');
        }

        return response()->json([
            'message' => 'Mapel created successfully',
            'data' => $created,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Mapel $mapel)
    {
        $mapel->load('gurus', 'jurusans', 'materis');

        return response()->json([
            'message' => 'Mapel retrieved successfully',
            'data' => $mapel,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Mapel $mapel)
    {
        $validated = $request->validate([
            'guru_ids' => 'sometimes|array',
            'guru_ids.*' => 'exists:users,id',
            'guru_id' => 'sometimes|exists:users,id',
            'jurusan_ids' => 'sometimes|array|min:1',
            'jurusan_ids.*' => 'exists:jurusans,id',
            'jurusan_id' => 'sometimes|exists:jurusans,id',
            'nama_mapel' => 'sometimes',
            'jenis_mapel' => 'sometimes|in:umum,jurusan',
        ]);

        $newNama = $validated['nama_mapel'] ?? $mapel->nama_mapel;
        $newJenis = $validated['jenis_mapel'] ?? $mapel->jenis_mapel;
        $jurusanIds = $request->input('jurusan_ids');
        if (empty($jurusanIds) && $request->filled('jurusan_id')) {
            $jurusanIds = [$request->input('jurusan_id')];
        }
        $jurusanIds = $jurusanIds ?? ($mapel->jurusans->pluck('id')->all() ?? []);
        if (!empty($newNama) && !empty($newJenis) && !empty($jurusanIds)) {
            if (!$this->validateUniqueNamaMapel($newNama, $newJenis, $jurusanIds, $mapel->id)) {
                return response()->json([
                    'message' => 'Validasi gagal',
                    'errors' => [
                        'nama_mapel' => ['Nama mapel sudah ada sesuai aturan jenis mapel.'],
                    ],
                ], 422);
            }
        }

        $mapel->update([
            'nama_mapel' => $validated['nama_mapel'] ?? $mapel->nama_mapel,
            'jenis_mapel' => $validated['jenis_mapel'] ?? $mapel->jenis_mapel,
        ]);

        if ($request->has('guru_ids') || $request->has('guru_id')) {
            $guruIds = $request->input('guru_ids');
            if (empty($guruIds) && $request->filled('guru_id')) {
                $guruIds = [$request->input('guru_id')];
            }
            $mapel->gurus()->sync($guruIds ?? []);
        }

        if ($request->has('jurusan_ids') || $request->has('jurusan_id')) {
            $mapel->jurusans()->sync($jurusanIds ?? []);
        }

        return response()->json([
            'message' => 'Mapel updated successfully',
            'data' => $mapel->load('gurus', 'jurusans'),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Mapel $mapel)
    {
        $mapel->delete();

        return response()->json([
            'message' => 'Mapel deleted successfully',
        ]);
    }

    /**
     * List mapels by kelas.
     */
    public function byKelas(Kelas $kelas)
    {
        $mapels = $kelas->mapels()
            ->with('gurus', 'jurusans')
            ->withCount('materis')
            ->get();

        return response()->json([
            'message' => 'Mapels retrieved successfully',
            'data' => $mapels,
        ]);
    }

    private function generateKodeMapel(string $namaMapel): string
    {
        $prefix = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $namaMapel));
        $prefix = substr($prefix, 0, 3);
        if ($prefix === '') {
            $prefix = 'MAP';
        }

        do {
            $code = $prefix . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while (Mapel::where('kode_mapel', $code)->exists());

        return $code;
    }

    private function validateUniqueNamaMapel(
        string $namaMapel,
        string $jenisMapel,
        array $jurusanIds,
        ?int $ignoreId = null
    ): bool {
        $query = Mapel::query()
            ->where('nama_mapel', $namaMapel)
            ->where('jenis_mapel', $jenisMapel);

        if (!empty($ignoreId)) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($jenisMapel === 'umum') {
            return !$query->exists();
        }

        if (empty($jurusanIds)) {
            return true;
        }

        return !$query->whereHas('jurusans', function ($q) use ($jurusanIds) {
            $q->whereIn('jurusan_id', $jurusanIds);
        })->exists();
    }
}
