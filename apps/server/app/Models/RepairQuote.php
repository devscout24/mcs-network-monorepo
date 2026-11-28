<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RepairQuote extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_id',
        'version',
        'quote_reference',
        'token',
        'status',
        'customer_declined_reason',
        'parts_subtotal',
        'parts_customer_subtotal',
        'delivery_subtotal',
        'labour_subtotal',
        'subtotal',
        'vat_amount',
        'total_amount',
        'engineer_earnings',
        'valid_until',
        'sent_at',
        'declined_at',
        'accepted_at',
        'signed_name',
        'payment_intent_id',
        'invoice_reference',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'parts_subtotal' => 'decimal:2',
            'parts_customer_subtotal' => 'decimal:2',
            'delivery_subtotal' => 'decimal:2',
            'labour_subtotal' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'engineer_earnings' => 'decimal:2',
            'valid_until' => 'datetime',
            'sent_at' => 'datetime',
            'declined_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class, 'job_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RepairQuoteItem::class, 'repair_quote_id')->orderBy('sort_order');
    }

    public function parts(): HasMany
    {
        return $this->hasMany(RepairQuoteItem::class, 'repair_quote_id')->where('type', 'part')->orderBy('sort_order');
    }

    public function delivery(): HasMany
    {
        return $this->hasMany(RepairQuoteItem::class, 'repair_quote_id')->where('type', 'delivery')->orderBy('sort_order');
    }

    public function labour(): HasMany
    {
        return $this->hasMany(RepairQuoteItem::class, 'repair_quote_id')->where('type', 'labour')->orderBy('sort_order');
    }

    public function appointment(): HasOne
    {
        return $this->hasOne(RepairAppointment::class, 'repair_quote_id');
    }

    public function proof(): HasOne
    {
        return $this->hasOne(RepairProof::class, 'repair_quote_id');
    }
}

