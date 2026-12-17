<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transcript extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable([
        'audio_file_path', 'transcript_text', 'source', 'client_id', 'prospect_id',
    ])]
    protected $fillable = [
        'audio_file_path', 'transcript_text', 'source', 'client_id', 'prospect_id',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function prospect(): BelongsTo
    {
        return $this->belongsTo(Prospect::class);
    }
}
