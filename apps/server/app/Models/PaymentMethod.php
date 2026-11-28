<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentMethod extends Model
{
    use HasFactory;

    protected $fillable = [
        'engineer_id',
        'account_holder_name',
        'bank_name',
        'account_number',
        'sort_code',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'account_number' => 'encrypted',
            'sort_code' => 'encrypted',
            'is_default' => 'boolean',
        ];
    }

    public function engineer(): BelongsTo
    {
        return $this->belongsTo(Engineer::class);
    }
}
