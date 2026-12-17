<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Appointment extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable([
        'client_id', 'prospect_id', 'sales_rep', 'title', 'description',
        'starts_at', 'ends_at', 'status', 'google_event_id', 'notes',
    ])]
    protected $fillable = [
        'client_id', 'prospect_id', 'sales_rep', 'title', 'description',
        'starts_at', 'ends_at', 'status', 'google_event_id', 'notes',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function prospect(): BelongsTo
    {
        return $this->belongsTo(Prospect::class);
    }

    public function salesRep(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sales_rep');
    }
}
