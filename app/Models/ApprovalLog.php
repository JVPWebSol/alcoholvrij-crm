<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ApprovalLog extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable([
        'type', 'title', 'description', 'status', 'requested_by', 'approved_by',
        'approved_at', 'rejection_reason', 'related_id', 'related_type',
    ])]
    protected $fillable = [
        'type', 'title', 'description', 'status', 'requested_by', 'approved_by',
        'approved_at', 'rejection_reason', 'related_id', 'related_type',
    ];

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
