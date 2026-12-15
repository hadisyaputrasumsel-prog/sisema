<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('mahasiswa')->after('password'); // mahasiswa | admin | kaprodi
            $table->string('nim', 30)->nullable()->unique()->after('role');
            $table->foreignId('prodi_id')->nullable()->after('nim')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('prodi_id');
            $table->dropUnique(['nim']);
            $table->dropColumn(['role', 'nim']);
        });
    }
};
