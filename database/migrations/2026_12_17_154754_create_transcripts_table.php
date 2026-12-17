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
        Schema::create('transcripts', function (Blueprint $table) {
            $table->id();
            $table->string('audio_file_path')->nullable(); // temp audio only
            $table->text('transcript_text')->nullable();
            $table->string('source')->nullable(); // voice, visit_report, call
            $table->foreignId('client_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('prospect_id')->nullable()->constrained()->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['client_id']);
            $table->index(['prospect_id']);
            $table->index(['source']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transcripts');
    }
};
