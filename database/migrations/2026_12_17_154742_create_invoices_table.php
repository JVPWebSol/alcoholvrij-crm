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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->onDelete('cascade');
            $table->string('invoice_id')->unique(); // Billit invoice id
            $table->string('invoice_number')->nullable();
            $table->date('invoice_date')->nullable();
            $table->date('shipment_date')->nullable(); // stock decrement uses this, not invoice_date
            $table->date('due_date')->nullable();
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('total_vat', 15, 2)->default(0);
            $table->string('status')->default('open'); // open, paid, cancelled, credit
            $table->integer('fiscal_year')->nullable(); // Oct–Sep fiscal year
            $table->integer('calendar_year')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['client_id']);
            $table->index(['invoice_id']);
            $table->index(['invoice_date']);
            $table->index(['shipment_date']);
            $table->index(['status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
