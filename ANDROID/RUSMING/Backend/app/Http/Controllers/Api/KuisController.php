<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kuis;
use Illuminate\Http\Request;

class KuisController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Kuis::with('materi');

        // Filter by materi_id if provided
        if ($request->has('materi_id')) {
            $query->where('materi_id', $request->materi_id);
        }

        // Filter by status if provided
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $kuis = $query->paginate(15);

        return response()->json([
            'message' => 'Kuis retrieved successfully',
            'data' => $kuis,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'materi_id' => 'required|exists:materis,id',
            'judul_kuis' => 'required',
            'deskripsi_kuis' => 'sometimes',
            'waktu_pengerjaan' => 'required|numeric',
            'passing_grade' => 'required|numeric|min:0|max:100',
            'status' => 'required|in:draft,published',
            'thumbnail' => 'nullable|image|mimes:jpeg,jpg,png,webp',
        ]);

        $validated['tanggal_dibuat'] = now()->format('Y-m-d');
        $validated['kode_kuis'] = 'KZS' . time();

        if ($request->file('thumbnail')) {
            $path = $request->file('thumbnail')->store('image/kuis', 'public');
            $validated['thumbnail'] = $path ? '/storage/' . $path : null;
        }

        $kuis = Kuis::create($validated);

        return response()->json([
            'message' => 'Kuis created successfully',
            'data' => $kuis->load('materi'),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Kuis $kuis)
    {
        $kuis->load('materi', 'soals', 'nilais');

        return response()->json([
            'message' => 'Kuis retrieved successfully',
            'data' => $kuis,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Kuis $kuis)
    {
        $validated = $request->validate([
            'judul_kuis' => 'sometimes',
            'deskripsi_kuis' => 'sometimes',
            'waktu_pengerjaan' => 'sometimes|numeric',
            'passing_grade' => 'sometimes|numeric|min:0|max:100',
            'status' => 'sometimes|in:draft,published',
            'thumbnail' => 'nullable|image|mimes:jpeg,jpg,png,webp',
        ]);

        $validated['tanggal_diperbarui'] = now()->format('Y-m-d');

        if ($request->file('thumbnail')) {
            $path = $request->file('thumbnail')->store('image/kuis', 'public');
            $validated['thumbnail'] = $path ? '/storage/' . $path : $kuis->thumbnail;
        }

        $kuis->update($validated);

        return response()->json([
            'message' => 'Kuis updated successfully',
            'data' => $kuis->load('materi'),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Kuis $kuis)
    {
        $kuis->delete();

        return response()->json([
            'message' => 'Kuis deleted successfully',
        ]);
    }

    /**
     * Get soals for a kuis
     */
    public function getSoals(Kuis $kuis)
    {
        $soals = $kuis->soals()->get();

        return response()->json([
            'message' => 'Soals retrieved successfully',
            'data' => $soals,
        ]);
    }
}
