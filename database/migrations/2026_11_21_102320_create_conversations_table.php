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
    Schema::create('conversations', function (Blueprint $table) {
        $table->id();
        $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
        $table->foreignId('chatbot_id')->constrained('chatbots')->cascadeOnDelete();
        $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
        $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
        $table->string('channel')->default('web'); // web, whatsapp
        $table->string('status')->default('ai');   // ai, waiting_human, human, closed
        $table->string('session_token_hash', 64);
        $table->timestamp('last_message_at')->nullable();
        $table->timestamps();

        $table->index(['business_id', 'status']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
