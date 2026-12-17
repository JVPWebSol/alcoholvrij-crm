<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TaskProposal extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable([
        'title', 'description', 'status', 'client_id', 'prospect_id',
        'proposed_by', 'approved_by', 'approved_at', 'rejection_reason',
    ])]
    protected $fillable = [
        'title', 'description', 'status', 'client_id', 'prospect_id',
        'proposed_by', 'approved_by', 'approved_at', 'rejection_reason',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function prospect(): BelongsTo
    {
        return $this->belongsTo(Prospect::class);
    }

    public function proposedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
