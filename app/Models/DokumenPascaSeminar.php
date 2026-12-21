<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenPascaSeminar extends Model
{
    public const KATEGORI_PETUGAS = 'dari_petugas';
    public const KATEGORI_MAHASISWA = 'kelengkapan_mahasiswa';

    protected $fillable = [
        'pendaftaran_id',
        'user_id',
        'peran_pengunggah',
        'kategori',
        'judul_dokumen',
        'catatan',
        'path',
        'nama_file',
    ];

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function labelPeran(): string
    {
        return match ($this->peran_pengunggah) {
            'kaprodi' => 'Kaprodi',
            'pembimbing' => 'Dosen Pembimbing',
            'penguji' => 'Dosen Penguji',
            'mahasiswa' => 'Mahasiswa',
            default => ucfirst($this->peran_pengunggah),
        };
    }
}
