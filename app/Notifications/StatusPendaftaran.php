<?php

namespace App\Notifications;

use App\Models\Pendaftaran;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StatusPendaftaran extends Notification
{
    public function __construct(public Pendaftaran $p) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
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
