<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\JurusanController;
use App\Http\Controllers\Api\KelasController;
use App\Http\Controllers\Api\MapelController;
use App\Http\Controllers\Api\MateriController;
use App\Http\Controllers\Api\KuisController;
use App\Http\Controllers\Api\SoalController;
use App\Http\Controllers\Api\NilaiController;
use App\Http\Controllers\Api\MateriProgressController;
use App\Http\Controllers\Api\SiswaController;
use App\Http\Controllers\GuruController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public routes
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::get('/get-data', function(){
        return response()->json(['message' => 'API is working']);
    });
    // Public read-only access
    Route::get('jurusans', [JurusanController::class, 'index']);
    Route::get('jurusans/{jurusan}/kelas', [JurusanController::class, 'kelas']);
    Route::get('jurusans/{jurusan}', [JurusanController::class, 'show']);
    Route::get('kelas/jurusan/{jurusan}', [KelasController::class, 'byJurusan']);
    Route::get('kelas', [KelasController::class, 'index']);
    Route::get('kelas/{kelas}', [KelasController::class, 'show']);
    Route::get('mapels/kelas/{kelas}', [MapelController::class, 'byKelas']);
    Route::get('mapels', [MapelController::class, 'index']);
    Route::get('mapels/{mapel}', [MapelController::class, 'show']);
    Route::get('materis/mapel/{mapelId}', [MateriController::class, 'byMapel']);
    Route::get('materis', [MateriController::class, 'index']);
    Route::get('materis/{materi}', [MateriController::class, 'show']);
    // Protected routes
    Route::middleware('auth:sanctum')->group(function () {
        // Auth
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/profile', [AuthController::class, 'profile']);
        Route::put('/auth/profile', [AuthController::class, 'updateProfile']);

        // Jurusan
        Route::apiResource('jurusans', JurusanController::class)
            ->except(['index', 'show']);
        Route::apiResource('guru', GuruController::class);
        // Kelas
        Route::apiResource('kelas', KelasController::class)
            ->parameters(['kelas' => 'kelas'])
            ->except(['index', 'show']);

        // Mapel
        Route::apiResource('mapels', MapelController::class)
            ->except(['index', 'show']);

        // Materi
        Route::apiResource('materis', MateriController::class)
            ->except(['index', 'show']);
        Route::post('materis/upload-media', [MateriController::class, 'uploadMedia']);

        // Kuis
        Route::apiResource('kuis', KuisController::class);

        // Soal
        Route::apiResource('soals', SoalController::class);

        // Nilai
        Route::get('nilais/summary', [NilaiController::class, 'summary']);
        Route::apiResource('nilais', NilaiController::class);
        Route::get('materi-progress/summary', [MateriProgressController::class, 'summary']);
        Route::apiResource('materi-progress', MateriProgressController::class)
            ->only(['index', 'store', 'update']);
        Route::get('siswas/me/summary', [SiswaController::class, 'mySummary']);
        Route::get('siswas/{siswa}/summary', [SiswaController::class, 'summary']);
        Route::apiResource('siswas', SiswaController::class)
            ->only(['index', 'show']);

        // Additional routes
        Route::get('/kuis/{id}/soals', [KuisController::class, 'getSoals']);
        Route::post('/kuis/{id}/submit', [NilaiController::class, 'submitKuis']);
        Route::get('/nilais/siswa/{id}', [NilaiController::class, 'getNilaiByStudent']);
    });
});
