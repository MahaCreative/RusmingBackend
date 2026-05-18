<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kuis extends Model
{
    use HasFactory;

    protected $fillable = [
        'materi_id',
        'judul_kuis',
        'deskripsi_kuis',
        'tanggal_dibuat',
        'tanggal_diperbarui',
        'status',
        'waktu_pengerjaan',
        'jumlah_soal',
        'passing_grade',
        'thumbnail',
        'kode_kuis',
    ];

    public function materi(): BelongsTo
    {
        return $this->belongsTo(Materi::class);
    }

    public function soals(): HasMany
    {
        return $this->hasMany(Soal::class);
    }

    public function nilais(): HasMany
    {
        return $this->hasMany(Nilai::class);
    }
}
