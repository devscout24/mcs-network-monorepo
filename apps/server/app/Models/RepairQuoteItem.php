<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepairQuoteItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'repair_quote_id',
        'type',
        'description',
        'cost_price',
        'markup_percentage',
        'sell_price',
        'receipt_url',
        'hours',
        'hourly_rate',
        'total_price',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'markup_percentage' => 'decimal:2',
            'sell_price' => 'decimal:2',
            'hours' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
            'total_price' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(RepairQuote::class, 'repair_quote_id');
    }
}

