<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->date('tanggal_berita_acara')->nullable()->after('dijadwalkan_oleh');
            $table->string('hasil_status', 60)->nullable()->after('tanggal_berita_acara');
            $table->string('hasil_nilai', 5)->nullable()->after('hasil_status');
            $table->decimal('nilai_angka', 5, 2)->nullable()->after('hasil_nilai');
            $table->string('berita_acara_file')->nullable()->after('nilai_angka');
            $table->foreignId('berita_acara_oleh')->nullable()->after('berita_acara_file')->constrained('users')->nullOnDelete();
            $table->timestamp('berita_acara_pada')->nullable()->after('berita_acara_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('berita_acara_oleh');
            $table->dropColumn([
                'tanggal_berita_acara',
                'hasil_status',
                'hasil_nilai',
                'nilai_angka',
                'berita_acara_file',
                'berita_acara_pada',
            ]);
        });
    }
};
