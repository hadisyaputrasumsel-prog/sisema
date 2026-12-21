<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratPengantar extends Model
{
    public const JENIS = [
        'Penelitian' => 'Surat Pengantar Penelitian',
        'Magang / KKL' => 'Surat Pengantar Permohonan Magang / KKL',
    ];

    public static function konfigJenis(): array
    {
        return Setting::jenisSurat();
    }

    public static function daftarJenis(): array
    {
        $hasil = [];
        foreach (static::konfigJenis() as $kode => $cfg) {
            $hasil[$kode] = $cfg['label'];
        }

        return $hasil;
    }

    protected $fillable = [
        'user_id', 'prodi_id', 'jenis', 'periode', 'nama', 'nim', 'semester', 'no_hp',
        'kepada', 'instansi', 'alamat_instansi', 'judul', 'tanggal_mulai', 'tanggal_selesai', 'keterangan',
        'status', 'catatan_admin', 'nomor_surat', 'lampiran', 'tanggal_surat', 'nama_dekan', 'nidn_dekan',
        'file_surat', 'nama_file_surat', 'diproses_oleh', 'selesai_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'tanggal_surat' => 'date',
            'selesai_pada' => 'datetime',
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

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'menunggu' => 'Menunggu verifikasi admin',
            'dikembalikan' => 'Dikembalikan',
            'diproses' => 'Sedang diproses (TTD Dekan)',
            'selesai' => 'Selesai · Surat siap diunduh',
            default => $this->status,
        };
    }

    public function statusWarna(): string
    {
        return match ($this->status) {
            'menunggu' => 'kuning',
            'dikembalikan' => 'merah',
            'diproses' => 'biru',
            'selesai' => 'hijau',
            default => 'abu',
        };
    }
}
