<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClientSubcategory extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable(['client_category_id', 'name', 'slug', 'description'])]
    protected $fillable = ['client_category_id', 'name', 'slug', 'description'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ClientCategory::class, 'client_category_id');
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }
}
