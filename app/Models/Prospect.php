<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Prospect extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable([
        'name', 'company', 'type', 'email', 'phone', 'source', 'score', 'pipeline_status',
        'target_group', 'call_results', 'responsible_sales', 'enrichment',
        'is_converted_to_client', 'supplier', 'city', 'responsible_follow_up', 'follow_up_status',
    ])]
    protected $fillable = [
        'name', 'company', 'type', 'email', 'phone', 'source', 'score', 'pipeline_status',
        'target_group', 'call_results', 'responsible_sales', 'enrichment',
        'is_converted_to_client', 'supplier', 'city', 'responsible_follow_up', 'follow_up_status',
    ];

    protected $casts = [
        'call_results' => 'array',
        'enrichment' => 'array',
    ];

    public function responsibleSales(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_sales');
    }

    public function responsibleFollowUp(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_follow_up');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function transcripts(): HasMany
    {
        return $this->hasMany(Transcript::class);
    }

    /**
     * Get the latest contact date from tasks and appointments.
     */
    public function getLastContactDateAttribute(): ?\Carbon\Carbon
    {
        $dates = collect();

        foreach ($this->tasks as $task) {
            if ($task->due_at) {
                $dates->push(\Carbon\Carbon::parse($task->due_at));
            }
            if ($task->completed_at) {
                $dates->push(\Carbon\Carbon::parse($task->completed_at));
            }
        }

        foreach ($this->appointments as $appointment) {
            if ($appointment->starts_at) {
                $dates->push(\Carbon\Carbon::parse($appointment->starts_at));
            }
            if ($appointment->ends_at) {
                $dates->push(\Carbon\Carbon::parse($appointment->ends_at));
            }
        }

        return $dates->max();
    }
}
