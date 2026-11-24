<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\Products\Services\TrendingService;

/**
 * Scheduled recompute of product trending scores (views + cart adds +
 * completed orders over the rolling window). Homepage trending rails read
 * these scores; without the recompute they stay frozen.
 */
class RefreshTrendingScores extends Command
{
    protected $signature = 'products:refresh-trending';

    protected $description = 'Recompute product trending scores from recent activity';

    public function handle(TrendingService $trending): int
    {
        $updated = $trending->refreshScores();
        $this->info("Trending scores refreshed for {$updated} products.");

        return self::SUCCESS;
    }
}
