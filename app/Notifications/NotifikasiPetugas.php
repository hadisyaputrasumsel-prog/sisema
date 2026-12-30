<?php

namespace App\Notifications;

use App\Models\Pendaftaran;
use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NotifikasiPetugas extends Notification
{
    public function __construct(public Pendaftaran $p, public string $event, public ?string $detail = null) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database', WhatsAppChannel::class];
    }

    public function toWhatsApp(object $notifiable): array
    {
        $p = $this->p;
        $pesan = match ($this->event) {
            'daftar_baru' => "*[SISEMA]* Pendaftaran *{$p->jenis}* baru dari {$p->nama} ({$p->nim}) · {$p->prodi?->nama}. Silakan periksa berkas di menu Admin.",
            'siap_jadwal' => "*[SISEMA]* Berkas *{$p->jenis}* milik {$p->nama} ({$p->nim}) sudah diverifikasi admin dan siap dijadwalkan.",
            'terjadwal' => "*[SISEMA]* Jadwal *{$p->jenis}* {$p->nama} ({$p->nim}) ditetapkan pada ".$p->tanggal_ujian?->translatedFormat('j M Y')." pukul ".$p->waktuUjian()." WIB di {$p->ruang}.",
            'jadwal_dosen' => "*[SISEMA]* Halo {$notifiable->name}, Anda terjadwal menguji/membimbing *{$p->jenis}*:\n• Mahasiswa: {$p->nama} ({$p->nim})\n• Tanggal: ".$p->tanggal_ujian?->translatedFormat('l, j F Y')."\n• Waktu: ".$p->waktuUjian()." WIB\n• Ruang: {$p->ruang}",
            'pasca_petugas' => "*[SISEMA]* Dokumen pasca-seminar baru untuk *{$p->jenis}*: ".($this->detail ?? 'Silakan cek aplikasi.'),
            'pasca_mahasiswa' => "*[SISEMA]* {$p->nama} mengunggah kelengkapan pasca-seminar ({$p->jenis}).",
            default => null,
        };

        return [
            'no_hp' => $notifiable->no_hp,
            'pesan' => $pesan,
        ];
    }

    public function toArray(object $notifiable): array
    {
        $p = $this->p;

        return match ($this->event) {
            'daftar_baru' => [
                'judul' => 'Pendaftaran baru: '.$p->nama,
                'pesan' => $p->jenis.' · '.$p->prodi?->nama.' (Menunggu verifikasi)',
                'url' => route('admin.show', $p),
            ],
            'siap_jadwal' => [
                'judul' => 'Siap dijadwalkan: '.$p->nama,
                'pesan' => $p->jenis.' · Pembimbing: '.($p->pembimbing?->nama ?? '-'),
                'url' => route('kaprodi.jadwal', $p),
            ],
            'terjadwal' => [
                'judul' => 'Jadwal ditetapkan: '.$p->nama,
                'pesan' => ($p->tanggal_ujian?->translatedFormat('j M Y') ?? '-').' · '.$p->waktuUjian().' · '.$p->ruang,
                'url' => route('admin.show', $p),
            ],
            'jadwal_dosen' => [
                'judul' => 'Jadwal ujian seminar: '.$p->nama,
                'pesan' => ($p->tanggal_ujian?->translatedFormat('j M Y') ?? '-').' · '.$p->waktuUjian().' · '.$p->ruang,
                'url' => route('dosen.index'),
            ],
            'pasca_petugas' => [
                'judul' => 'Dokumen pasca-seminar baru',
                'pesan' => $this->detail ?? 'Ada dokumen pasca-seminar baru untuk '.$p->jenis.' Anda.',
                'url' => route('pasca_seminar.index', $p),
            ],
            'pasca_mahasiswa' => [
                'judul' => 'Kelengkapan pasca-seminar: '.$p->nama,
                'pesan' => $this->detail ?? $p->nama.' mengunggah dokumen kelengkapan seminar.',
                'url' => route('pasca_seminar.index', $p),
            ],
            default => [
                'judul' => 'Pembaruan seminar: '.$p->nama,
                'pesan' => 'Ada pembaruan pendaftaran seminar.',
                'url' => url('/'),
            ],
        };
    }

    public function toMail(object $notifiable): MailMessage
    {
        $p = $this->p;

        return match ($this->event) {
            'daftar_baru' => (new MailMessage)
                ->subject('Pendaftaran seminar baru ('.$p->jenis.'): '.$p->nama)
                ->greeting('Halo '.$notifiable->name.',')
                ->line('Ada pendaftaran seminar baru yang menunggu verifikasi berkas:')
                ->line('Mahasiswa: '.$p->nama.' ('.$p->nim.')')
                ->line('Program studi: '.$p->prodi?->nama)
                ->line('Jenis & periode: '.$p->jenis.' · '.$p->periode)
                ->line('Judul: '.$p->judul)
                ->action('Periksa berkas', route('admin.show', $p)),

            'siap_jadwal' => (new MailMessage)
                ->subject('Siap dijadwalkan ('.$p->jenis.'): '.$p->nama)
                ->greeting('Halo '.$notifiable->name.',')
                ->line('Berkas pendaftaran seminar mahasiswa berikut sudah diverifikasi admin dan siap dijadwalkan:')
                ->line('Mahasiswa: '.$p->nama.' ('.$p->nim.')')
                ->line('Program studi: '.$p->prodi?->nama)
                ->line('Jenis & periode: '.$p->jenis.' · '.$p->periode)
                ->line('Pembimbing: '.$p->pembimbing?->nama)
                ->line('Judul: '.$p->judul)
                ->action('Atur jadwal ujian', route('kaprodi.jadwal', $p)),

            'terjadwal' => (new MailMessage)
                ->subject('Jadwal seminar ditetapkan ('.$p->jenis.'): '.$p->nama)
                ->greeting('Halo '.$notifiable->name.',')
                ->line('Jadwal ujian seminar mahasiswa berikut telah ditetapkan oleh Kaprodi:')
                ->line('Mahasiswa: '.$p->nama.' ('.$p->nim.')')
                ->line('Program studi: '.$p->prodi?->nama)
                ->line('Hari/tanggal: '.$p->tanggal_ujian?->translatedFormat('l, j F Y'))
                ->line('Waktu: '.$p->waktuUjian().' WIB')
                ->line('Ruang: '.$p->ruang)
                ->line('Ketua penguji: '.$p->namaKetuaPenguji())
                ->line(($p->penguji2 ? 'Dosen penguji 1: ' : 'Dosen penguji: ').($p->penguji?->nama ?? '-'))
                ->when($p->penguji2, fn ($m) => $m->line('Dosen penguji 2: '.$p->penguji2->nama))
                ->action('Lihat detail', route('admin.show', $p)),

            'jadwal_dosen' => (new MailMessage)
                ->subject('Jadwal ujian seminar ('.$p->jenis.'): '.$p->nama)
                ->greeting('Halo '.$notifiable->name.',')
                ->line('Anda terjadwal sebagai pembimbing/penguji pada ujian seminar mahasiswa berikut:')
                ->line('Mahasiswa: '.$p->nama.' ('.$p->nim.')')
                ->line('Program studi: '.$p->prodi?->nama)
                ->line('Jenis & periode: '.$p->jenis.' · '.$p->periode)
                ->line('Hari/tanggal: '.$p->tanggal_ujian?->translatedFormat('l, j F Y'))
                ->line('Waktu: '.$p->waktuUjian().' WIB')
                ->line('Ruang: '.$p->ruang)
                ->line('Ketua penguji: '.$p->namaKetuaPenguji())
                ->line(($p->penguji2 ? 'Dosen penguji 1: ' : 'Dosen penguji: ').($p->penguji?->nama ?? '-'))
                ->when($p->penguji2, fn ($m) => $m->line('Dosen penguji 2: '.$p->penguji2->nama))
                ->action('Lihat jadwal', route('dosen.index')),

            'pasca_petugas' => (new MailMessage)
                ->subject('Dokumen pasca-seminar baru ('.$p->jenis.')')
                ->greeting('Halo '.$notifiable->name.',')
                ->line($this->detail ?? 'Ada dokumen pasca-seminar baru dari Kaprodi/Pembimbing.')
                ->action('Buka Dokumen Pasca-Seminar', route('pasca_seminar.index', $p)),

            'pasca_mahasiswa' => (new MailMessage)
                ->subject('Kelengkapan pasca-seminar: '.$p->nama)
                ->greeting('Halo '.$notifiable->name.',')
                ->line($this->detail ?? $p->nama.' mengunggah dokumen kelengkapan pasca-seminar.')
                ->action('Lihat Kelengkapan', route('pasca_seminar.index', $p)),

            default => (new MailMessage)
                ->subject('Pembaruan pendaftaran seminar: '.$p->nama)
                ->line('Ada pembaruan status pendaftaran seminar.')
                ->action('Buka aplikasi', url('/')),
        };
    }
}
