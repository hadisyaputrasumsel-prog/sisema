<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_pengantars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prodi_id')->constrained();
            $table->string('jenis', 60);
            $table->string('nama');
            $table->string('nim', 30);
            $table->unsignedTinyInteger('semester');
            $table->string('no_hp', 20)->nullable();
            $table->string('kepada');
            $table->string('instansi');
            $table->text('alamat_instansi');
            $table->text('judul');
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('status', 30)->default('menunggu');
            $table->text('catatan_admin')->nullable();
            $table->string('nomor_surat', 100)->nullable();
            $table->date('tanggal_surat')->nullable();
            $table->string('nama_dekan')->nullable();
            $table->string('nidn_dekan', 30)->nullable();
            $table->string('file_surat')->nullable();
            $table->string('nama_file_surat')->nullable();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_pengantars');
    }
};
