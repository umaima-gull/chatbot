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
    Schema::create('documents', function (Blueprint $table) {
        $table->id();
        $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
        $table->foreignId('knowledge_source_id')->constrained('knowledge_sources')->cascadeOnDelete();
        $table->string('original_name')->nullable();
        $table->string('path')->nullable();
        $table->string('mime')->nullable();
        $table->longText('content')->nullable(); // nikala hua text
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
