<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use App\Models\Kelas;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class JurusanController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $jurusans = Jurusan::all();

        return response()->json([
            'message' => 'Jurusans retrieved successfully',
            'data' => $jurusans,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_jurusan' => 'required|min:3|unique:jurusans',
            'kelas' => 'nullable|array',
            'kelas.*' => 'required|string|distinct|unique:kelas,nama_kelas',
            'logo' => 'nullable|image|mimes:jpeg,jpg,png,webp'
        ]);

        DB::beginTransaction();
        try {
            // Store ke public disk agar bisa diakses dari web
            $path = $request->file('logo') ? $request->file('logo')->store('image/logo', 'public') : null;
            $logo = $path ? '/storage/' . $path : '/storage/image/thumbnail_default.png';

            $jurusan = Jurusan::create([
                'nama_jurusan' => $request->nama_jurusan,
                'logo' => $logo,
            ]);

            // Jika ada daftar kelas, buat masing-masing
            if ($request->filled('kelas') && is_array($request->kelas)) {
                foreach ($request->kelas as $namaKelas) {
                    // nama_kelas sudah divalidasi unik oleh validator
                    Kelas::create([
                        'jurusan_id' => $jurusan->id,
                        'nama_kelas' => $namaKelas,
                    ]);
                }
            }

            DB::commit();

            $jurusan->load('kelas');

            return response()->json([
                'message' => 'Jurusan created successfully',
                'data' => $jurusan,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create jurusan',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Jurusan $jurusan)
    {
        $jurusan->load('kelas');
        return response()->json([
            'message' => 'Jurusan retrieved successfully',
            'data' => $jurusan,
        ]);
    }

    /**
     * List kelas by jurusan.
     */
    public function kelas(Jurusan $jurusan)
    {
        return response()->json([
            'message' => 'Kelas retrieved successfully',
            'data' => $jurusan->kelas,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Jurusan $jurusan)
    {
        $validated = $request->validate([
            'nama_jurusan' => 'sometimes|min:3|unique:jurusans,nama_jurusan,' . $jurusan->id,
            'logo' => 'nullable|image|mimes:jpeg,jpg,png,webp'
        ]);

        DB::beginTransaction();
        try {
            if ($request->file('logo')) {
                // Store ke public disk agar bisa diakses dari web
                $path = $request->file('logo')->store('image/logo', 'public');
                $jurusan->logo = $path ? '/storage/' . $path : $jurusan->logo;
            }

            if ($request->nama_jurusan) {
                $jurusan->nama_jurusan = $request->nama_jurusan;
            }

            $jurusan->save();

            $existingPayload = $request->input('kelas_existing', '[]');
            $newPayload = $request->input('kelas_new', '[]');

            $kelasExisting = json_decode($existingPayload, true);
            $kelasNew = json_decode($newPayload, true);

            if (!is_array($kelasExisting) || !is_array($kelasNew)) {
                return response()->json([
                    'message' => 'Invalid kelas payload',
                    'errors' => [
                        'kelas' => ['Format data kelas tidak valid.'],
                    ],
                ], 422);
            }

            $validator = Validator::make(
                ['kelas_existing' => $kelasExisting, 'kelas_new' => $kelasNew],
                [
                    'kelas_existing' => 'array',
                    'kelas_existing.*.id' => 'required|integer|exists:kelas,id',
                    'kelas_existing.*.nama_kelas' => 'required|string',
                    'kelas_existing.*.delete' => 'boolean',
                    'kelas_new' => 'array',
                    'kelas_new.*' => 'required|string',
                ]
            );

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $errors = [];

            // Handle existing kelas: update or delete
            foreach ($kelasExisting as $idx => $item) {
                $kelas = Kelas::where('id', $item['id'])
                    ->where('jurusan_id', $jurusan->id)
                    ->first();

                if (!$kelas) {
                    $errors["kelas_existing.$idx.id"] = ['Kelas tidak ditemukan pada jurusan ini.'];
                    continue;
                }

                $nama = trim((string) $item['nama_kelas']);
                $delete = (bool) ($item['delete'] ?? false);

                if ($delete) {
                    $kelas->delete();
                    continue;
                }

                if ($nama === '') {
                    $errors["kelas_existing.$idx.nama_kelas"] = ['Nama kelas wajib diisi.'];
                    continue;
                }

                $duplicate = Kelas::where('nama_kelas', $nama)
                    ->where('id', '!=', $kelas->id)
                    ->exists();

                if ($duplicate) {
                    $errors["kelas_existing.$idx.nama_kelas"] = ['Nama kelas sudah digunakan.'];
                    continue;
                }

                if ($kelas->nama_kelas !== $nama) {
                    $kelas->nama_kelas = $nama;
                    $kelas->save();
                }
            }

            // Handle new kelas
            foreach ($kelasNew as $idx => $namaKelas) {
                $nama = trim((string) $namaKelas);
                if ($nama === '') {
                    $errors["kelas_new.$idx"] = ['Nama kelas wajib diisi.'];
                    continue;
                }

                $exists = Kelas::where('nama_kelas', $nama)->exists();
                if ($exists) {
                    $errors["kelas_new.$idx"] = ['Nama kelas sudah digunakan.'];
                    continue;
                }

                Kelas::create([
                    'jurusan_id' => $jurusan->id,
                    'nama_kelas' => $nama,
                ]);
            }

            if (!empty($errors)) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Validasi gagal',
                    'errors' => $errors,
                ], 422);
            }

            DB::commit();

            $jurusan->load('kelas');

            return response()->json([
                'message' => 'Jurusan updated successfully',
                'data' => $jurusan,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to update jurusan',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Jurusan $jurusan)
    {
        $jurusan->delete();

        return response()->json([
            'message' => 'Jurusan deleted successfully',
        ]);
    }
}
