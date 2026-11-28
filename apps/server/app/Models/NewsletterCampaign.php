<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NewsletterCampaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'subject',
        'preview_text',
        'content',
        'cta_text',
        'cta_url',
        'recipient_count',
        'status',
        'sent_by',
        'sent_at',
    ];

    protected $casts = [
        'recipient_count' => 'integer',
        'sent_at' => 'datetime',
    ];

    /**
     * The admin user who authored and dispatched this broadcast campaign.
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
