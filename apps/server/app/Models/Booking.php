<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference',
        'customer_name',
        'customer_email',
        'customer_phone',
        'customer_address',
        'customer_city',
        'customer_postcode',
        'latitude',
        'longitude',
        'preferred_date',
        'preferred_time_slot',
        'notes',
        'total_amount',
        'deposit_amount',
        'payment_status',
        'status',
        'stripe_payment_intent_id',
        'confirmation_email_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'preferred_date' => 'date',
            'confirmation_email_sent_at' => 'datetime',
            'total_amount' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    /**
     * @return HasMany<BookingItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    /**
     * @return HasOne<Vehicle, $this>
     */
    public function vehicle(): HasOne
    {
        return $this->hasOne(Vehicle::class);
    }

    /**
     * @return HasOne<Job, $this>
     */
    public function job(): HasOne
    {
        return $this->hasOne(Job::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasOne<Payment, $this>
     */
    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function getTotalPriceAttribute()
    {
        return $this->total_amount;
    }

    public function getBookingDateAttribute()
    {
        return $this->preferred_date;
    }

    public function getTimeSlotAttribute()
    {
        return $this->preferred_time_slot;
    }
}
