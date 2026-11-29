<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
 public function up(): void
{
    Schema::create('sales_requests', function (Blueprint $table) {
        $table->id();
        $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
        $table->string('name');
        $table->string('email');
        $table->string('phone')->nullable();
        $table->text('message')->nullable();
        $table->string('status')->default('new'); // new, contacted, agreed, closed
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_requests');
    }
};
