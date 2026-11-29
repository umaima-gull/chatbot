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
    Schema::create('knowledge_sources', function (Blueprint $table) {
        $table->id();
        $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
        $table->foreignId('chatbot_id')->nullable()->constrained('chatbots')->nullOnDelete();
        $table->string('type'); // manual, document, url
        $table->string('title');
        $table->string('status')->default('pending'); // pending, processing, ready, failed
        $table->text('error')->nullable();
        $table->timestamps();

        $table->index(['business_id', 'type']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('knowledge_sources');
    }
};
