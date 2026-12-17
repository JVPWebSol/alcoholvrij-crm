<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CreditNote extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable([
        'client_id', 'invoice_id', 'credit_note_id', 'credit_note_number',
        'credit_date', 'total_amount', 'total_vat', 'status', 'notes',
    ])]
    protected $fillable = [
        'client_id', 'invoice_id', 'credit_note_id', 'credit_note_number',
        'credit_date', 'total_amount', 'total_vat', 'status', 'notes',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
