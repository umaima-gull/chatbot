<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
{
    Schema::create('stores', function (Blueprint $table) {
        $table->id();
        $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
        $table->string('platform'); // shopify, woocommerce, custom
        $table->string('name');
        $table->string('store_url')->nullable();
        $table->text('credentials')->nullable(); // encrypted cast se save hoga
        $table->string('status')->default('pending'); // pending, connected, error
        $table->timestamp('last_synced_at')->nullable();
        $table->timestamps();

        $table->index(['business_id', 'platform']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
