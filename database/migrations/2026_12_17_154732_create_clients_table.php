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
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('billit_id')->nullable()->unique();
            $table->string('vat_number')->nullable();
            $table->string('responsible_aftersales')->nullable(); // davy|cedric
            $table->foreignId('client_category_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('client_subcategory_id')->nullable()->constrained()->onDelete('set null');
            $table->string('category')->nullable(); // manual CRM category
            $table->text('notes')->nullable(); // manual CRM notes preserved on re-import
            $table->boolean('is_prospect_converted')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_purchase_at')->nullable();
            $table->decimal('total_revenue', 15, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['billit_id']);
            $table->index(['vat_number']);
            $table->index(['responsible_aftersales']);
            $table->index(['is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
