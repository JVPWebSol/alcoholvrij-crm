<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable([
        'client_id', 'invoice_id', 'invoice_number', 'invoice_date', 'shipment_date',
        'due_date', 'total_amount', 'total_vat', 'status', 'fiscal_year',
        'calendar_year', 'notes', 'type',
    ])]
    protected $fillable = [
        'client_id', 'invoice_id', 'invoice_number', 'invoice_date', 'shipment_date',
        'due_date', 'total_amount', 'total_vat', 'status', 'fiscal_year',
        'calendar_year', 'notes', 'type',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class);
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(CreditNote::class);
    }
}
