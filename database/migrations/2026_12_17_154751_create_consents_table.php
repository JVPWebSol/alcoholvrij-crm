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
        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->foreignId('mailing_list_id')->nullable()->constrained()->onDelete('set null');
            $table->enum('consent_type', ['legitimate_interest', 'explicit_consent']);
            $table->boolean('is_unsubscribed')->default(false); // permanent unsubscribe
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->text('source')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['email']);
            $table->index(['mailing_list_id']);
            $table->index(['consent_type']);
            $table->index(['is_unsubscribed']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('consents');
    }
};
