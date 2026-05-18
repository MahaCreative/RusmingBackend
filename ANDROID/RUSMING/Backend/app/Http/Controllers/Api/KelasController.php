<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Jurusan;
use Illuminate\Http\Request;

class KelasController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $kelas = Kelas::all();

        return response()->json([
            'message' => 'Kelas retrieved successfully',
            'data' => $kelas,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'jurusan_id' => 'required|exists:jurusans,id',
            'nama_kelas' => 'required|unique:kelas',
        ]);

        $kelas = Kelas::create($validated);

        return response()->json([
            'message' => 'Kelas created successfully',
            'data' => $kelas,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Kelas $kelas)
    {
        $kelas->load('mapels');

        return response()->json([
            'message' => 'Kelas retrieved successfully',
            'data' => $kelas,
        ]);
    }

    /**
     * List kelas by jurusan.
     */
    public function byJurusan(Jurusan $jurusan)
    {
        $kelas = $jurusan->kelas()->get();

        return response()->json([
            'message' => 'Kelas retrieved successfully',
            'data' => $kelas,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Kelas $kelas)
    {
     
        $validated = $request->validate([
       
            'nama_kelas' => 'required|unique:kelas,nama_kelas,' . $kelas->id,
        ]);

        $kelas->update($validated);

        return response()->json([
            'message' => 'Kelas updated successfully',
            'data' => $kelas->refresh(),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Kelas $kelas)
    {
        $kelas->delete();

        return response()->json([
            'message' => 'Kelas deleted successfully',
        ]);
    }
}
