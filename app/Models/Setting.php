<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        return static::where('key', $key)->value('value') ?? $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function periodeAktif(): string
    {
        return static::getValue('periode_aktif') ?: config('sipsem.periode');
    }

    public static function tanggalPenting(): array
    {
        try {
            if (! Schema::hasTable('settings')) {
                return [];
            }
            $raw = static::getValue('tanggal_penting');
            $data = $raw ? json_decode($raw, true) : [];

            return is_array($data) ? array_values($data) : [];
        } catch (\Throwable) {
            return [];
        }
    }

    public static function tanggalPentingUntuk(?int $prodiId = null): array
    {
        return array_values(array_filter(
            static::tanggalPenting(),
            fn (array $item) => empty($item['prodi_id']) || ($prodiId && (int) $item['prodi_id'] === $prodiId)
        ));
    }

    public static function simpanTanggalPenting(array $items): void
    {
        static::setValue('tanggal_penting', json_encode(array_values($items), JSON_UNESCAPED_UNICODE));
    }

    public static function ruangan(): array
    {
        $default = config('sipsem.ruangan', []);

        try {
            if (! Schema::hasTable('settings')) {
                return $default;
            }
            $raw = static::getValue('ruangan');
            if ($raw === null) {
                return $default;
            }
            $data = json_decode($raw, true);

            return is_array($data) ? $data : $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function simpanRuangan(array $grup): void
    {
        $bersih = [];
        foreach ($grup as $kampus => $daftar) {
            $kampus = trim((string) $kampus);
            if ($kampus === '' || ! is_array($daftar)) {
                continue;
            }
            $list = array_values(array_unique(array_filter(array_map('trim', $daftar), fn ($v) => $v !== '')));
            if ($list) {
                $bersih[$kampus] = $list;
            }
        }
        ksort($bersih, SORT_NATURAL | SORT_FLAG_CASE);
        static::setValue('ruangan', json_encode($bersih, JSON_UNESCAPED_UNICODE));
    }

    public static function tanggalCetakUntuk(?int $prodiId = null): ?string
    {
        try {
            if (! Schema::hasTable('settings')) {
                return null;
            }

            return static::getValue('tanggal_cetak_'.($prodiId ?? 'umum'));
        } catch (\Throwable) {
            return null;
        }
    }

    public static function simpanTanggalCetak(?int $prodiId, ?string $tanggal): void
    {
        static::setValue('tanggal_cetak_'.($prodiId ?? 'umum'), $tanggal);
    }

    public static function mailSettings(): array
    {
        $rows = static::whereIn('key', [
            'mail_mailer', 'mail_host', 'mail_port', 'mail_scheme',
            'mail_username', 'mail_password', 'mail_from_address', 'mail_from_name',
        ])->pluck('value', 'key');

        $password = null;
        if (! empty($rows['mail_password'])) {
            try {
                $password = Crypt::decryptString($rows['mail_password']);
            } catch (\Throwable) {
                $password = null;
            }
        }

        $host = $rows['mail_host'] ?? config('mail.mailers.smtp.host');
        $port = $rows['mail_port'] ?? config('mail.mailers.smtp.port');

        return [
            'mail_mailer' => $rows['mail_mailer'] ?? config('mail.default'),
            'mail_host' => ($host === '127.0.0.1' || empty($host)) ? 'smtp.gmail.com' : $host,
            'mail_port' => ($port == 2525 || empty($port)) ? 587 : $port,
            'mail_scheme' => $rows['mail_scheme'] ?? config('mail.mailers.smtp.scheme'),
            'mail_username' => $rows['mail_username'] ?? config('mail.mailers.smtp.username'),
            'has_password' => ! empty($rows['mail_password']),
            'mail_password' => $password,
            'mail_from_address' => $rows['mail_from_address'] ?? config('mail.from.address'),
            'mail_from_name' => $rows['mail_from_name'] ?? config('mail.from.name'),
        ];
    }

    public static function waSettings(): array
    {
        try {
            if (! Schema::hasTable('settings')) {
                return ['wa_mode' => 'off', 'wa_url' => 'http://127.0.0.1:3000', 'wa_session' => 'default', 'has_token' => false, 'wa_token' => null];
            }

            $rows = static::whereIn('key', ['wa_mode', 'wa_url', 'wa_session', 'wa_token'])
                ->pluck('value', 'key');

            $token = null;
            if (! empty($rows['wa_token'])) {
                try {
                    $token = Crypt::decryptString($rows['wa_token']);
                } catch (\Throwable) {
                    $token = null;
                }
            }

            return [
                'wa_mode' => $rows['wa_mode'] ?? 'off',
                'wa_url' => $rows['wa_url'] ?? 'http://127.0.0.1:3000',
                'wa_session' => $rows['wa_session'] ?? 'default',
                'has_token' => ! empty($rows['wa_token']),
                'wa_token' => $token,
            ];
        } catch (\Throwable) {
            return ['wa_mode' => 'off', 'wa_url' => 'http://127.0.0.1:3000', 'wa_session' => 'default', 'has_token' => false, 'wa_token' => null];
        }
    }

    public static function applyMailConfig(): void
    {
        try {
            if (! Schema::hasTable('settings')) {
                return;
            }

            $rows = static::where('key', 'like', 'mail_%')->pluck('value', 'key');
            if ($rows->isEmpty()) {
                return;
            }

            if (! empty($rows['mail_mailer'])) {
                config(['mail.default' => $rows['mail_mailer']]);
            }
            if ($rows->has('mail_host')) {
                config(['mail.mailers.smtp.host' => $rows['mail_host']]);
            }
            if ($rows->has('mail_port')) {
                config(['mail.mailers.smtp.port' => $rows['mail_port'] ? (int) $rows['mail_port'] : null]);
            }
            if ($rows->has('mail_scheme')) {
                config(['mail.mailers.smtp.scheme' => $rows['mail_scheme'] ?: null]);
            }
            if ($rows->has('mail_username')) {
                config(['mail.mailers.smtp.username' => $rows['mail_username']]);
            }
            if (! empty($rows['mail_password'])) {
                config(['mail.mailers.smtp.password' => Crypt::decryptString($rows['mail_password'])]);
            }
            if (! empty($rows['mail_from_address'])) {
                config(['mail.from.address' => $rows['mail_from_address']]);
            }
            if (! empty($rows['mail_from_name'])) {
                config(['mail.from.name' => $rows['mail_from_name']]);
            }

            if (app()->bound('mail.manager')) {
                app('mail.manager')->forgetMailers();
            }
        } catch (\Throwable) {
            // Abaikan saat database belum siap (mis. sebelum migrasi)
        }
    }

    public static function jenisSuratDefault(): array
    {
        return [
            'Penelitian' => [
                'kode' => 'Penelitian',
                'label' => 'Surat Pengantar Penelitian',
                'pakai_judul' => true,
                'pakai_tanggal' => false,
            ],
            'Magang / KKL' => [
                'kode' => 'Magang / KKL',
                'label' => 'Surat Pengantar Permohonan Magang / KKL',
                'pakai_judul' => false,
                'pakai_tanggal' => true,
            ],
        ];
    }

    public static function jenisSurat(): array
    {
        $default = static::jenisSuratDefault();

        try {
            if (! Schema::hasTable('settings')) {
                return $default;
            }
            $raw = static::getValue('jenis_surat');
            if ($raw === null) {
                return $default;
            }
            $data = json_decode($raw, true);
            if (! is_array($data) || empty($data)) {
                return $default;
            }

            $bersih = [];
            foreach ($data as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $kode = trim((string) ($item['kode'] ?? ''));
                $label = trim((string) ($item['label'] ?? $kode));
                if ($kode === '') {
                    continue;
                }
                $bersih[$kode] = [
                    'kode' => $kode,
                    'label' => $label !== '' ? $label : $kode,
                    'pakai_judul' => (bool) ($item['pakai_judul'] ?? false),
                    'pakai_tanggal' => (bool) ($item['pakai_tanggal'] ?? false),
                ];
            }

            return ! empty($bersih) ? $bersih : $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function simpanJenisSurat(array $items): void
    {
        $bersih = [];
        foreach ($items as $item) {
            $kode = trim((string) ($item['kode'] ?? ''));
            $label = trim((string) ($item['label'] ?? $kode));
            if ($kode === '') {
                continue;
            }
            $bersih[$kode] = [
                'kode' => $kode,
                'label' => $label !== '' ? $label : $kode,
                'pakai_judul' => (bool) ($item['pakai_judul'] ?? false),
                'pakai_tanggal' => (bool) ($item['pakai_tanggal'] ?? false),
            ];
        }

        static::setValue('jenis_surat', json_encode(array_values($bersih), JSON_UNESCAPED_UNICODE));
    }

    public static function jenisSeminarDefault(): array
    {
        return [
            'KKL' => [
                'nama' => 'KKL',
                'dua_pembimbing' => false,
                'berkas_fisik' => Pendaftaran::BERKAS,
                'berkas_unggah' => Pendaftaran::BERKAS_UNGGAH,
            ],
            'Magang' => [
                'nama' => 'Magang',
                'dua_pembimbing' => false,
                'berkas_fisik' => Pendaftaran::BERKAS,
                'berkas_unggah' => Pendaftaran::BERKAS_UNGGAH,
            ],
            'Proposal Skripsi' => [
                'nama' => 'Proposal Skripsi',
                'dua_pembimbing' => true,
                'berkas_fisik' => [
                    'Menunjukkan lembar Konsultasi persetujuan ujian Proposal Skripsi dari Dosen Pembimbing 1 & 2',
                    'Membawa 2 eksemplar draft Proposal Skripsi',
                    'Membawa Berita Acara dan print-out lembar penilaian ujian Proposal Skripsi',
                ],
                'berkas_unggah' => [
                    'File lembar Konsultasi persetujuan ujian Proposal Skripsi dari Dosen Pembimbing 1 & 2',
                    'File draft Proposal Skripsi',
                ],
            ],
            'Skripsi' => [
                'nama' => 'Skripsi',
                'dua_pembimbing' => true,
                'berkas_fisik' => [
                    'Menunjukkan lembar Konsultasi persetujuan ujian Skripsi dari Dosen Pembimbing 1 & 2',
                    'Membawa 2 eksemplar draft Skripsi',
                    'Membawa Berita Acara dan print-out lembar penilaian ujian Skripsi',
                ],
                'berkas_unggah' => [
                    'File lembar Konsultasi persetujuan ujian Skripsi dari Dosen Pembimbing 1 & 2',
                    'File draft Skripsi',
                ],
            ],
        ];
    }

    public static function jenisSeminar(): array
    {
        $default = static::jenisSeminarDefault();

        try {
            if (! Schema::hasTable('settings')) {
                return $default;
            }
            $raw = static::getValue('jenis_seminar');
            if ($raw === null) {
                return $default;
            }
            $data = json_decode($raw, true);
            if (! is_array($data) || empty($data)) {
                return $default;
            }

            $bersih = [];
            foreach ($data as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $nama = trim((string) ($item['nama'] ?? ''));
                if ($nama === '') {
                    continue;
                }
                $unggah = array_values(array_filter(array_map('trim', (array) ($item['berkas_unggah'] ?? [])), fn ($v) => $v !== ''));
                $fisik = array_values(array_filter(array_map('trim', (array) ($item['berkas_fisik'] ?? [])), fn ($v) => $v !== ''));
                $bersih[$nama] = [
                    'nama' => $nama,
                    'dua_pembimbing' => (bool) ($item['dua_pembimbing'] ?? false),
                    'berkas_unggah' => ! empty($unggah) ? $unggah : [
                        'File lembar Konsultasi persetujuan ujian '.$nama.' dari Dosen Pembimbing',
                        'File draft laporan '.$nama,
                    ],
                    'berkas_fisik' => ! empty($fisik) ? $fisik : [
                        'Menunjukkan lembar Konsultasi persetujuan ujian '.$nama.' dari Dosen Pembimbing',
                        'Membawa 2 eksemplar draft laporan '.$nama,
                        'Membawa Berita Acara dan print-out lembar penilaian ujian '.$nama,
                    ],
                ];
            }

            return ! empty($bersih) ? $bersih : $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function simpanJenisSeminar(array $items): void
    {
        $bersih = [];
        foreach ($items as $item) {
            $nama = trim((string) ($item['nama'] ?? ''));
            if ($nama === '') {
                continue;
            }
            $unggah = array_values(array_filter(array_map('trim', (array) ($item['berkas_unggah'] ?? [])), fn ($v) => $v !== ''));
            $fisik = array_values(array_filter(array_map('trim', (array) ($item['berkas_fisik'] ?? [])), fn ($v) => $v !== ''));
            $bersih[$nama] = [
                'nama' => $nama,
                'dua_pembimbing' => (bool) ($item['dua_pembimbing'] ?? false),
                'berkas_unggah' => ! empty($unggah) ? $unggah : [
                    'File lembar Konsultasi persetujuan ujian '.$nama.' dari Dosen Pembimbing',
                    'File draft laporan '.$nama,
                ],
                'berkas_fisik' => ! empty($fisik) ? $fisik : [
                    'Menunjukkan lembar Konsultasi persetujuan ujian '.$nama.' dari Dosen Pembimbing',
                    'Membawa 2 eksemplar draft laporan '.$nama,
                    'Membawa Berita Acara dan print-out lembar penilaian ujian '.$nama,
                ],
            ];
        }

        static::setValue('jenis_seminar', json_encode(array_values($bersih), JSON_UNESCAPED_UNICODE));
    }
}
