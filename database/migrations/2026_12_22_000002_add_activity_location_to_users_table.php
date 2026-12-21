<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('last_seen_at')->nullable()->after('foto_path');
            $table->string('last_ip', 45)->nullable()->after('last_seen_at');
            $table->string('last_user_agent', 255)->nullable()->after('last_ip');
            $table->decimal('last_lat', 10, 7)->nullable()->after('last_user_agent');
            $table->decimal('last_lng', 10, 7)->nullable()->after('last_lat');
            $table->string('last_location_label', 150)->nullable()->after('last_lng');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'last_seen_at',
                'last_ip',
                'last_user_agent',
                'last_lat',
                'last_lng',
                'last_location_label',
            ]);
        });
    }
};
