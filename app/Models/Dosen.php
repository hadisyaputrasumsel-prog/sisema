<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Dosen extends Model
{
    protected $fillable = ['nama', 'nidn', 'prodi_id', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'dosen_id');
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->leftJoin('prodis', 'prodis.id', '=', 'dosens.prodi_id')
            ->select('dosens.*')
            ->where('dosens.aktif', true)
            ->orderBy('prodis.nama')
            ->orderBy('dosens.nama');
    }
}
