<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Material extends Model
{
    protected $fillable = ['name', 'quantity', 'price'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
