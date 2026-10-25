<?php

namespace Modules\Needs\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Needs\Entities\NeedProviderProfile;

/**
 * TODO 18 saved items (§6.6): listings, searches and providers.
 */
class SavedItemController extends Controller
{
    public const TYPES = ['listing', 'search', 'provider'];

    /**
     * GET /api/needs/saved — the caller's collection with resolved titles.
     */
    public function index(Request $request): JsonResponse
    {
        $rows = DB::table('need_saved_items')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        $listingIds = $rows->where('item_type', 'listing')->pluck('item_id')->all();
        $listings = $listingIds === []
            ? collect()
            : \Modules\Needs\Entities\NeedItem::whereIn('id', $listingIds)
                ->get(['id', 'name', 'price', 'status', 'is_available'])
                ->keyBy('id');

        $providerIds = $rows->where('item_type', 'provider')->pluck('item_id')->all();
        $providers = $providerIds === []
            ? collect()
            : NeedProviderProfile::whereIn('user_id', $providerIds)
                ->get(['user_id', 'display_name', 'bio', 'category_ids', 'service_areas', 'status', 'is_available'])
                ->keyBy(fn ($p) => (string) $p->user_id);

        $data = $rows->map(function ($row) use ($listings, $providers) {
            $provider = $row->item_type === 'provider'
                ? ($providers->get($row->item_id) ?? null)
                : null;

            // Suspended providers are never advertised, even to someone who
            // saved them earlier; the row remains so it can be removed.
            if ($provider && $provider->status === NeedProviderProfile::STATUS_SUSPENDED) {
                $provider = null;
            }

            return [
                'id' => $row->id,
                'item_type' => $row->item_type,
                'item_id' => $row->item_id,
                'query' => $row->query ? json_decode($row->query, true) : null,
                'created_at' => $row->created_at,
                'listing' => $row->item_type === 'listing' ? ($listings->get($row->item_id) ?? null) : null,
                'provider' => $provider ? [
                    'user_id' => (string) $provider->user_id,
                    'display_name' => (string) $provider->display_name,
                    'bio' => $provider->bio,
                    'category_ids' => $provider->category_ids ?? [],
                    'service_areas' => $provider->service_areas ?? [],
                    'is_available' => (bool) $provider->is_available,
                    'status' => $provider->status,
                ] : null,
            ];
        })->all();

        return response()->json(['data' => $data]);
    }

    /**
     * POST /api/needs/saved — idempotent: re-saving returns the row.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'item_type' => ['required', 'string', \Illuminate\Validation\Rule::in(self::TYPES)],
            'item_id' => ['nullable', 'uuid'],
            'query' => ['nullable', 'array'],
        ]);

        if ($validated['item_type'] === 'listing') {
            if (empty($validated['item_id'])) {
                return response()->json(['message' => 'A listing id is required'], 422);
            }
            $listing = \Modules\Needs\Entities\NeedItem::find($validated['item_id']);
            if (! $listing || ! $listing->isPubliclyVisible()) {
                return response()->json(['message' => 'Listing not found'], 404);
            }
        }

        if ($validated['item_type'] === 'search' && empty($validated['query'])) {
            return response()->json(['message' => 'A search query is required'], 422);
        }

        if ($validated['item_type'] === 'provider') {
            if (empty($validated['item_id'])) {
                return response()->json(['message' => 'A provider id is required'], 422);
            }
            if ((string) $validated['item_id'] === (string) $request->user()->id) {
                return response()->json(['message' => 'You cannot save your own provider profile'], 422);
            }

            $profile = NeedProviderProfile::where('user_id', $validated['item_id'])->first();
            if (! $profile || ! $profile->isApproved()) {
                return response()->json(['message' => 'Provider not found'], 404);
            }
        }

        $row = DB::table('need_saved_items')
            ->where('user_id', $request->user()->id)
            ->where('item_type', $validated['item_type'])
            ->where('item_id', $validated['item_id'] ?? null)
            ->first();

        // Saved items must not bypass visibility: listings resolve live, so
        // unpublished rows simply show as unavailable in the collection.
        if (! $row) {
            $id = (string) \Illuminate\Support\Str::uuid();
            DB::table('need_saved_items')->insert([
                'id' => $id,
                'user_id' => $request->user()->id,
                'item_type' => $validated['item_type'],
                'item_id' => $validated['item_id'] ?? null,
                'query' => isset($validated['query']) ? json_encode($validated['query']) : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $row = DB::table('need_saved_items')->where('id', $id)->first();
        }

        return response()->json(['message' => 'Saved', 'data' => $row], 201);
    }

    /**
     * DELETE /api/needs/saved/{id} — own rows only.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $deleted = DB::table('need_saved_items')
            ->where('id', $id)
            ->where('user_id', $request->user()->id)
            ->delete();

        if (! $deleted) {
            return response()->json(['message' => 'Saved item not found'], 404);
        }

        return response()->json(['message' => 'Removed']);
    }
}
