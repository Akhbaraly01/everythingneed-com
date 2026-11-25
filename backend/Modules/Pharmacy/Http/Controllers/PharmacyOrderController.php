<?php

namespace Modules\Pharmacy\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Orders\Entities\MedicineOrder;
use Modules\Orders\Entities\MedicineOrderItem;
use Modules\Pharmacy\Entities\Medicine;
use Modules\Pharmacy\Entities\Prescription;

/**
 * Pharmacy order endpoints (previously route closures).
 */
class PharmacyOrderController extends Controller
{
    /**
     * Upload a prescription image and open a review order.
     */
    public function storePrescription(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'prescription' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'notes' => 'nullable|string|max:1000',
        ]);

        $path = $request->file('prescription')->store('prescriptions', 'public');

        // A bare upload is an UNVERIFIED request. It is recorded in the real
        // prescriptions table so the admin console can review it, but it must
        // never become an active (Rx-unlocking) prescription on its own.
        $prescription = Prescription::create([
            'code' => 'RX-'.strtoupper(Str::random(8)),
            'patient_id' => $request->user()->id,
            'items' => [],
            'status' => Prescription::STATUS_PENDING_REVIEW,
            'notes' => collect([$validated['notes'] ?? null, 'Uploaded prescription: '.$path])
                ->filter()
                ->implode(' - '),
        ]);

        $order = MedicineOrder::create([
            'user_id' => $request->user()->id,
            'order_number' => 'MED-' . strtoupper(Str::random(8)),
            'delivery_address' => $request->input('delivery_address', 'Address on file'),
            'prescription_url' => $path,
            'prescription_id' => $prescription->id,
            'total_amount' => 0,
            'status' => 'pending',
        ]);

        return response()->json(['data' => $order], 201);
    }

    /**
     * Request medicines as a free-text list, optionally with a photo/PDF.
     *
     * Prices are confirmed by the pharmacy after review, so the order starts
     * at zero. A real prescription row is created so the request appears in
     * the patient's history and in the admin prescriptions console.
     */
    public function storeMedicineRequest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.name' => 'required|string|max:200',
            'items.*.quantity' => 'nullable|integer|min:1|max:100',
            'items.*.dosage' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:1000',
            'delivery_address' => 'nullable|string|max:500',
            'prescription' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $path = $request->hasFile('prescription')
            ? $request->file('prescription')->store('prescriptions', 'public')
            : null;

        $items = collect($validated['items'])
            ->map(fn (array $item): array => array_filter([
                'name' => trim($item['name']),
                'quantity' => (int) ($item['quantity'] ?? 1),
                'dosage' => isset($item['dosage']) ? trim($item['dosage']) : null,
            ], fn ($value) => $value !== null && $value !== ''))
            ->values()
            ->all();

        $prescription = Prescription::create([
            'code' => 'RX-'.strtoupper(Str::random(8)),
            'patient_id' => $request->user()->id,
            'items' => $items,
            'status' => Prescription::STATUS_PENDING_REVIEW,
            'notes' => collect([
                $validated['notes'] ?? null,
                'Medicine request submitted for pharmacist review',
                $path ? 'Attached: '.$path : null,
            ])->filter()->implode(' - '),
        ]);

        $order = MedicineOrder::create([
            'user_id' => $request->user()->id,
            'order_number' => 'MED-'.strtoupper(Str::random(8)),
            'delivery_address' => $validated['delivery_address'] ?? 'Address on file',
            'prescription_url' => $path,
            'prescription_id' => $prescription->id,
            'total_amount' => 0,
            'status' => 'pending',
        ]);

        return response()->json(['data' => $order], 201);
    }

    /**
     * The current user's medicine orders.
     */
    public function orders(Request $request): JsonResponse
    {
        $orders = MedicineOrder::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['data' => $orders]);
    }

    /**
     * A single medicine order (own records only).
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $order = MedicineOrder::where('user_id', $request->user()->id)
            ->with([
                'items.medicine:id,name,strength,dosage_form',
                'prescription:id,code,items,status',
            ])
            ->find($id);

        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        return response()->json(['data' => $order]);
    }

    /**
     * Customer-side cancellation. Pending orders only — once the pharmacy
     * confirms, fulfillment has started and staff must cancel from the
     * console (which also handles the restock). Mirrors the admin guard
     * one step stricter and always restocks the reserved medicine units.
     */
    public function cancel(Request $request, string $id): JsonResponse
    {
        $order = MedicineOrder::with('items')
            ->where('user_id', $request->user()->id)
            ->find($id);

        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        if ($order->status !== MedicineOrder::STATUS_PENDING) {
            return response()->json([
                'message' => "Only pending orders can be cancelled (current: {$order->status}).",
            ], 422);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                \Modules\Pharmacy\Entities\Medicine::where('id', $item->medicine_id)
                    ->increment('stock_quantity', $item->quantity);
            }
            $order->update(['status' => MedicineOrder::STATUS_CANCELLED]);
        });

        return response()->json(['data' => $order->fresh('items')]);
    }

    /**
     * Place a medicine order with line items.
     *
     * Spec 25 + audit: Rx/Controlled medicines require ONE verified (active),
     * unexpired prescription whose items cover every requested drug name.
     * Stock is checked and decremented atomically. OTC medicines stay
     * orderable with no prescription at all.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.medicine_id' => 'required|uuid',
            'items.*.quantity' => 'required|integer|min:1',
            'delivery_address' => 'nullable|string|max:500',
        ]);

        return response()->json([
            'data' => \Illuminate\Support\Facades\DB::transaction(function () use ($request, $validated) {
                $total = 0;
                $lines = [];
                $rxMedicines = [];

                foreach ($validated['items'] as $it) {
                    $medicine = Medicine::where('id', $it['medicine_id'])->lockForUpdate()->first();
                    if (!$medicine) {
                        abort(response()->json(['message' => 'Medicine not found'], 404));
                    }
                    if ($medicine->stock_quantity < (int) $it['quantity']) {
                        abort(response()->json(['message' => "Insufficient stock for {$medicine->name}"], 422));
                    }
                    $total += (float) $medicine->price * (int) $it['quantity'];
                    $lines[] = ['medicine' => $medicine, 'quantity' => (int) $it['quantity']];

                    // Rx and Controlled both derive requires_prescription = true
                    // in the Medicine model. OTC items never enter the gate.
                    if ($medicine->requires_prescription) {
                        $rxMedicines[] = $medicine;
                    }
                }

                if ($rxMedicines !== []) {
                    $covering = Prescription::coveringPrescriptionFor(
                        (string) $request->user()->id,
                        $rxMedicines,
                    );

                    if (!$covering) {
                        abort(response()->json([
                            'message' => 'A verified, unexpired prescription covering all prescription medicines is required',
                            'uncovered' => collect($rxMedicines)->pluck('name')->values()->all(),
                        ], 422));
                    }
                }

                $order = MedicineOrder::create([
                    'user_id' => $request->user()->id,
                    'order_number' => 'MED-' . strtoupper(Str::random(8)),
                    'delivery_address' => $validated['delivery_address'] ?? 'Address on file',
                    'total_amount' => $total,
                    'status' => 'pending',
                ]);

                foreach ($lines as $line) {
                    MedicineOrderItem::create([
                        'order_id' => $order->id,
                        'medicine_id' => $line['medicine']->id,
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['medicine']->price,
                    ]);
                    $line['medicine']->decrement('stock_quantity', $line['quantity']);
                }

                return $order->fresh('items');
            }),
        ], 201);
    }
}
