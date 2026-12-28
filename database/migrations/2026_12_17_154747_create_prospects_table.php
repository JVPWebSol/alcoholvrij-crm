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
        Schema::create('prospects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('company')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('source')->nullable(); // website, cold_call, event, referral
            $table->integer('score')->default(0);
            $table->string('pipeline_status')->default('new'); // new, called, appointment, proposal, won, lost
            $table->string('target_group')->nullable();
            $table->text('call_results')->nullable(); // JSON array of call outcomes
            $table->foreignId('responsible_sales')->nullable()->constrained('users')->onDelete('set null');
            $table->text('enrichment')->nullable(); // JSON enrichment data
            $table->boolean('is_converted_to_client')->default(false);
            $table->string('supplier')->nullable()->after('is_converted_to_client');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['pipeline_status']);
            $table->index(['score']);
            $table->index(['target_group']);
            $table->index(['responsible_sales']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prospects');
    }
};
