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
        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->id();
            $table->date('transaction_date');
            $table->string('bank_name')->nullable();
            $table->string('company_iban')->nullable(); // Our company IBAN
            $table->string('counterparty_name')->nullable();
            $table->string('counterparty_iban')->nullable();
            $table->text('note')->nullable(); // Often contains invoice reference
            $table->text('description')->nullable(); // Contains address info
            $table->text('internal_info')->nullable();
            $table->enum('transaction_type', ['Credit', 'Debet']);
            $table->decimal('total_amount', 15, 2);
            $table->decimal('total_amount_assigned', 15, 2)->default(0);
            $table->string('currency', 3)->default('EUR');
            $table->boolean('is_processed')->default(false);
            $table->boolean('is_assigned')->default(false);
            $table->string('linked_invoices_or_creditnotes')->nullable(); // Comma-separated IDs
            $table->foreignId('client_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('invoice_id')->nullable()->constrained()->onDelete('set null');
            $table->string('import_reference')->nullable()->unique(); // To prevent duplicate imports
            $table->timestamps();
            $table->softDeletes();

            $table->index(['transaction_date']);
            $table->index(['counterparty_iban']);
            $table->index(['client_id']);
            $table->index(['invoice_id']);
            $table->index(['is_assigned']);
            $table->index(['import_reference']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bank_transactions');
    }
};
