<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialCalculation extends Model
{
    protected $fillable = [
        'user_id',
        'innovation_id',
        'nama_resep',
        'yield_porsi',
        'target_porsi',
        'target_margin_persen',
        'total_hpp_resep',
        'hpp_per_porsi',
        'total_hpp_scale_up',
        'harga_jual_ideal',
        'detail_bahan_json',
    ];

    protected function casts(): array
    {
        return [
            'detail_bahan_json' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}