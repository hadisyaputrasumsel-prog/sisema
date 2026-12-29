<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pendaftaran extends Model
{
    /** Kelengkapan berkas sesuai Formulir Pendaftaran Seminar KKL/Magang (default). */
    public const BERKAS = [
        'Menunjukkan lembar Konsultasi persetujuan ujian seminar KKL / Magang dari Dosen Pembimbing',
        'Menunjukkan Lembar Penilaian yang telah diisi oleh Pembimbing Lapangan KKL / Magang (A1 & A2)',
        'Membawa 2 eksemplar draft laporan KKL / Magang',
        'Membawa Berita Acara dan print-out lembar penilaian ujian seminar KKL/Magang',
    ];

    /** Berkas yang diunggah secara digital oleh mahasiswa (default KKL/Magang). */
    public const BERKAS_UNGGAH = [
        'File lembar Konsultasi persetujuan ujian seminar KKL / Magang dari Dosen Pembimbing',
        'File Lembar Penilaian yang telah diisi oleh Pembimbing Lapangan KKL / Magang (A1 & A2)',
        'File draft laporan KKL / Magang',
    ];

    public static function konfigJenis(): array
    {
        return Setting::jenisSeminar();
    }

    public static function daftarJenis(): array
    {
        return array_keys(static::konfigJenis());
    }

    public static function butuhDuaPembimbing(?string $jenis): bool
    {
        $cfg = static::konfigJenis()[$jenis ?? ''] ?? null;

        return $cfg ? (bool) $cfg['dua_pembimbing'] : in_array($jenis, ['Proposal Skripsi', 'Skripsi'], true);
    }

    public static function butuhDuaPenguji(?string $jenis): bool
    {
        return static::butuhDuaPembimbing($jenis);
    }

    public static function berkasUntuk(?string $jenis): array
    {
        $cfg = static::konfigJenis()[$jenis ?? ''] ?? null;
        if ($cfg && ! empty($cfg['berkas_fisik'])) {
            return $cfg['berkas_fisik'];
        }

        return match ($jenis) {
            'Proposal Skripsi' => [
                'Menunjukkan lembar Konsultasi persetujuan ujian Proposal Skripsi dari Dosen Pembimbing 1 & 2',
                'Membawa 2 eksemplar draft Proposal Skripsi',
                'Membawa Berita Acara dan print-out lembar penilaian ujian Proposal Skripsi',
            ],
            'Skripsi' => [
                'Menunjukkan lembar Konsultasi persetujuan ujian Skripsi dari Dosen Pembimbing 1 & 2',
                'Membawa 2 eksemplar draft Skripsi',
                'Membawa Berita Acara dan print-out lembar penilaian ujian Skripsi',
            ],
            default => self::BERKAS,
        };
    }

    public static function berkasUnggahUntuk(?string $jenis): array
    {
        $cfg = static::konfigJenis()[$jenis ?? ''] ?? null;
        if ($cfg && ! empty($cfg['berkas_unggah'])) {
            return $cfg['berkas_unggah'];
        }

        return match ($jenis) {
            'Proposal Skripsi' => [
                'File lembar Konsultasi persetujuan ujian Proposal Skripsi dari Dosen Pembimbing 1 & 2',
                'File draft Proposal Skripsi',
            ],
            'Skripsi' => [
                'File lembar Konsultasi persetujuan ujian Skripsi dari Dosen Pembimbing 1 & 2',
                'File draft Skripsi',
            ],
            default => self::BERKAS_UNGGAH,
        };
    }

    public const STATUS = [
        'menunggu' => ['Menunggu verifikasi', 'kuning'],
        'dikembalikan' => ['Perlu dilengkapi', 'merah'],
        'terverifikasi' => ['Terverifikasi, menunggu jadwal', 'biru'],
        'terjadwal' => ['Terjadwal', 'hijau'],
    ];

    public const JENIS = ['KKL', 'Magang', 'Proposal Skripsi', 'Skripsi'];

    public const HASIL_STATUS = [
        'Lulus tanpa syarat',
        'Lulus dengan syarat: Perbaikan laporan',
        'Lulus dengan syarat: Pemberian tugas',
        'Lulus dengan syarat: Ditunda hasilnya',
        'Tidak lulus',
    ];

    public const HASIL_NILAI = ['A', 'B', 'C', 'D', 'E'];

    protected $fillable = [
        'user_id', 'nama', 'nim', 'prodi_id', 'semester', 'jenis', 'periode', 'no_hp', 'dosen_pembimbing_id', 'dosen_pembimbing_2_id', 'judul', 'berkas',
        'status', 'ceklist', 'catatan', 'verifikator_id', 'diverifikasi_pada',
        'dosen_penguji_id', 'dosen_penguji_2_id', 'ketua_penguji_id', 'tanggal_ujian', 'jam_ujian', 'jam_selesai', 'ruang', 'dijadwalkan_oleh', 'dokumen_jadwal',
        'tanggal_berita_acara', 'hasil_status', 'hasil_nilai', 'nilai_angka', 'berita_acara_file', 'berita_acara_files', 'berita_acara_oleh', 'berita_acara_pada',
    ];

    protected function casts(): array
    {
        return [
            'berkas' => 'array',
            'berita_acara_files' => 'array',
            'ceklist' => 'array',
            'diverifikasi_pada' => 'datetime',
            'tanggal_ujian' => 'date',
            'tanggal_berita_acara' => 'date',
            'berita_acara_pada' => 'datetime',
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

    public function pembimbing(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_pembimbing_id');
    }

    public function pembimbing2(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_pembimbing_2_id');
    }

    public function penguji(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_penguji_id');
    }

    public function penguji2(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_penguji_2_id');
    }

    public function ketuaPenguji(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'ketua_penguji_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifikator_id');
    }

    public function beritaAcaraOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'berita_acara_oleh');
    }

    public function dokumenPascaSeminars(): HasMany
    {
        return $this->hasMany(DokumenPascaSeminar::class)->latest();
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function statusWarna(): string
    {
        return self::STATUS[$this->status][1] ?? 'abu';
    }

    public function bisaDiubahMahasiswa(): bool
    {
        return in_array($this->status, ['menunggu', 'dikembalikan'], true);
    }

    public function jamUjianSingkat(): ?string
    {
        return $this->jam_ujian ? substr($this->jam_ujian, 0, 5) : null;
    }

    public function daftarScanBeritaAcara(): array
    {
        $files = $this->berita_acara_files ?? [];
        if (empty($files) && $this->berita_acara_file) {
            return [['keterangan' => 'Scan Berita Acara', 'path' => $this->berita_acara_file]];
        }

        return array_values($files);
    }

    public function jamSelesaiSingkat(): ?string
    {
        if ($this->jam_selesai) {
            return substr($this->jam_selesai, 0, 5);
        }

        if (! $this->jam_ujian) {
            return null;
        }

        return date('H:i', strtotime($this->jam_ujian) + 1800);
    }

    public function waktuUjian(): ?string
    {
        $mulai = $this->jamUjianSingkat();
        $selesai = $this->jamSelesaiSingkat();

        if (! $mulai) {
            return null;
        }

        return str_replace(':', '.', $mulai).' - '.str_replace(':', '.', $selesai);
    }

    public function namaKetuaPenguji(): ?string
    {
        return $this->ketuaPenguji?->nama ?? $this->pembimbing?->nama;
    }
}
