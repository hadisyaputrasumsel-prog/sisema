<?php

namespace App\Notifications;

use App\Models\Pendaftaran;
use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PengingatJadwalUjian extends Notification
{
    public function __construct(public Pendaftaran $p, public bool $untukDosen = false) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database', WhatsAppChannel::class];
    }

    public function toWhatsApp(object $notifiable): array
    {
        $p = $this->p;
        $pembuka = $this->untukDosen
            ? "Halo {$notifiable->name}, mengingatkan jadwal ujian *{$p->jenis}* besok untuk mahasiswa *{$p->nama}* ({$p->nim}):"
            : "Halo {$p->nama}, mengingatkan jadwal ujian *{$p->jenis}* Anda besok:";

        $pesan = "*[SISEMA - Pengingat H-1]*\n{$pembuka}\n• Tanggal: ".$p->tanggal_ujian?->translatedFormat('l, j F Y')."\n• Waktu: ".$p->waktuUjian()." WIB\n• Ruang: {$p->ruang}\n• Ketua Penguji: ".$p->namaKetuaPenguji();

        return [
            'no_hp' => $this->untukDosen ? $notifiable->no_hp : ($p->no_hp ?: $notifiable->no_hp),
            'pesan' => $pesan,
        ];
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
