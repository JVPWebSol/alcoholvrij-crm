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
        Schema::create('billit_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('idempotency_key')->nullable()->unique();
            $table->datetime('started_at');
            $table->datetime('completed_at')->nullable();
            $table->integer('clients_created')->default(0);
            $table->integer('clients_updated')->default(0);
            $table->integer('clients_skipped')->default(0);
            $table->integer('invoices_created')->default(0);
            $table->integer('invoices_updated')->default(0);
            $table->integer('invoices_skipped')->default(0);
            $table->integer('credit_notes_created')->default(0);
            $table->integer('credit_notes_updated')->default(0);
            $table->integer('credit_notes_skipped')->default(0);
            $table->integer('invoice_lines_created')->default(0);
            $table->integer('invoice_lines_updated')->default(0);
            $table->integer('invoice_lines_skipped')->default(0);
            $table->integer('products_created')->default(0);
            $table->integer('products_updated')->default(0);
            $table->integer('products_skipped')->default(0);
            $table->integer('errors_count')->default(0);
            $table->json('error_details')->nullable();
            $table->timestamps();

            $table->index(['idempotency_key']);
            $table->index(['started_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('billit_sync_logs');
    }
};
