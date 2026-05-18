<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Materi;
use App\Models\Mapel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MateriController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Materi::with('guru', 'mapel', 'kelas');

        if (!auth()->check()) {
            $query->where('status', 'published');
        }

        // Filter by mapel_id if provided
        if ($request->has('mapel_id')) {
            $query->where('mapel_id', $request->mapel_id);
        }

        // Filter by kelas_id if provided
        if ($request->has('kelas_id')) {
            $query->where('kelas_id', $request->kelas_id);
        }

        // Filter by guru_id if provided
        if ($request->has('guru_id')) {
            $query->where('guru_id', $request->guru_id);
        }

        // Filter by status if provided
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $materis = $query->paginate(15);

        return response()->json([
            'message' => 'Materis retrieved successfully',
            'data' => $materis,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if ($request->has('isi_materi') && is_string($request->isi_materi)) {
            $decoded = json_decode($request->isi_materi, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return response()->json([
                    'message' => 'Validasi gagal',
                    'errors' => [
                        'isi_materi' => ['Format isi_materi tidak valid.'],
                    ],
                ], 422);
            }
            $request->merge(['isi_materi' => $decoded]);
        }

        $validated = $request->validate([
            'guru_id' => 'required|exists:users,id',
            'mapel_id' => 'required|exists:mapels,id',
            'kelas_id' => 'required|exists:kelas,id',
            'judul_materi' => 'required',
            'isi_materi' => 'required|array',
            'status' => 'required|in:draft,published',
            'thumbnail' => 'nullable|image|mimes:jpeg,jpg,png,webp',
        ]);

        $mapel = Mapel::find($validated['mapel_id']);
        if ($mapel && !empty($mapel->kelas_id) && (int) $mapel->kelas_id !== (int) $validated['kelas_id']) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors' => [
                    'mapel_id' => ['Mapel tidak sesuai dengan kelas terpilih.'],
                ],
            ], 422);
        }

        $validated['tanggal_dibuat'] = now()->format('Y-m-d');

        if ($request->file('thumbnail')) {
            $path = $request->file('thumbnail')->store('image/thumbnail', 'public');
            $validated['thumbnail'] = $path ? '/storage/' . $path : null;
        }

        $materi = Materi::create($validated);

        return response()->json([
            'message' => 'Materi created successfully',
            'data' => $materi->load('guru', 'mapel', 'kelas'),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Materi $materi)
    {
        if (!auth()->check() && $materi->status !== 'published') {
            return response()->json([
                'message' => 'Materi not found',
            ], 404);
        }

        $materi->load('guru', 'mapel', 'kelas', 'kuis');

        return response()->json([
            'message' => 'Materi retrieved successfully',
            'data' => $materi,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Materi $materi)
    {
        if ($request->has('isi_materi') && is_string($request->isi_materi)) {
            $decoded = json_decode($request->isi_materi, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return response()->json([
                    'message' => 'Validasi gagal',
                    'errors' => [
                        'isi_materi' => ['Format isi_materi tidak valid.'],
                    ],
                ], 422);
            }
            $request->merge(['isi_materi' => $decoded]);
        }

        $validated = $request->validate([
            'judul_materi' => 'sometimes',
            'isi_materi' => 'sometimes|array',
            'status' => 'sometimes|in:draft,published',
            'thumbnail' => 'nullable|image|mimes:jpeg,jpg,png,webp',
            'kelas_id' => 'sometimes|exists:kelas,id',
            'mapel_id' => 'sometimes|exists:mapels,id',
        ]);

        $kelasId = $validated['kelas_id'] ?? $materi->kelas_id;
        $mapelId = $validated['mapel_id'] ?? $materi->mapel_id;
        if (!empty($mapelId) && !empty($kelasId)) {
            $mapel = Mapel::find($mapelId);
            if ($mapel && !empty($mapel->kelas_id) && (int) $mapel->kelas_id !== (int) $kelasId) {
                return response()->json([
                    'message' => 'Validasi gagal',
                    'errors' => [
                        'mapel_id' => ['Mapel tidak sesuai dengan kelas terpilih.'],
                    ],
                ], 422);
            }
        }

        $validated['tanggal_diperbarui'] = now()->format('Y-m-d');

        if ($request->file('thumbnail')) {
            $path = $request->file('thumbnail')->store('image/thumbnail', 'public');
            $validated['thumbnail'] = $path ? '/storage/' . $path : $materi->thumbnail;
        }

        $materi->update($validated);

        return response()->json([
            'message' => 'Materi updated successfully',
            'data' => $materi->load('guru', 'mapel', 'kelas'),
        ]);
    }

    /**
     * Upload media for materi blocks (image/video/file).
     */
    public function uploadMedia(Request $request)
    {
        $type = $request->input('type');
        $rules = [
            'file' => 'required|file|max:20480',
            'type' => 'nullable|in:image,video,file',
            'materi_id' => 'required|exists:materis,id',
            'judul_materi' => 'nullable|string',
        ];

        if ($type === 'image') {
            $rules['file'] = 'required|image|mimes:jpeg,jpg,png,webp|max:10240';
        } elseif ($type === 'video') {
            $rules['file'] = 'required|file|mimetypes:video/mp4,video/quicktime,video/webm,video/x-matroska|max:51200';
        }

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $materi = Materi::find($request->input('materi_id'));
        $judul = (string) $request->input('judul_materi', $materi?->judul_materi ?? 'materi');
        $slug = Str::slug($judul);
        if ($slug === '') $slug = 'materi';
        $jenis = $type ?: 'file';

        $folder = "materis/{$slug}/{$jenis}";
        $existing = Storage::disk('public')->files($folder);
        $nextIndex = is_array($existing) ? count($existing) + 1 : 1;

        $ext = $request->file('file')->getClientOriginalExtension();
        $ext = $ext ? strtolower($ext) : ($type === 'image' ? 'jpg' : ($type === 'video' ? 'mp4' : 'bin'));
        $filename = "{$slug}_{$nextIndex}.{$ext}";

        $path = $request->file('file')->storeAs($folder, $filename, 'public');
        $url = $path ? '/storage/' . $path : null;

        return response()->json([
            'message' => 'Upload berhasil',
            'data' => [
                'url' => $url,
                'path' => $path,
                'type' => $type ?? 'file',
            ],
        ], 201);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Materi $materi)
    {
        $materi->delete();

        return response()->json([
            'message' => 'Materi deleted successfully',
        ]);
    }

    /**
     * List materis by mapel.
     */
    public function byMapel(int $mapelId)
    {
        $materis = Materi::with('guru', 'mapel', 'kelas')
            ->where('mapel_id', $mapelId)
            ->when(!auth()->check(), function ($query) {
                $query->where('status', 'published');
            })
            ->get();

        return response()->json([
            'message' => 'Materis retrieved successfully',
            'data' => $materis,
        ]);
    }
}
