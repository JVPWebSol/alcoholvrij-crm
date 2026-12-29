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
        Schema::table('prospects', function (Blueprint $table) {
            $table->string('city')->nullable()->after('supplier');
            $table->foreignId('responsible_follow_up')->nullable()->constrained('users')->onDelete('set null')->after('city');
            $table->string('follow_up_status')->nullable()->after('responsible_follow_up');
            $table->index(['follow_up_status']);
            $table->index(['responsible_follow_up']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('prospects', function (Blueprint $table) {
            $table->dropIndex(['follow_up_status']);
            $table->dropIndex(['responsible_follow_up']);
            $table->dropColumn(['city', 'responsible_follow_up', 'follow_up_status']);
        });
    }
};
