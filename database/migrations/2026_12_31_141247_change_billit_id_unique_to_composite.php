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
        Schema::table('clients', function (Blueprint $table) {
            // Drop the existing unique constraint on billit_id alone
            $table->dropUnique(['billit_id']);

            // Add composite unique constraint on billit_id + category
            // so the same Billit ID can exist for both customer and supplier
            $table->unique(['billit_id', 'category'], 'clients_billit_id_category_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropUnique('clients_billit_id_category_unique');

            // Restore the original unique constraint on billit_id alone
            $table->unique('billit_id');
        });
    }
};
