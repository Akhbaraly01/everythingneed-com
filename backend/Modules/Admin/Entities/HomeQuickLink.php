<?php

namespace Modules\Admin\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One tile in the homepage quick-link icon row (Phase 16 / G8).
 *
 * The storefront used to hardcode VERTICALS in TypeScript. Admins now own
 * the label, icon, gradient, destination and order through /api/admin/home/quick-links.
 */
class HomeQuickLink extends Model
{
    use SoftDeletes;

    protected $table = 'home_quick_links';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id', 'slug', 'title', 'icon', 'gradient', 'href',
        'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('title');
    }
}
