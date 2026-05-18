<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MateriProgress extends Model
{
    use HasFactory;

    protected $fillable = [
        'siswa_id',
        'materi_id',
        'status',
        'progress_percent',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }

    public function materi(): BelongsTo
    {
        return $this->belongsTo(Materi::class);
    }
}
