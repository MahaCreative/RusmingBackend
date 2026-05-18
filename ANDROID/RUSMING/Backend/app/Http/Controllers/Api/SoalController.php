<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Soal;
use Illuminate\Http\Request;

class SoalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Soal::with('kuis');

        if ($request->has('kuis_id')) {
            $query->where('kuis_id', $request->kuis_id);
        }

        $soals = $query->paginate(20);

        return response()->json([
            'message' => 'Soals retrieved successfully',
            'data' => $soals,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kuis_id' => 'required|exists:kuis,id',
            'pertanyaan' => 'required',
            'opsi_a' => 'required',
            'opsi_b' => 'required',
            'opsi_c' => 'required',
            'opsi_d' => 'required',
            'jawaban_benar' => 'required|in:A,B,C,D',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp',
        ]);

        if ($request->file('image')) {
            $path = $request->file('image')->store('image/soal', 'public');
            $validated['image'] = $path ? '/storage/' . $path : null;
        }

        $soal = Soal::create($validated);
        try {
            $kuis = $soal->kuis;
            if ($kuis) {
                $kuis->jumlah_soal = $kuis->soals()->count();
                $kuis->save();
            }
        } catch (\Exception $e) {
        }

        return response()->json([
            'message' => 'Soal created successfully',
            'data' => $soal->load('kuis'),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Soal $soal)
    {
        $soal->load('kuis');

        return response()->json([
            'message' => 'Soal retrieved successfully',
            'data' => $soal,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Soal $soal)
    {
        $validated = $request->validate([
            'pertanyaan' => 'sometimes',
            'opsi_a' => 'sometimes',
            'opsi_b' => 'sometimes',
            'opsi_c' => 'sometimes',
            'opsi_d' => 'sometimes',
            'jawaban_benar' => 'sometimes|in:A,B,C,D',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp',
        ]);

        if ($request->file('image')) {
            $path = $request->file('image')->store('image/soal', 'public');
            $validated['image'] = $path ? '/storage/' . $path : $soal->image;
        }

        $soal->update($validated);

        return response()->json([
            'message' => 'Soal updated successfully',
            'data' => $soal->load('kuis'),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Soal $soal)
    {
        $kuis = $soal->kuis;
        $soal->delete();
        try {
            if ($kuis) {
                $kuis->jumlah_soal = $kuis->soals()->count();
                $kuis->save();
            }
        } catch (\Exception $e) {
        }

        return response()->json([
            'message' => 'Soal deleted successfully',
        ]);
    }
}
