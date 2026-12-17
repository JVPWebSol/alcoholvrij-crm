<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Campaign extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable([
        'name', 'slug', 'description', 'status', 'approved_by', 'approved_at',
        'sent_at', 'recipient_count',
    ])]
    protected $fillable = [
        'name', 'slug', 'description', 'status', 'approved_by', 'approved_at',
        'sent_at', 'recipient_count',
    ];

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
