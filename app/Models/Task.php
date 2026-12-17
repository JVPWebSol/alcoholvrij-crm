<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable([
        'title', 'description', 'type', 'status', 'assigned_to', 'client_id',
        'prospect_id', 'appointment_id', 'due_at', 'completed_at', 'notes',
    ])]
    protected $fillable = [
        'title', 'description', 'type', 'status', 'assigned_to', 'client_id',
        'prospect_id', 'appointment_id', 'due_at', 'completed_at', 'notes',
    ];

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function prospect(): BelongsTo
    {
        return $this->belongsTo(Prospect::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }
}
