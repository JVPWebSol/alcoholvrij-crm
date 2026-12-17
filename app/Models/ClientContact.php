<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClientContact extends Model
{
    use HasFactory, SoftDeletes;

    #[Fillable([
        'client_id', 'client_branch_id', 'first_name', 'last_name', 'email',
        'phone', 'role', 'is_primary',
    ])]
    protected $fillable = [
        'client_id', 'client_branch_id', 'first_name', 'last_name', 'email',
        'phone', 'role', 'is_primary',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(ClientBranch::class, 'client_branch_id');
    }
}
