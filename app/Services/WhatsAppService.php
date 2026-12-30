<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    /** Ubah nomor lokal (08..., +62..., 8...) menjadi format 628... */
    public static function normalisasiNomor(?string $nomor): ?string
    {
        if (! $nomor) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $nomor);
        if (! $digits || strlen($digits) < 9) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return $digits;
    }

    /** Kirim pesan WhatsApp sesuai mode yang dikonfigurasi di Pengaturan Superadmin. */
    public static function kirim(?string $nomor, string $pesan, bool $throwOnError = false): bool
    {
        $tujuan = static::normalisasiNomor($nomor);
        if (! $tujuan || trim($pesan) === '') {
            return false;
        }

        $cfg = Setting::waSettings();
        $mode = $cfg['wa_mode'] ?? 'off';

        if ($mode === 'off') {
            return false;
        }

        if ($mode === 'log') {
            Log::info('[WhatsApp Log] Tujuan: '.$tujuan."\n".$pesan);

            return true;
        }

        $baseUrl = trim((string) ($cfg['wa_url'] ?? ''));
        if ($baseUrl === '') {
            return false;
        }

        $token = $cfg['wa_token'] ?? null;
        $session = trim((string) ($cfg['wa_session'] ?? 'default')) ?: 'default';

        try {
            if ($mode === 'waha') {
                $endpoint = str_contains($baseUrl, '/api/sendText')
                    ? $baseUrl
                    : rtrim($baseUrl, '/').'/api/sendText';

                $req = Http::timeout(6)->acceptJson();
                if ($token) {
                    $req = $req->withHeaders(['X-Api-Key' => $token]);
                }

                $res = $req->post($endpoint, [
                    'chatId' => $tujuan.'@c.us',
                    'text' => $pesan,
                    'session' => $session,
                ]);
            } else {
                // Mode Baileys / Custom HTTP REST API
                $req = Http::timeout(6)->acceptJson();
                if ($token) {
                    $req = $req->withToken($token);
                }

                $res = $req->post($baseUrl, [
                    'number' => $tujuan,
                    'to' => $tujuan,
                    'phone' => $tujuan,
                    'message' => $pesan,
                    'text' => $pesan,
                    'session' => $session,
                ]);
            }

            if ($res->failed()) {
                $msg = 'WA Gateway HTTP '.$res->status().': '.$res->body();
                Log::warning($msg);
                if ($throwOnError) {
                    throw new \RuntimeException($msg);
                }

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim WhatsApp ke '.$tujuan.': '.$e->getMessage());
            if ($throwOnError) {
                throw $e;
            }

            return false;
        }
    }
}
