<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Core\Services\Contracts\AuditServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Needs\Entities\NeedItem;

/**
 * Phase 16 / G9: schedule and cancel genuine time-limited flash sales.
 *
 * The promotional price is validated server-side against the listing's
 * regular price; a flash sale can never be more expensive than the deal it
 * discounts, and unpublished / hidden listings cannot be scheduled.
 */
class AdminFlashSaleController extends Controller
{
    public function __construct(private AuditServiceInterface $audit) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => NeedItem::where('deal_type', NeedItem::DEAL_FLASH)
                ->orderByDesc('ends_at')
                ->orderByDesc('created_at')
                ->limit(100)
                ->get(),
        ]);
    }

    public function schedule(Request $request, string $id): JsonResponse
    {
        $item = NeedItem::find($id);
        if (! $item) {
            return response()->json(['message' => 'Deal not found'], 404);
        }

        if (! $item->isPubliclyVisible()) {
            return response()->json(['message' => 'Only published, available deals can be scheduled'], 422);
        }

        $data = $request->validate([
            'flash_price' => ['required', 'numeric', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['required', 'date', 'after:now'],
        ]);

        if (isset($data['starts_at']) && strtotime($data['starts_at']) >= strtotime($data['ends_at'])) {
            return response()->json(['message' => 'The sale must end after it starts'], 422);
        }

        $regular = (float) $item->price;
        if ((float) $data['flash_price'] >= $regular && $regular > 0) {
            return response()->json(['message' => 'Flash price must be lower than the regular price'], 422);
        }

        $item->update([
            'deal_type' => NeedItem::DEAL_FLASH,
            'flash_price' => $data['flash_price'],
            'starts_at' => $data['starts_at'] ?? now(),
            'ends_at' => $data['ends_at'],
        ]);

        $this->log($request, 'deal.flash.scheduled', $item, [
            'flash_price' => $data['flash_price'],
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'],
        ]);

        return response()->json(['message' => 'Flash sale scheduled', 'data' => $item->fresh()]);
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        $item = NeedItem::find($id);
        if (! $item) {
            return response()->json(['message' => 'Deal not found'], 404);
        }

        $item->update([
            'deal_type' => NeedItem::DEAL_STANDARD,
            'flash_price' => null,
            'starts_at' => null,
            'ends_at' => null,
        ]);

        $this->log($request, 'deal.flash.cancelled', $item, []);

        return response()->json(['message' => 'Flash sale cancelled', 'data' => $item->fresh()]);
    }

    /** @param array<string, mixed> $values */
    private function log(Request $request, string $action, NeedItem $item, array $values): void
    {
        try {
            $this->audit->log([
                'action' => $action,
                'entity_type' => 'need_item',
                'entity_id' => $item->id,
                'performed_by' => $request->user()->id,
                'new_values' => $values,
            ]);
        } catch (\Throwable) {
            // Audit is best-effort; it must never fail a merchandising change.
        }
    }
}
