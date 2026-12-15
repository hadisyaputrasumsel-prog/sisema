<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendaftarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Data formulir
            $table->string('nama');
            $table->string('nim', 30);
            $table->foreignId('prodi_id')->constrained();
            $table->unsignedTinyInteger('semester');
            $table->string('jenis', 10); // KKL | Magang
            $table->string('no_hp', 20);
            $table->foreignId('dosen_pembimbing_id')->constrained('dosens');
            $table->text('judul');
            // Verifikasi admin
            $table->string('status', 20)->default('menunggu'); // menunggu | dikembalikan | terverifikasi | terjadwal
            $table->json('ceklist')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('verifikator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            // Jadwal oleh Kaprodi
            $table->foreignId('dosen_penguji_id')->nullable()->constrained('dosens')->nullOnDelete();
            $table->date('tanggal_ujian')->nullable();
            $table->time('jam_ujian')->nullable();
            $table->string('ruang')->nullable();
            $table->foreignId('dijadwalkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'prodi_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftarans');
    }
};
