<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BankTransaction extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable([
        'transaction_date', 'bank_name', 'company_iban', 'counterparty_name',
        'counterparty_iban', 'note', 'description', 'internal_info',
        'transaction_type', 'total_amount', 'total_amount_assigned', 'currency',
        'is_processed', 'is_assigned', 'linked_invoices_or_creditnotes',
        'client_id', 'invoice_id', 'import_reference',
    ])]
    protected $fillable = [
        'transaction_date', 'bank_name', 'company_iban', 'counterparty_name',
        'counterparty_iban', 'note', 'description', 'internal_info',
        'transaction_type', 'total_amount', 'total_amount_assigned', 'currency',
        'is_processed', 'is_assigned', 'linked_invoices_or_creditnotes',
        'client_id', 'invoice_id', 'import_reference',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'total_amount' => 'decimal:2',
        'total_amount_assigned' => 'decimal:2',
        'is_processed' => 'boolean',
        'is_assigned' => 'boolean',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * Get the linked invoice/credit note IDs as an array.
     */
    protected function linkedIds(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->linked_invoices_or_creditnotes
                ? array_filter(array_map('trim', explode(',', $this->linked_invoices_or_creditnotes)))
                : [],
        );
    }

    /**
     * Scope for unassigned transactions.
     */
    public function scopeUnassigned($query)
    {
        return $query->where('is_assigned', false);
    }

    /**
     * Scope for credit (incoming) transactions.
     */
    public function scopeCredits($query)
    {
        return $query->where('transaction_type', 'Credit');
    }

    /**
     * Scope for debit (outgoing) transactions.
     */
    public function scopeDebits($query)
    {
        return $query->where('transaction_type', 'Debet');
    }
}
