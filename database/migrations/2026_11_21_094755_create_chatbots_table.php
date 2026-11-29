<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
{
    Schema::create('chatbots', function (Blueprint $table) {
        $table->id();
        $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
        $table->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();
        $table->string('name')->default('Support Bot');
        $table->string('public_key', 40)->unique(); // widget isi se pehchanta hai
        $table->text('welcome_message')->nullable();
        $table->string('language')->default('auto');
        $table->string('tone')->default('friendly');
        $table->text('instructions')->nullable();
        $table->string('brand_color', 9)->default('#1a73e8');
        $table->boolean('is_enabled')->default(true);
        $table->boolean('human_handoff_enabled')->default(true);
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chatbots');
    }
};
