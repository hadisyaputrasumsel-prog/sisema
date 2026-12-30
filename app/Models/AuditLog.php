<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'user_name', 'role', 'aksi', 'target_type', 'target_id', 'prodi_id', 'keterangan', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public static function catat(string $aksi, string $keterangan, ?Model $target = null, ?int $prodiId = null): void
    {
        try {
            $user = auth()->user();
            static::create([
                'user_id' => $user?->id,
                'user_name' => $user?->name ?? 'Sistem',
                'role' => $user?->role,
                'aksi' => $aksi,
                'target_type' => $target ? class_basename($target) : null,
                'target_id' => $target?->getKey(),
                'prodi_id' => $prodiId ?? ($target->prodi_id ?? null),
                'keterangan' => $keterangan,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
