<?php

namespace Core\Services;

use Core\Services\Contracts\TransportCategoryInterface;
use Illuminate\Support\Facades\DB;

/**
 * Reads the transport lanes from the needs category tree.
 *
 * The needs module owns the taxonomy; this service is the sanctioned way
 * for another module (the transportation vertical) to ask about a lane
 * without importing that module's entities.
 */
class TransportCategoryService implements TransportCategoryInterface
{
    /**
     * The need request states that count as "open".
     *
     * Mirrors `NeedRequest::OPEN_STATUSES`. The list lives here rather than
     * being imported so the contract stays free of module dependencies.
     *
     * @var list<string>
     */
    private const OPEN_REQUEST_STATUSES = [
        'pending',
        'published',
        'reviewing',
        'offered',
        'negotiating',
    ];

    public function findLane(string $slug): ?array
    {
        $lane = DB::table('need_categories')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first(['id', 'name', 'description', 'icon']);

        return $lane ? (array) $lane : null;
    }

    public function publishedItemCount(string $slug): int
    {
        $categoryId = $this->categoryId($slug);

        if ($categoryId === null) {
            return 0;
        }

        return DB::table('need_items')
            ->where('category_id', $categoryId)
            ->where('status', 'published')
            ->where('is_available', true)
            ->count();
    }

    public function openRequestCount(string $slug): int
    {
        $categoryId = $this->categoryId($slug);

        if ($categoryId === null) {
            return 0;
        }

        return DB::table('need_requests')
            ->where('category_id', $categoryId)
            ->whereIn('status', self::OPEN_REQUEST_STATUSES)
            ->count();
    }

    private function categoryId(string $slug): ?string
    {
        $id = DB::table('need_categories')->where('slug', $slug)->value('id');

        return $id !== null ? (string) $id : null;
    }
}
