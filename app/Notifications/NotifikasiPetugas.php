<?php

namespace App\Notifications;

use App\Models\Pendaftaran;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NotifikasiPetugas extends Notification
{
    public function __construct(public Pendaftaran $p, public string $event) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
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
                ->line('Dosen penguji: '.$p->penguji?->nama)
                ->action('Lihat detail', route('admin.show', $p)),

            default => (new MailMessage)
                ->subject('Pembaruan pendaftaran seminar: '.$p->nama)
                ->line('Ada pembaruan status pendaftaran seminar.')
                ->action('Buka aplikasi', url('/')),
        };
    }
}
