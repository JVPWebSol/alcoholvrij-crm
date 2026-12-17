<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class InvoiceLine extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable([
        'invoice_id', 'product_id', 'product_sku', 'description', 'quantity',
        'unit_price', 'line_total', 'vat_rate',
    ])]
    protected $fillable = [
        'invoice_id', 'product_id', 'product_sku', 'description', 'quantity',
        'unit_price', 'line_total', 'vat_rate',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
