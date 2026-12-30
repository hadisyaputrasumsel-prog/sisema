<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name');
            $table->string('role', 30)->nullable();
            $table->string('aksi', 60)->index();
            $table->string('target_type', 120)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->unsignedBigInteger('prodi_id')->nullable()->index();
            $table->text('keterangan');
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->timestamp('pengingat_h1_pada')->nullable()->after('dokumen_jadwal');
        });
    }

    public function down(): void
    {
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->dropColumn('pengingat_h1_pada');
        });

        Schema::dropIfExists('audit_logs');
    }
};
