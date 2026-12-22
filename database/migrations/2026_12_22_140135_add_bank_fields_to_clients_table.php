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
            $table->string('bank_name')->nullable()->after('vat_number');
            $table->string('bank_iban')->nullable()->after('bank_name');
            $table->index(['bank_iban']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex(['bank_iban']);
            $table->dropColumn(['bank_name', 'bank_iban']);
        });
    }
};
