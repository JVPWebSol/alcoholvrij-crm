<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClientBranch extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable([
        'client_id', 'name', 'address', 'postal_code', 'city', 'country',
        'phone', 'email', 'is_primary',
    ])]
    protected $fillable = [
        'client_id', 'name', 'address', 'postal_code', 'city', 'country',
        'phone', 'email', 'is_primary',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(ClientContact::class);
    }
}
