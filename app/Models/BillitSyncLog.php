<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BillitSyncLog extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable([
        'idempotency_key', 'started_at', 'completed_at',
        'clients_created', 'clients_updated', 'clients_skipped',
        'invoices_created', 'invoices_updated', 'invoices_skipped',
        'credit_notes_created', 'credit_notes_updated', 'credit_notes_skipped',
        'invoice_lines_created', 'invoice_lines_updated', 'invoice_lines_skipped',
        'products_created', 'products_updated', 'products_skipped',
        'errors_count', 'error_details',
    ])]
    protected $fillable = [
        'idempotency_key', 'started_at', 'completed_at',
        'clients_created', 'clients_updated', 'clients_skipped',
        'invoices_created', 'invoices_updated', 'invoices_skipped',
        'credit_notes_created', 'credit_notes_updated', 'credit_notes_skipped',
        'invoice_lines_created', 'invoice_lines_updated', 'invoice_lines_skipped',
        'products_created', 'products_updated', 'products_skipped',
        'errors_count', 'error_details',
    ];

    protected $casts = [
        'error_details' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];
}
