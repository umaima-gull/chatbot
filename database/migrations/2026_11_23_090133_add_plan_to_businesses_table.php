<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up(): void
{
    Schema::table('businesses', function (Blueprint $table) {
        $table->foreignId('plan_id')->nullable()->after('status')
            ->constrained('plans')->nullOnDelete();
        $table->timestamp('subscription_ends_at')->nullable()->after('trial_ends_at');
    });
}

public function down(): void
{
    Schema::table('businesses', function (Blueprint $table) {
        $table->dropConstrainedForeignId('plan_id');
        $table->dropColumn('subscription_ends_at');
    });
}
};
