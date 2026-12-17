<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MarketingCalendarItem extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable([
        'title', 'description', 'type', 'date', 'approval_status',
        'related_id', 'related_type',
    ])]
    protected $fillable = [
        'title', 'description', 'type', 'date', 'approval_status',
        'related_id', 'related_type',
    ];
}
