<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->string('site_key', 40)->nullable()->unique()->after('platform');
            $table->string('connect_code', 20)->nullable()->after('site_key');
            $table->string('plugin_token_hash', 64)->nullable()->unique()->after('connect_code');
            $table->timestamp('script_seen_at')->nullable();
            $table->timestamp('plugin_connected_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(['site_key', 'connect_code', 'plugin_token_hash', 'script_seen_at', 'plugin_connected_at']);
        });
    }
};