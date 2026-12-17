<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable([
        'sku', 'barcode', 'name', 'brand', 'category', 'supplier', 'packaging',
        'purchase_price', 'sales_price', 'base_unit', 'unit_conversion_factor',
        'shelf_life_days', 'safety_stock', 'notes',
    ])]
    protected $fillable = [
        'sku', 'barcode', 'name', 'brand', 'category', 'supplier', 'packaging',
        'purchase_price', 'sales_price', 'base_unit', 'unit_conversion_factor',
        'shelf_life_days', 'safety_stock', 'notes',
    ];

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function invoiceLines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class);
    }
}
