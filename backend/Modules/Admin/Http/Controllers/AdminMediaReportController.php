<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Modules\Admin\Entities\MediaItem;

/**
 * Missing-media report: products and CMS banners whose image_url is empty
 * or points at a file that does not exist on the public disk. Surfaced on
 * the admin Media page so broken imagery is visible to administrators
 * instead of silently rendering placeholders on the storefront.
 */
class AdminMediaReportController extends Controller
{
    public function missing(): JsonResponse
    {
        $publicDisk = Storage::disk('public');

        $collect = function (string $table, string $idCol, array $cols) use ($publicDisk): array {
            $rows = \Illuminate\Support\Facades\DB::table($table)
                ->select(array_merge([$idCol, 'image_url'], $cols))
                ->whereNull('deleted_at')
                ->limit(500)
                ->get();

            $missing = [];
            foreach ($rows as $row) {
                $url = trim((string) ($row->image_url ?? ''));
                $reason = null;

                if ($url === '') {
                    $reason = 'missing';
                } elseif (str_starts_with($url, '/storage/')) {
                    $path = substr($url, strlen('/storage/'));
                    if (! $publicDisk->exists($path)) {
                        $reason = 'broken';
                    }
                }

                if ($reason !== null) {
                    $entry = ['id' => (string) $row->{$idCol}, 'image_url' => $url, 'reason' => $reason];
                    foreach ($cols as $col) {
                        $entry[$col] = $row->{$col} ?? null;
                    }
                    $missing[] = $entry;
                }

                if (count($missing) >= 100) {
                    break;
                }
            }

            return $missing;
        };

        $products = $collect('products', 'id', ['name']);
        $banners = $collect('cms_banners', 'id', ['title', 'position']);

        // Products are also reported when their URL is an external link that
        // failed validation at write time - that case cannot be checked
        // offline, so only presence/relative-path cases are reported.

        return response()->json([
            'data' => [
                'counts' => [
                    'products' => count($products),
                    'banners' => count($banners),
                    'total' => count($products) + count($banners),
                ],
                'products' => $products,
                'banners' => $banners,
            ],
        ]);
    }
}
