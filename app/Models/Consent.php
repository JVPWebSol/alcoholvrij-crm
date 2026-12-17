<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Consent extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable([
        'email', 'mailing_list_id', 'consent_type', 'is_unsubscribed',
        'consented_at', 'unsubscribed_at', 'source',
    ])]
    protected $fillable = [
        'email', 'mailing_list_id', 'consent_type', 'is_unsubscribed',
        'consented_at', 'unsubscribed_at', 'source',
    ];

    public function mailingList(): BelongsTo
    {
        return $this->belongsTo(MailingList::class);
    }
}
