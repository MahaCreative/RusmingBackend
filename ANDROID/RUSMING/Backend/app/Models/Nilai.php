<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Nilai extends Model
{
    use HasFactory;

    protected $fillable = [
        'siswa_id',
        'kuis_id',
        'nilai',
        'tanggal_pekerjaan',
        'durasi_pengerjaan',
        'grade',
        'status',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }

    public function kuis(): BelongsTo
    {
        return $this->belongsTo(Kuis::class);
    }
}
