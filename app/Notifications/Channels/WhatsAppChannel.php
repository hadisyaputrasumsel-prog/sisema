<?php

namespace App\Notifications\Channels;

use App\Services\WhatsAppService;
use Illuminate\Notifications\Notification;

class WhatsAppChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toWhatsApp')) {
            return;
        }

        $data = $notification->toWhatsApp($notifiable);
        if (empty($data['pesan'])) {
            return;
        }

        $nomor = $data['no_hp'] ?? ($notifiable->no_hp ?? null);
        if (! $nomor && method_exists($notifiable, 'pendaftaran')) {
            $nomor = $notifiable->pendaftaran?->no_hp;
        }

        WhatsAppService::kirim($nomor, $data['pesan']);
    }
}
