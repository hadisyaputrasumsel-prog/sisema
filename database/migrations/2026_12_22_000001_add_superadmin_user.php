<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $password = env('SIPSEM_SUPERADMIN_PASSWORD')
            ?: env('SIPSEM_ADMIN_PASSWORD')
            ?: 'Superadmin@2026!';

        $user = User::firstOrCreate(['email' => 'superadmin@uss.ac.id'], [
            'name' => 'Superadmin',
            'role' => 'superadmin',
            'password' => $password,
        ]);

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }
    }

    public function down(): void
    {
        // Biarkan akun tetap ada saat rollback agar data tidak hilang tanpa sengaja.
    }
};
