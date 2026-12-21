<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pesan extends Model
{
    protected $fillable = [
        'pengirim_id',
        'penerima_id',
        'isi',
        'lampiran_path',
        'lampiran_nama',
        'lampiran_tipe',
        'dibaca_pada',
    ];

    protected function casts(): array
    {
        return [
            'dibaca_pada' => 'datetime',
        ];
    }

    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengirim_id');
    }

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penerima_id');
    }

    public function lampiranUrl(): ?string
    {
        return $this->lampiran_path
            ? route('chat.lampiran', $this, false)
            : null;
    }

    public function ringkasan(): string
    {
        if (trim((string) $this->isi) !== '') {
            return (string) $this->isi;
        }

        return match ($this->lampiran_tipe) {
            'gambar' => '[Gambar]',
            'suara' => '[Pesan Suara]',
            default => $this->lampiran_nama ? '[File: '.$this->lampiran_nama.']' : '[Lampiran]',
        };
    }
}
