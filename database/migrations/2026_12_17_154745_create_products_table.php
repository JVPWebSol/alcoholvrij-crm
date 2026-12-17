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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku')->unique();
            $table->string('barcode')->nullable();
            $table->string('name');
            $table->string('brand')->nullable();
            $table->string('category')->nullable();
            $table->string('supplier')->nullable();
            $table->string('packaging')->nullable(); // bottle, box, pallet
            $table->decimal('purchase_price', 15, 2)->default(0);
            $table->decimal('sales_price', 15, 2)->default(0);
            $table->string('base_unit')->default('bottle'); // bottle, box, pallet
            $table->decimal('unit_conversion_factor', 10, 4)->default(1.0); // bottles per box, boxes per pallet
            $table->integer('shelf_life_days')->nullable();
            $table->integer('safety_stock')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['sku']);
            $table->index(['barcode']);
            $table->index(['brand']);
            $table->index(['category']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
