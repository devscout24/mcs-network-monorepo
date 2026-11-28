<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Page extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name',
        'content',
        'meta_title',
        'meta_description',
        'is_dynamic',
        'show_in_footer',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_dynamic' => 'boolean',
        'show_in_footer' => 'boolean',
    ];

    /**
     * Get all sections for this page.
     *
     * @return HasMany<PageSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class)->orderBy('sort_order', 'asc');
    }

    /**
     * Helper to get a specific section by its key.
     */
    public function getSection(string $key): ?PageSection
    {
        return $this->sections->firstWhere('section_key', $key);
    }
}
