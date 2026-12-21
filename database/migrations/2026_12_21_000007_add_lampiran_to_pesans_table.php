<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesans', function (Blueprint $table) {
            $table->text('isi')->nullable()->change();
            $table->string('lampiran_path')->nullable()->after('isi');
            $table->string('lampiran_nama')->nullable()->after('lampiran_path');
            $table->string('lampiran_tipe', 20)->nullable()->after('lampiran_nama');
        });
    }

    public function down(): void
    {
        Schema::table('pesans', function (Blueprint $table) {
            $table->dropColumn(['lampiran_path', 'lampiran_nama', 'lampiran_tipe']);
        });
    }
};
