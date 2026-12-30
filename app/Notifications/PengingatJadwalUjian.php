<?php

namespace App\Notifications;

use App\Models\Pendaftaran;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PengingatJadwalUjian extends Notification
{
    public function __construct(public Pendaftaran $p, public bool $untukDosen = false) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toArray(object $notifiable): array
    {
        $p = $this->p;

        return [
            'judul' => 'Pengingat Ujian Besok: '.$p->jenis,
            'pesan' => ($this->untukDosen ? $p->nama.' ('.$p->nim.') · ' : '')
                .$p->tanggal_ujian?->translatedFormat('j M Y').' · '.$p->waktuUjian().' · '.$p->ruang,
            'url' => $this->untukDosen ? route('dosen.index') : route('mahasiswa.index'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $p = $this->p;

        $mail = (new MailMessage)
            ->subject('Pengingat Ujian Besok ('.$p->jenis.'): '.$p->nama)
            ->greeting('Halo '.$notifiable->name.',')
            ->line($this->untukDosen
                ? 'Mengingatkan bahwa Anda terjadwal sebagai Dewan Penguji pada ujian seminar mahasiswa berikut besok:'
                : 'Mengingatkan bahwa jadwal ujian seminar Anda akan dilaksanakan besok:')
            ->line('Mahasiswa: '.$p->nama.' ('.$p->nim.')')
            ->line('Program studi: '.$p->prodi?->nama)
            ->line('Judul: '.$p->judul)
            ->line('Hari/tanggal: '.$p->tanggal_ujian?->translatedFormat('l, j F Y'))
            ->line('Waktu: '.$p->waktuUjian().' WIB')
            ->line('Ruang: '.$p->ruang)
            ->line('Ketua penguji: '.$p->namaKetuaPenguji())
            ->line(($p->penguji2 ? 'Dosen penguji 1: ' : 'Dosen penguji: ').($p->penguji?->nama ?? '-'));

        if ($p->penguji2) {
            $mail->line('Dosen penguji 2: '.$p->penguji2->nama);
        }

        return $mail->action(
            $this->untukDosen ? 'Lihat Jadwal Menguji' : 'Lihat di Aplikasi',
            $this->untukDosen ? route('dosen.index') : route('mahasiswa.index')
        );
    }
}
