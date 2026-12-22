<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable([
        'name', 'billit_id', 'vat_number', 'bank_name', 'bank_iban',
        'responsible_aftersales',
        'client_category_id', 'client_subcategory_id', 'category', 'notes',
        'is_prospect_converted', 'is_active', 'last_purchase_at', 'total_revenue',
    ])]
    protected $fillable = [
        'name', 'billit_id', 'vat_number', 'bank_name', 'bank_iban',
        'responsible_aftersales',
        'client_category_id', 'client_subcategory_id', 'category', 'notes',
        'is_prospect_converted', 'is_active', 'last_purchase_at', 'total_revenue',
    ];

    public function clientCategory(): BelongsTo
    {
        return $this->belongsTo(ClientCategory::class, 'client_category_id');
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(ClientSubcategory::class, 'client_subcategory_id');
    }

    public function branches(): HasMany
    {
        return $this->hasMany(ClientBranch::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(ClientContact::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(CreditNote::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Calculate total revenue/purchases from all invoices.
     * For customers: sums Income-type invoices.
     * For suppliers: sums Cost-type invoices.
     * Excludes draft and topay statuses. Credit notes carry negative amounts,
     * so they naturally reduce the total.
     */
    protected function totalRevenue(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->invoices()
                ->where('type', $this->category === 'supplier' ? 'Cost' : 'Income')
                ->whereNotIn('status', ['draft', 'topay'])
                ->sum('total_amount'),
        );
    }

    /**
     * Calculate last purchase date from all invoices.
     * For customers: latest Income-type invoice.
     * For suppliers: latest Cost-type invoice.
     * Excludes draft and topay statuses.
     */
    protected function lastPurchaseAt(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->invoices()
                ->where('type', $this->category === 'supplier' ? 'Cost' : 'Income')
                ->whereNotIn('status', ['draft', 'topay'])
                ->latest('invoice_date')
                ->value('invoice_date'),
        );
    }
}
