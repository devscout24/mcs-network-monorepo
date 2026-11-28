<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageSection extends Model
{
    use HasFactory;

    protected $fillable = [
        'page_id',
        'content_collection_id',
        'section_key',
        'title',
        'highlight_text',
        'subtitle',
        'description',
        'button_text',
        'button_url',
        'secondary_button_text',
        'secondary_button_url',
        'background_image',
        'mobile_background_image',
        'items',
        'metadata',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'content_collection_id' => 'integer',
        'items' => 'array',
        'metadata' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Get the page this section belongs to.
     *
     * @return BelongsTo<Page, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /**
     * Optional linked reusable collection (for trust badges, FAQs, why-choose, etc.)
     *
     * @return BelongsTo<ContentCollection, $this>
     */
    public function contentCollection(): BelongsTo
    {
        return $this->belongsTo(ContentCollection::class, 'content_collection_id');
    }

    /**
     * Get items dynamically resolved from reusable collection, or fallback to section items.
     */
    public function getResolvedItems(): array
    {
        if ($this->content_collection_id && $this->relationLoaded('contentCollection') && $this->contentCollection) {
            return $this->contentCollection->activeItems->map(function ($it) {
                return [
                    'id' => $it->id,
                    'title' => $it->title,
                    'subtitle' => $it->subtitle,
                    'description' => $it->description,
                    'icon_url' => $it->icon_url,
                    'iconSrc' => $it->icon_url, // Compatible with frontend iconSrc
                    'image_url' => $it->image_url,
                    'link_url' => $it->link_url,
                    'link_text' => $it->link_text,
                    'badge_text' => $it->badge_text,
                    'sort_order' => $it->sort_order,
                ];
            })->values()->toArray();
        }

        return $this->items ?? [];
    }
}
