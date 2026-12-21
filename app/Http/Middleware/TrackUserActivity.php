<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TrackUserActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            try {
                $ip = $request->ip();
                $shouldUpdate = ! $user->last_seen_at
                    || $user->last_seen_at->lt(now()->subMinute())
                    || $user->last_ip !== $ip;

                if ($shouldUpdate) {
                    $update = [
                        'last_seen_at' => now(),
                        'last_ip' => $ip,
                        'last_user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
                    ];

                    if ($user->last_ip !== $ip && $user->last_location_label && str_starts_with($user->last_location_label, 'IP:')) {
                        $update['last_location_label'] = null;
                    }

                    User::whereKey($user->id)->update($update);
                }
            } catch (\Throwable) {
                // Abaikan jika kolom belum tersedia sebelum migrasi
            }
        }

        return $next($request);
    }
}
