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
    Schema::create('messages', function (Blueprint $table) {
        $table->id();
        $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
        $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
        $table->string('sender_type'); // customer, ai, agent, system
        $table->unsignedBigInteger('sender_id')->nullable(); // agent ka user id
        $table->text('body');
        $table->timestamps();

        $table->index(['conversation_id', 'id']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
