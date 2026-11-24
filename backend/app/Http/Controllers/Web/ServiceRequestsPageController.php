<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\BuildingServices\Entities\BuildingServiceBooking;
use Modules\BuildingServices\Entities\ServiceWorker;
use Modules\BuildingServices\Http\Resources\BuildingServiceBookingResource;
use Modules\BuildingServices\Http\Resources\ServiceWorkerResource;
use Modules\Needs\Entities\NeedRequest;
use Modules\Products\Entities\Product;

class ServiceRequestsPageController extends Controller
{
    /**
     * Unified "My requests" board across Deals / Needs verticals.
     */
    public function requests(Request $request): Response
    {
        $requests = NeedRequest::with(['offers', 'category:id,name'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate(12);

        $requests->getCollection()->transform(function ($r) {
            // Attach category fallback name if the pivot is missing
            $r->category_name = $r->category?->name ?? 'General request';

            return $r;
        });

        return Inertia::render('requests/Index', [
            'requests' => $requests,
        ]);
    }

    public function agriculture(Request $request): Response
    {
        $query = Product::query()
            ->where('is_active', true)
            ->where('category', 'ilike', '%agric%')
            ->with('vendor:id,store_name,rating');

        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'ilike', "%{$q}%")
                    ->orWhere('description', 'ilike', "%{$q}%");
            });
        }

        $products = $query->orderByDesc('created_at')->paginate(12)->withQueryString();

        return Inertia::render('agriculture/Index', [
            'products' => $products,
            'filters' => ['q' => $request->query('q')],
        ]);
    }

    public function buildingServices(Request $request): Response
    {
        $services = ServiceWorker::where('is_available', true)
            ->orderByDesc('rating')
            ->get()
            ->map(fn ($worker) => (new ServiceWorkerResource($worker))->toArray($request))
            ->values();

        $myBookings = $request->user()
            ? BuildingServiceBooking::with('worker')
                ->where('user_id', $request->user()->id)
                ->orderByDesc('created_at')
                ->limit(10)
                ->get()
                ->map(fn ($booking) => (new BuildingServiceBookingResource($booking))->toArray($request))
                ->values()
            : collect();

        return Inertia::render('building-services/Index', [
            'services' => $services,
            'myBookings' => $myBookings,
        ]);
    }

    public function workerJobs(): Response
    {
        return Inertia::render('building-services/WorkerJobs');
    }

    public function workerRegister(): Response
    {
        return Inertia::render('building-services/WorkerRegister');
    }
}
