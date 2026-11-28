<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContentCollection extends Model
{
    use HasFactory;

    protected $table = 'content_collections';

    protected $fillable = [
        'key',
        'name',
        'description',
        'icon',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * All items belonging to this collection.
     *
     * @return HasMany<ContentCollectionItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ContentCollectionItem::class, 'content_collection_id')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc');
    }

    /**
     * Only active items.
     *
     * @return HasMany<ContentCollectionItem, $this>
     */
    public function activeItems(): HasMany
    {
        return $this->hasMany(ContentCollectionItem::class, 'content_collection_id')
            ->where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc');
    }

    /**
     * Sections referencing this collection.
     *
     * @return HasMany<PageSection, $this>
     */
    public function pageSections(): HasMany
    {
        return $this->hasMany(PageSection::class, 'content_collection_id');
    }
}
