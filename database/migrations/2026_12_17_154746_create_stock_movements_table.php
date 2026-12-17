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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->enum('movement_type', ['inbound', 'webshop_sales', 'tastings', 'breakage', 'adjustment']);
            $table->integer('quantity')->default(0); // positive = inbound, negative = outbound
            $table->date('movement_date')->nullable();
            $table->string('reference')->nullable(); // order id, invoice id, etc.
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['product_id']);
            $table->index(['movement_type']);
            $table->index(['movement_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
