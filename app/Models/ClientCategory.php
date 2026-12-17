<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClientCategory extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable(['name', 'slug', 'description'])]
    protected $fillable = ['name', 'slug', 'description'];

    public function subcategories(): HasMany
    {
        return $this->hasMany(ClientSubcategory::class);
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }
}
