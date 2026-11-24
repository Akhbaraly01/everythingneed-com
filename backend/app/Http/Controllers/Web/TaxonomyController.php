<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * Generic taxonomy routing (master prompt: ~180 taxa, each with its own
 * navigation route + leaf UI + per-type request form navigation).
 */
class TaxonomyController extends Controller
{
    public function leaf(string $group, string $category, string $name)
    {
        $group = Str::slug($group);
        $category = Str::slug($category);
        $name = Str::slug($name);

        return Inertia::render('taxonomy/TaxonomyLeaf', [
            'group' => $group,
            'category' => $category,
            'name' => $name,
            'slug' => "{$group}/{$category}/{$name}",
            'breadcrumbs' => [
                ['label' => 'Home', 'href' => '/'],
                ['label' => $group, 'href' => "/taxa/{$group}"],
                ['label' => $category, 'href' => "/taxa/{$group}/{$category}"],
                ['label' => $name],
            ],
        ]);
    }

    public function group(string $group)
    {
        $group = Str::slug($group);

        return Inertia::render('taxonomy/TaxonomyGroup', [
            'group' => $group,
            'breadcrumbs' => [
                ['label' => 'Home', 'href' => '/'],
                ['label' => $group],
            ],
        ]);
    }

    public function category(string $group, string $category)
    {
        $group = Str::slug($group);
        $category = Str::slug($category);

        return Inertia::render('taxonomy/TaxonomyCategory', [
            'group' => $group,
            'category' => $category,
            'breadcrumbs' => [
                ['label' => 'Home', 'href' => '/'],
                ['label' => $group, 'href' => "/taxa/{$group}"],
                ['label' => $category],
            ],
        ]);
    }
}
