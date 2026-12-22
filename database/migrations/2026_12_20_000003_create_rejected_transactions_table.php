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
        Schema::create('rejected_transactions', function (Blueprint $table): void {
            $table->id();
            $table->string('product_code', 50);
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('type', 10);
            $table->unsignedInteger('quantity');
            $table->string('reason_code', 50);
            $table->text('reason_message');
            $table->integer('available_stock')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rejected_transactions');
    }
};
