<?php

namespace App\Console\Commands;

use App\Models\Pendaftaran;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\PengingatJadwalUjian;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class IngatkanJadwalUjian extends Command
{
    protected $signature = 'seminar:ingatkan-jadwal';

    protected $description = 'Kirim pengingat email & notifikasi H-1 sebelum ujian seminar';

    public function handle(): int
    {
        Setting::applyMailConfig();
        $besok = now()->addDay()->toDateString();

        $daftar = Pendaftaran::with(['user', 'prodi', 'pembimbing', 'ketuaPenguji', 'penguji', 'penguji2'])
            ->where('status', 'terjadwal')
            ->whereNotNull('dokumen_jadwal')
            ->whereNull('pengingat_h1_pada')
            ->whereDate('tanggal_ujian', $besok)
            ->get();

        $terkirim = 0;
        foreach ($daftar as $p) {
            try {
                if ($p->user) {
                    $p->user->notify(new PengingatJadwalUjian($p, false));
                }

                $dosenIds = array_values(array_unique(array_filter([
                    $p->dosen_pembimbing_id,
                    $p->dosen_pembimbing_2_id,
                    $p->ketua_penguji_id,
                    $p->dosen_penguji_id,
                    $p->dosen_penguji_2_id,
                ])));

                if (! empty($dosenIds)) {
                    $dosenUsers = User::whereIn('dosen_id', $dosenIds)->get();
                    if ($dosenUsers->isNotEmpty()) {
                        Notification::send($dosenUsers, new PengingatJadwalUjian($p, true));
                    }
                }

                $p->forceFill(['pengingat_h1_pada' => now()])->save();
                $terkirim++;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $this->info("Pengingat H-1 dikirim untuk {$terkirim} jadwal ujian tanggal {$besok}.");

        return self::SUCCESS;
    }
}
