<?php

namespace App\Notifications;

use App\Models\Pendaftaran;
use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StatusPendaftaran extends Notification
{
    public function __construct(public Pendaftaran $p) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database', WhatsAppChannel::class];
    }

    public function toWhatsApp(object $notifiable): array
    {
        $p = $this->p;
        $pesan = match ($p->status) {
            'dikembalikan' => "*[SISEMA]* Halo {$p->nama},\nBerkas pendaftaran *{$p->jenis}* Anda dikembalikan oleh admin.\nCatatan: ".($p->catatan ?: '-')."\nSilakan lengkapi dan kirim ulang di aplikasi.",
            'terverifikasi' => "*[SISEMA]* Halo {$p->nama},\nBerkas pendaftaran *{$p->jenis}* Anda sudah diverifikasi admin dan diteruskan ke Kaprodi untuk penjadwalan ujian.",
            'terjadwal' => "*[SISEMA]* Halo {$p->nama},\nJadwal ujian *{$p->jenis}* Anda telah ditetapkan:\n• Tanggal: ".$p->tanggal_ujian?->translatedFormat('l, j F Y')."\n• Waktu: ".$p->waktuUjian()." WIB\n• Ruang: {$p->ruang}\n• Ketua Penguji: ".$p->namaKetuaPenguji()."\n• ".($p->penguji2 ? 'Dosen Penguji 1: ' : 'Dosen Penguji: ').($p->penguji?->nama ?? '-').($p->penguji2 ? "\n• Dosen Penguji 2: ".$p->penguji2->nama : ''),
            default => "*[SISEMA]* Halo {$p->nama},\nStatus pendaftaran {$p->jenis} Anda: ".$p->statusLabel(),
        };

        return [
            'no_hp' => $p->no_hp ?: $notifiable->no_hp,
            'pesan' => $pesan,
        ];
    }

    public function toArray(object $notifiable): array
    {
        $p = $this->p;
        $pesan = match ($p->status) {
            'dikembalikan' => 'Berkas dikembalikan: '.($p->catatan ?: 'Perlu perbaikan.'),
            'terverifikasi' => 'Berkas sudah diverifikasi admin, menunggu jadwal Kaprodi.',
            'terjadwal' => 'Jadwal ujian: '.($p->tanggal_ujian?->translatedFormat('j M Y') ?? '-').' · '.$p->waktuUjian().' · '.$p->ruang,
            default => 'Status pendaftaran: '.$p->statusLabel(),
        };

        return [
            'judul' => 'Seminar '.$p->jenis.': '.$p->statusLabel(),
            'pesan' => $pesan,
            'url' => route('mahasiswa.index'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $p = $this->p;
        $mail = (new MailMessage)
            ->subject('Status pendaftaran seminar '.$p->jenis.': '.$p->statusLabel())
            ->greeting('Halo '.$p->nama.',');

        match ($p->status) {
            'dikembalikan' => $mail->line('Berkas pendaftaran seminar Anda belum lengkap.')
                ->line('Catatan admin: '.$p->catatan)
                ->line('Silakan lengkapi berkas lalu kirim ulang formulir.'),
            'terverifikasi' => $mail->line('Berkas pendaftaran seminar Anda sudah diverifikasi admin.')
                ->line('Jadwal ujian akan ditetapkan oleh Ketua Program Studi.'),
            'terjadwal' => $mail->line('Jadwal ujian seminar Anda sudah ditetapkan:')
                ->line('Hari/tanggal: '.$p->tanggal_ujian->translatedFormat('l, j F Y'))
                ->line('Waktu: '.$p->waktuUjian().' WIB')
                ->line('Ruang: '.$p->ruang)
                ->line('Ketua penguji: '.$p->namaKetuaPenguji())
                ->line(($p->penguji2 ? 'Dosen penguji 1: ' : 'Dosen penguji: ').($p->penguji?->nama ?? '-'))
                ->when($p->penguji2, fn ($m) => $m->line('Dosen penguji 2: '.$p->penguji2->nama)),
            default => $mail->line('Status pendaftaran Anda: '.$p->statusLabel()),
        };

        return $mail->action('Lihat di aplikasi', route('mahasiswa.index'));
    }
}
