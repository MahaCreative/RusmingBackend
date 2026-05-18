<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Jurusan;

class Mapel extends Model
{
    use HasFactory;

    protected $fillable = [
        'kelas_id',
        'kode_mapel',
        'nama_mapel',
        'jenis_mapel',
    ];

    public function gurus(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'guru_mapel', 'mapel_id', 'guru_id')
            ->withTimestamps();
    }

    public function jurusans(): BelongsToMany
    {
        return $this->belongsToMany(Jurusan::class, 'jurusan_mapel', 'mapel_id', 'jurusan_id')
            ->withTimestamps();
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function materis(): HasMany
    {
        return $this->hasMany(Materi::class);
    }
}
