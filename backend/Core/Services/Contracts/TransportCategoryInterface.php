<?php

namespace Core\Services\Contracts;

/**
 * The transport lane taxonomy.
 *
 * The lanes themselves live in the Needs module's category tree: a lane is
 * a needs category under `transportation`, and its listings and open
 * requests are need items and need requests. The transportation vertical
 * only needs to know which lane a booking belongs to and how much content
 * that lane holds, so it asks through this contract instead of reaching
 * into another module's entities or tables.
 */
interface TransportCategoryInterface
{
    /**
     * The active category a transport lane maps to.
     *
     * @return array{id: string, name: string, description: ?string, icon: ?string}|null
     */
    public function findLane(string $slug): ?array;

    /**
     * The published, available listings in a lane.
     */
    public function publishedItemCount(string $slug): int;

    /**
     * The open public requests in a lane.
     */
    public function openRequestCount(string $slug): int;
}
