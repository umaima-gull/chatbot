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
    Schema::create('tickets', function (Blueprint $table) {
        $table->id();
        $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
        $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
        $table->foreignId('conversation_id')->nullable()->constrained('conversations')->nullOnDelete();
        $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
        $table->string('number', 20)->unique();
        $table->string('subject');
        $table->text('description')->nullable();
        $table->string('priority')->default('medium'); // low, medium, high
        $table->string('status')->default('open');     // open, pending, in_progress, resolved, closed
        $table->timestamps();

        $table->index(['business_id', 'status']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
