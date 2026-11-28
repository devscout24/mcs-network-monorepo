<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentCollectionItem extends Model
{
    use HasFactory;

    protected $table = 'content_collection_items';

    protected $fillable = [
        'content_collection_id',
        'title',
        'subtitle',
        'description',
        'icon_url',
        'image_url',
        'link_url',
        'link_text',
        'badge_text',
        'sort_order',
        'is_active',
        'metadata',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'metadata' => 'array',
    ];

    public function collection(): BelongsTo
    {
        return $this->belongsTo(ContentCollection::class, 'content_collection_id');
    }
}
