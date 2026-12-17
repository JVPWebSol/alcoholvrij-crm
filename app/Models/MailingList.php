<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MailingList extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable(['name', 'slug', 'description', 'total_contacts', 'consented_contacts', 'unsubscribed_contacts'])]
    protected $fillable = ['name', 'slug', 'description', 'total_contacts', 'consented_contacts', 'unsubscribed_contacts'];

    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }
}
