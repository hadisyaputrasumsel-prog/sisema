<?php

namespace App\Notifications;

use App\Models\SuratPengantar;
use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NotifikasiSuratPengantar extends Notification
{
    public function __construct(public SuratPengantar $surat, public string $event) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database', WhatsAppChannel::class];
    }

    public function toWhatsApp(object $notifiable): array
    {
        $s = $this->surat;
        $pesan = match ($this->event) {
            'pengajuan_baru' => "*[SISEMA]* Pengajuan *Surat {$s->jenis}* baru dari {$s->nama} ({$s->nim}) tujuan {$s->instansi}.",
            'dikembalikan' => "*[SISEMA]* Halo {$s->nama},\nPengajuan *Surat {$s->jenis}* Anda dikembalikan oleh admin.\nCatatan: ".($s->catatan_admin ?: '-'),
            'selesai' => "*[SISEMA]* Halo {$s->nama},\n*Surat {$s->jenis}* ke {$s->instansi} sudah selesai ditandatangani Dekan dan siap diunduh di aplikasi SISEMA.",
            default => null,
        };

        return [
            'no_hp' => $this->event === 'pengajuan_baru' ? $notifiable->no_hp : ($s->no_hp ?: $notifiable->no_hp),
            'pesan' => $pesan,
        ];
    }

    public function toArray(object $notifiable): array
    {
        $s = $this->surat;

        return match ($this->event) {
            'pengajuan_baru' => [
                'judul' => 'Pengajuan Surat '.$s->jenis.': '.$s->nama,
                'pesan' => $s->instansi.' · '.$s->prodi?->nama,
                'url' => route('admin.surat.show', $s),
            ],
            'dikembalikan' => [
                'judul' => 'Pengajuan Surat '.$s->jenis.' Dikembalikan',
                'pesan' => $s->catatan_admin ?: 'Perlu perbaikan data pengajuan.',
                'url' => route('mahasiswa.surat.index'),
            ],
            'selesai' => [
                'judul' => 'Surat '.$s->jenis.' Sudah Terbit',
                'pesan' => 'Surat ke '.$s->instansi.' sudah ditandatangani Dekan dan siap diunduh.',
                'url' => route('mahasiswa.surat.index'),
            ],
            default => [
                'judul' => 'Pembaruan Surat Pengantar',
                'pesan' => $s->instansi,
                'url' => url('/'),
            ],
        };
    }

    public function toMail(object $notifiable): MailMessage
    {
        $s = $this->surat;

        return match ($this->event) {
            'pengajuan_baru' => (new MailMessage)
                ->subject('Pengajuan Surat '.$s->jenis.' baru: '.$s->nama)
                ->greeting('Halo '.$notifiable->name.',')
                ->line('Ada pengajuan surat pengantar baru dari mahasiswa:')
                ->line('Mahasiswa: '.$s->nama.' ('.$s->nim.')')
                ->line('Program studi: '.$s->prodi?->nama)
                ->line('Jenis surat: '.$s->jenis)
                ->line('Tujuan instansi: '.$s->instansi)
                ->action('Proses pengajuan', route('admin.surat.show', $s)),

            'dikembalikan' => (new MailMessage)
                ->subject('Pengajuan Surat '.$s->jenis.' dikembalikan')
                ->greeting('Halo '.$s->nama.',')
                ->line('Pengajuan surat pengantar Anda dikembalikan oleh admin.')
                ->line('Catatan: '.($s->catatan_admin ?: '-'))
                ->action('Perbaiki pengajuan', route('mahasiswa.surat.index')),

            'selesai' => (new MailMessage)
                ->subject('Surat Pengantar '.$s->jenis.' siap diunduh')
                ->greeting('Halo '.$s->nama.',')
                ->line('Surat pengantar '.$s->jenis.' Anda ke '.$s->instansi.' telah selesai ditandatangani Dekan dan dicap.')
                ->line('Nomor surat: '.($s->nomor_surat ?: '-'))
                ->action('Unduh surat', route('mahasiswa.surat.index')),

            default => (new MailMessage)
                ->subject('Pembaruan Surat Pengantar')
                ->line('Ada pembaruan status pengajuan surat pengantar Anda.')
                ->action('Buka aplikasi', url('/')),
        };
    }
}
