<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->foreignId('ketua_penguji_id')->nullable()->after('diverifikasi_pada')->constrained('dosens')->nullOnDelete();
            $table->time('jam_selesai')->nullable()->after('jam_ujian');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('nidn', 20)->nullable()->after('prodi_id');
        });
    }

    public function down(): void
    {
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ketua_penguji_id');
            $table->dropColumn('jam_selesai');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('nidn');
        });
    }
};
