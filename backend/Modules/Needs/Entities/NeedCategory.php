<?php

namespace Modules\Needs\Entities;

use App\Models\Model;

class NeedCategory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'icon',
        'color',
        'sort_order',
        'parent_id',
        'service_category_id',
        'is_active',
        'form_schema',
        'form_schema_version',
        'requires_verified_provider',
        'requires_image',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'parent_id' => 'string',
        'service_category_id' => 'string',
        'is_active' => 'boolean',
        'form_schema' => 'array',
        'form_schema_version' => 'integer',
        'requires_verified_provider' => 'boolean',
        'requires_image' => 'boolean',
    ];

    public function items()
    {
        return $this->hasMany(NeedItem::class, 'category_id');
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function serviceCategory()
    {
        return $this->belongsTo(\Modules\Services\Entities\ServiceCategory::class, 'service_category_id');
    }

    /**
     * Every descendant id of this category (self excluded), breadth-first.
     *
     * The taxonomy is a two-level tree today (root -> verticals), but the
     * walk is generic so a future third level keeps rolling up into its
     * ancestor's listings. Cycles cannot occur because parent_id is only
     * ever set to another row's id, but the visited set still guards
     * against a hand-edited cycle hanging the request.
     *
     * @return list<string>
     */
    public function descendantIds(): array
    {
        $ids = [];
        $frontier = [$this->id];
        $seen = [$this->id => true];

        while ($frontier !== []) {
            $children = self::query()
                ->whereIn('parent_id', $frontier)
                ->pluck('id')
                ->map(fn ($id): string => (string) $id)
                ->all();

            $frontier = [];
            foreach ($children as $childId) {
                if (isset($seen[$childId])) {
                    continue;
                }
                $seen[$childId] = true;
                $ids[] = $childId;
                $frontier[] = $childId;
            }
        }

        return $ids;
    }

    /**
     * This category's id plus every descendant id - the full rollup used by
     * "browse a vertical" so /needs/building-services shows the listings of
     * all nine building verticals underneath it.
     *
     * @return list<string>
     */
    public function selfAndDescendantIds(): array
    {
        return array_values(array_unique(array_merge([(string) $this->id], $this->descendantIds())));
    }

    /**
     * Direct children, ordered for display.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, self>
     */
    public function childCategories()
    {
        return self::query()
            ->where('parent_id', $this->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Category ids a slug filter must match: the category itself plus all
     * descendants. An unknown slug yields an empty list so a filter can
     * never widen into "everything".
     *
     * @return list<string>
     */
    public static function rollupIdsForSlug(?string $slug): array
    {
        $slug = trim((string) $slug);

        if ($slug === '') {
            return [];
        }

        $category = self::query()->where('slug', $slug)->first();

        return $category ? $category->selfAndDescendantIds() : [];
    }

    /**
     * Category ids an id filter must match: the category itself plus all
     * descendants. An unknown id yields an empty list.
     *
     * @return list<string>
     */
    public static function rollupIdsForId(?string $id): array
    {
        $id = trim((string) $id);

        if ($id === '') {
            return [];
        }

        $category = self::query()->find($id);

        return $category ? $category->selfAndDescendantIds() : [];
    }
}
