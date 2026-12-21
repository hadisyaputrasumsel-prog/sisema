<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_pengantars', function (Blueprint $table) {
            $table->string('lampiran', 150)->nullable()->after('nomor_surat');
        });
    }

    public function down(): void
    {
        Schema::table('surat_pengantars', function (Blueprint $table) {
            $table->dropColumn('lampiran');
        });
    }
};
