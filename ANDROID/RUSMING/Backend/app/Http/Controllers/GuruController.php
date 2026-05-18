<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Materi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class GuruController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = User::query()->where('role', 'guru');

        if($request->search){
            $query->where('first_name', 'like','%' .$request->search. '%');
        }

        $guru = $query->with('kelas', 'mapels')->get();

        return response()->json(['guru' => $guru]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
    
        $validated = $request->validate([
            'username' => 'required|string|unique:users,username',
            'first_name' => 'required|min:3|max:50',
            'last_name' => 'nullable',
            'tanggal_lahir' => 'required|date',
            'jenis_kelamin' => 'required|in:laki-laki,perempuan',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png',
            'password' => 'required|min:6|max:15',
            'jurusan_id' => 'required|exists:jurusans,id',
            'kelas_ids' => 'required|array',
            'kelas_ids.*' => 'exists:kelas,id',
            'mapel_ids' => 'required|array',
            'mapel_ids.*' => 'exists:mapels,id',
            'materi_ids' => 'nullable|array',
            'materi_ids.*' => 'exists:materis,id',
        ]);
        $avatar = $request->file('avatar')
            ?  "/storage/".$request->file('avatar')->store('avatar', 'public')
            : '/storage/image/profile.png';

        DB::beginTransaction();
        try {
            $user = User::create([
                'username' => $validated['username'],
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'] ?? null,
                'tanggal_lahir' => $validated['tanggal_lahir'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'avatar' => $avatar,
                'password' => bcrypt($validated['password']),
                'role' => 'guru',
            ]);

            $kelasIds = $validated['kelas_ids'] ?? [];
            $mapelIds = $validated['mapel_ids'] ?? [];

            // Validasi: kelas harus milik jurusan
            $kelasInvalid = Kelas::whereIn('id', $kelasIds)
                ->where('jurusan_id', '!=', $validated['jurusan_id'])
                ->exists();
            if ($kelasInvalid) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Validasi gagal',
                    'errors' => [
                        'kelas_ids' => ['Ada kelas yang bukan milik jurusan terpilih.'],
                    ],
                ], 422);
            }

            // Validasi: mapel harus milik kelas terpilih
            $mapelInvalid = Mapel::whereIn('id', $mapelIds)
                ->whereNotIn('kelas_id', $kelasIds)
                ->exists();
            if ($mapelInvalid) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Validasi gagal',
                    'errors' => [
                        'mapel_ids' => ['Ada mapel yang tidak sesuai kelas terpilih.'],
                    ],
                ], 422);
            }

            $user->kelas()->sync($kelasIds);
            $user->mapels()->sync($mapelIds);

            // Jika memilih materi, pastikan materinya berasal dari mapel terpilih
            $materiIds = $validated['materi_ids'] ?? [];
            if (!empty($materiIds)) {
                $materiInvalid = Materi::whereIn('id', $materiIds)
                    ->where(function ($query) use ($mapelIds, $kelasIds) {
                        $query->whereNotIn('mapel_id', $mapelIds)
                            ->orWhereNotIn('kelas_id', $kelasIds);
                    })
                    ->exists();
                if ($materiInvalid) {
                    DB::rollBack();
                    return response()->json([
                        'message' => 'Validasi gagal',
                        'errors' => [
                            'materi_ids' => ['Ada materi yang tidak sesuai mapel terpilih.'],
                        ],
                    ], 422);
                }

                Materi::whereIn('id', $materiIds)->update([
                    'guru_id' => $user->id,
                ]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Data guru berhasil ditambahkan',
                'data' => $user->load('kelas', 'mapels'),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Gagal menambahkan guru',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, string $id)
    {
        $guru = User::with('kelas', 'mapels.kelas')
            ->withCount('materis')
            ->where('role', 'guru')
            ->findOrFail($id);

        $kelasId = $request->query('kelas_id');
        $mapelId = $request->query('mapel_id');

        $materiQuery = Materi::with('mapel.kelas', 'kelas')
            ->where('guru_id', $guru->id);

        if (!empty($mapelId)) {
            $materiQuery->where('mapel_id', $mapelId);
        }

        if (!empty($kelasId)) {
            $materiQuery->where('kelas_id', $kelasId);
        }

        $materis = $materiQuery->get();
        $guru->setRelation('materis', $materis);

        return response()->json(['guru' => $guru]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $guru = User::where('role', 'guru')->findOrFail($id);
        $validated = $request->validate([
            'username' => 'required|string|unique:users,username,' . $guru->id,
            'first_name' => 'required|min:3|max:50',
            'last_name' => 'nullable',
            'tanggal_lahir' => 'required|date',
            'jenis_kelamin' => 'required|in:laki-laki,perempuan',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png',
            'password' => 'nullable|min:6|max:15',
            'jurusan_id' => 'required|exists:jurusans,id',
            'kelas_ids' => 'required|array',
            'kelas_ids.*' => 'exists:kelas,id',
            'mapel_ids' => 'required|array',
            'mapel_ids.*' => 'exists:mapels,id',
            'materi_ids' => 'nullable|array',
            'materi_ids.*' => 'exists:materis,id',
        ]);

        $avatar = $request->file('avatar')
            ?  "/storage/".$request->file('avatar')->store('avatar', 'public')
            : $guru->avatar;

        DB::beginTransaction();
        try {
            if ($request->filled('password')) {
                $guru->password = bcrypt($validated['password']);
            }

            $guru->avatar = $avatar;
            $guru->username = $validated['username'];
            $guru->first_name = $validated['first_name'];
            $guru->last_name = $validated['last_name'] ?? null;
            $guru->tanggal_lahir = $validated['tanggal_lahir'];
            $guru->jenis_kelamin = $validated['jenis_kelamin'];
            $guru->save();

            $kelasIds = $validated['kelas_ids'] ?? [];
            $mapelIds = $validated['mapel_ids'] ?? [];

            $kelasInvalid = Kelas::whereIn('id', $kelasIds)
                ->where('jurusan_id', '!=', $validated['jurusan_id'])
                ->exists();
            if ($kelasInvalid) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Validasi gagal',
                    'errors' => [
                        'kelas_ids' => ['Ada kelas yang bukan milik jurusan terpilih.'],
                    ],
                ], 422);
            }

            $mapelInvalid = Mapel::whereIn('id', $mapelIds)
                ->whereNotIn('kelas_id', $kelasIds)
                ->exists();
            if ($mapelInvalid) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Validasi gagal',
                    'errors' => [
                        'mapel_ids' => ['Ada mapel yang tidak sesuai kelas terpilih.'],
                    ],
                ], 422);
            }

            $guru->kelas()->sync($kelasIds);
            $guru->mapels()->sync($mapelIds);

            $materiIds = $validated['materi_ids'] ?? [];
            if (!empty($materiIds)) {
                $materiInvalid = Materi::whereIn('id', $materiIds)
                    ->where(function ($query) use ($mapelIds, $kelasIds) {
                        $query->whereNotIn('mapel_id', $mapelIds)
                            ->orWhereNotIn('kelas_id', $kelasIds);
                    })
                    ->exists();
                if ($materiInvalid) {
                    DB::rollBack();
                    return response()->json([
                        'message' => 'Validasi gagal',
                        'errors' => [
                            'materi_ids' => ['Ada materi yang tidak sesuai mapel terpilih.'],
                        ],
                    ], 422);
                }

                Materi::whereIn('id', $materiIds)->update([
                    'guru_id' => $guru->id,
                ]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Guru berhasil diperbaharui',
                'data' => $guru->load('kelas', 'mapels'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Gagal memperbaharui guru',
                'error' => $e->getMessage(),
            ], 500);
        }

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        User::where('role', 'guru')->findOrFail($id)->delete();
        return response()->json(['message' => '1 data guru berhasil dihapus']);
    }
}
