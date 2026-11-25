<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Admin\Entities\HomePageSection;
use Modules\Admin\Entities\HomeQuickLink;
use Modules\BuildingServices\Entities\ServiceWorker;
use Modules\Categories\Entities\Category;
use Modules\Checkout\Entities\Cart;
use Modules\Food\Entities\Restaurant;
use Modules\Healthcare\Entities\Doctor;
use Modules\Hotels\Entities\Hotel;
use Modules\Jobs\Entities\JobPost;
use Modules\Learn\Entities\Course;
use Modules\Needs\Entities\NeedItem;
use Modules\Needs\Entities\TaskPost;
use Modules\Products\Entities\Product;
use Modules\Products\Services\TrendingService;
use Modules\RealEstate\Entities\Property;
use Modules\Rides\Entities\Flight;
use Modules\Vendors\Entities\Vendor;

class HomePageController extends Controller
{
    /**
     * `/` (spec S8): guests and marketplace customers land on Home;
     * console roles (admin/vendor/provider) keep their role landing.
     */
    public function root(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $landing = app(\Core\Services\Contracts\WorkspaceResolverInterface::class)->landingPath($user);
            $defaultLanding = (string) config('workspace.default_landing', '/dashboard');

            if ($landing !== $defaultLanding) {
                return redirect()->to($landing);
            }
        }

        return Inertia::render('Home/Index', $this->marketplaceData());
    }

    public function index(Request $request): Response
    {
        return Inertia::render('Home/Index', $this->marketplaceData());
    }

    /**
     * Home feed continuation (page 2+). Same card shape as the first paint so
     * InfiniteProductFeed can append without an adapter. Public - the storefront
     * feed is guest-accessible; only active, approved products are ever served.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function feed(Request $request): \Illuminate\Http\JsonResponse
    {
        $perPage = max(4, min(100, (int) $request->query('per_page', $this->productsPerBatch())));
        $page = max(1, (int) $request->query('page', 1));

        $products = Product::with('vendor:id,store_name')
            ->where('is_active', true)
            ->whereNotNull('approved_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page)
            ->withQueryString()
            ->through(fn (Product $product) => $this->homeProduct($product));

        return response()->json([
            'data' => $products->items(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    /**
     * Uniform homepage product card payload (shared by first paint and feed).
     *
     * @return array<string, mixed>
     */
    private function homeProduct(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'price' => (float) $product->price,
            'originalPrice' => $product->compare_price !== null ? (float) $product->compare_price : null,
            'rating' => $product->rating !== null ? (float) $product->rating : null,
            'image' => $product->image_url ?? ($product->images[0] ?? null),
            'category' => $product->category,
            'vendor' => $product->vendor->store_name ?? null,
            'type' => 'product',
            'link' => "/products/{$product->id}",
        ];
    }

    public function dashboard(Request $request): Response
    {
        return Inertia::render('Dashboard', $this->marketplaceData());
    }

    /**
     * Shared marketplace payload: products, per-type spotlight cards with
     * explicit links, categories, cross-section experts, cart count, and
     * the Home sections payload (spec S8 sections 4/11-24).
     */
    private function marketplaceData(): array
    {
        // Home rebuild: first paint carries one batch (Super Admin owns the
        // size via home.products_per_batch); InfiniteProductFeed continues
        // from page 2 through /api/home/feed with the same per-page size so
        // continuation pages never duplicate the first paint.
        $perBatch = $this->productsPerBatch();

        $products = Product::with('vendor:id,store_name')
            ->where('is_active', true)
            ->whereNotNull('approved_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perBatch)
            ->withQueryString()
            ->through(fn (Product $product) => $this->homeProduct($product));

        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'icon']);

        return [
            'products' => $products,
            'productsPerBatch' => $perBatch,
            'homeSections' => $this->homeSections(),
            'categories' => $categories,
            // Phase 16 / G8+G17: admin-owned icon row and side-banner slots.
            // Empty lists mean "not configured" and the React components fall
            // back to their compiled defaults; nothing is fabricated.
            'quickLinks' => $this->quickLinks(),
            'sideBanners' => $this->sideBanners(),
            // G3: server-computed trending (views + cart adds + orders over
            // a rolling 7-day window). Falls back to highest-rated when no
            // engagement data exists yet. Never a client-side shuffle.
            'trending' => $this->trendingProducts(),
            // G2: server-backed recently viewed for authed users. Guests
            // still get the localStorage trail via the frontend hook; the
            // server trail syncs once they log in.
            'recentlyViewed' => $this->recentlyViewedProducts(),
            'learning' => $this->learningCards(),
            'healthcareCards' => $this->healthcareCards(),
            'topExperts' => $this->topExperts(),
            'cartCount' => $this->cartCount(),
            // Complete per-vertical payload: a rail is hidden when its real
            // row set is empty; nothing is fabricated.
            'sections' => $this->sections(),
            // Spec 88/17: crawlable head data (honest vertical list only).
            'seo' => [
                'title' => 'EverythingNeed — Products, Services, Learning & Healthcare',
                'description' => 'Discover products, book services, learn new skills, and find healthcare providers on EverythingNeed.',
                'canonical' => url('/'),
                'robots' => 'index,follow',
            ],
        ];
    }

    /**
     * Storefront batch size (Super Admin setting, default 48). Missing table
     * or value (fresh install before seeding) falls back to the default.
     */
    private function productsPerBatch(): int
    {
        try {
            $value = Cache::remember('home_products_per_batch', 300, function () {
                return DB::table('system_settings')
                    ->where('key', 'home.products_per_batch')
                    ->value('value');
            });

            // Default to 48 so the homepage shows a rich grid of products
            // immediately (~100 across the first two batches), with "See More"
            // loading additional pages via InfiniteProductFeed.
            $size = (int) ($value ?? 48);

            return max(4, min(100, $size));
        } catch (\Throwable) {
            return 48;
        }
    }

    /**
     * Admin-ordered, active-only Home builder sections (Home rebuild).
     * Unknown slugs are passed through — the frontend skips slugs it cannot
     * resolve, so custom sections never fabricate content. Always a list.
     *
     * @return list<array<string, mixed>>
     */
    private function homeSections(): array
    {
        try {
            return HomePageSection::active()->ordered()->get()
                ->map(fn (HomePageSection $section) => [
                    'id' => $section->id,
                    'name' => $section->name,
                    'slug' => $section->slug,
                    'is_active' => (bool) $section->is_active,
                    'order' => (int) $section->order,
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * G8: homepage quick-link icons are admin-owned rows. Missing table
     * (fresh install mid-migration) or an empty configuration returns an
     * empty list so the React grid falls back to the vertical catalogue.
     *
     * @return list<array<string, mixed>>
     */
    private function quickLinks(): array
    {
        try {
            return HomeQuickLink::active()->ordered()->limit(12)->get()
                ->map(fn (HomeQuickLink $link) => [
                    'slug' => $link->slug,
                    'title' => $link->title,
                    'icon' => $link->icon,
                    'gradient' => $link->gradient,
                    'href' => $link->href,
                ])->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * G17: the two side-banner slots next to Trending are CMS rows, subject
     * to the same published/active/schedule rules as the hero carousel.
     *
     * @return list<array<string, mixed>>
     */
    private function sideBanners(): array
    {
        try {
            $now = now();

            return DB::table('cms_banners')
                ->whereIn('position', ['side_top', 'side_bottom'])
                ->where('is_active', true)
                ->where('status', 'published')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
                ->orderBy('position')
                ->orderBy('sort_order')
                ->limit(8)
                ->get([
                    'title', 'subtitle', 'cta_label', 'link_url', 'position',
                    'gradient', 'icon', 'alt_text', 'image_url',
                ])
                ->map(fn ($row) => [
                    'title' => (string) $row->title,
                    'subtitle' => (string) ($row->subtitle ?? ''),
                    'cta' => (string) ($row->cta_label ?? ''),
                    'link' => (string) ($row->link_url ?? '/products'),
                    'position' => (string) $row->position,
                    'gradient' => (string) ($row->gradient ?? ''),
                    'icon' => (string) ($row->icon ?? 'sparkles'),
                    'alt_text' => (string) ($row->alt_text ?? $row->title),
                    'image_url' => $row->image_url,
                ])->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * G9: only genuinely time-limited, currently-open sales appear. The
     * countdown end is an absolute ISO-8601 timestamp so the browser does
     * not depend on the server's timezone or a relative "hours left" value.
     *
     * @return list<array<string, mixed>>
     */
    private function flashDeals(): array
    {
        try {
            return NeedItem::liveFlashSales()
                ->orderBy('ends_at')
                ->limit(6)
                ->get()
                ->map(fn (NeedItem $deal) => [
                    'id' => $deal->id,
                    'title' => $deal->name,
                    'subtitle' => \Illuminate\Support\Str::limit((string) $deal->description, 80),
                    'image' => $deal->image_url,
                    'url' => "/deals/{$deal->id}",
                    'badge' => 'Flash Sale',
                    'price' => (float) ($deal->flash_price ?? $deal->price),
                    'originalPrice' => (float) $deal->price,
                    'rating' => null,
                    'endsAt' => $deal->ends_at?->toIso8601String(),
                ])->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * G3: real trending from the TrendingService. Cached for 5 minutes so
     * the homepage doesn't recompute the aggregate on every visit.
     */
    private function trendingProducts(): array
    {
        try {
            return Cache::remember('home_trending', 300, function (): array {
                return app(TrendingService::class)->homepageTrending(8);
            });
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * G2: server-backed recently viewed for authed users. Returns an empty
     * list for guests (the frontend hook still serves them from localStorage).
     */
    private function recentlyViewedProducts(): array
    {
        $userId = Auth::id();

        if ($userId === null) {
            return [];
        }

        try {
            return app(TrendingService::class)->recentViews($userId, null, 10);
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Home vertical sections payload (spec S8). Every key is always
     * present; a section with no real rows carries an empty list and the
     * frontend hides it - never fabricates placeholder content.
     *
     * Sections 1-3 (header/search/hero), 5-7 (promos), 8-9 (categories),
     * 10 (submit need), 14 (healthcare), 15 (experts), 23 (learn), 25
     * (discovery) are rendered from layout components, shared props or
     * uiTexts, so they need no payload here.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    private function sections(): array
    {
        return [
            'flashDeals' => $this->flashDeals(),
            'dailyDeals' => $this->dailyDeals(),
            'featured' => $this->featuredProducts(),
            'deals' => $this->dealCards(),
            'services' => $this->serviceCards(),
            'jobs' => $this->jobCards(),
            'hotels' => $this->hotelCards(),
            'transportation' => $this->flightCards(),
            'food' => $this->restaurantCards(),
            'agriculture' => $this->agricultureCards(),
            'realEstate' => $this->propertyCards(),
            'buildingServices' => $this->workerCards(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function dailyDeals(): array
    {
        try {
            return Product::where('is_active', true)
                ->whereNotNull('approved_at')
                ->whereNotNull('compare_price')
                ->whereColumn('compare_price', '>', 'price')
                ->orderByDesc('created_at')
                ->limit(6)
                ->get()
                ->map(fn (Product $product) => $this->productCard($product, 'Deal'))
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function featuredProducts(): array
    {
        try {
            // G5: the Super Admin's `products.featured` toggle is decisive.
            // Pinned products always lead the rail; rating/created_at only
            // break ties, and remaining slots are filled with top-rated rows
            // so the rail never looks thin when nothing has been pinned.
            return Product::where('is_active', true)
                ->whereNotNull('approved_at')
                ->orderByDesc('featured')
                ->orderByRaw('COALESCE(rating, 0) DESC')
                ->orderByDesc('created_at')
                ->limit(6)
                ->get()
                ->map(fn (Product $product) => $this->productCard(
                    $product,
                    (bool) $product->featured ? 'Featured' : null,
                ))
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function dealCards(): array
    {
        try {
            return NeedItem::where('is_available', true)
                ->where('status', 'published')
                // G9: an expired flash-sale window must not keep promoting
                // the deal in the evergreen rail either.
                ->where(function ($q) {
                    $q->where('deal_type', '!=', NeedItem::DEAL_FLASH)
                        ->orWhereNull('ends_at')
                        ->orWhere('ends_at', '>=', now());
                })
                ->orderByDesc('created_at')
                ->limit(6)
                ->get()
                ->map(fn (NeedItem $deal) => [
                    'id' => $deal->id,
                    'title' => $deal->name,
                    'subtitle' => \Illuminate\Support\Str::limit((string) $deal->description, 80),
                    'image' => $deal->image_url,
                    'url' => "/deals/{$deal->id}",
                    'badge' => 'Deal',
                    'price' => $deal->price !== null ? (float) $deal->price : null,
                    'rating' => null,
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Bookable service definitions (spec 100) lead the Services rail, topped
     * up with open task/gig posts so the section never looks thin when only a
     * few services are live. Real rows only - never placeholder content.
     *
     * @return list<array<string, mixed>>
     */
    private function serviceCards(): array
    {
        $cards = [];

        try {
            $definitions = \Modules\Services\Entities\ServiceDefinition::where('status', 'active')
                ->orderByDesc('created_at')
                ->limit(6)
                ->get();

            foreach ($definitions as $service) {
                $cards[] = [
                    'id' => $service->id,
                    'title' => $service->name,
                    'subtitle' => trim(
                        ($service->category ?? '') .
                        ($service->location !== null ? ' · ' . $service->location : '')
                    ),
                    'image' => $service->image_url,
                    'url' => "/services/{$service->id}",
                    'badge' => $service->requires_booking ? 'Bookable' : 'Service',
                    'price' => $service->base_price !== null ? (float) $service->base_price : null,
                    'rating' => null,
                ];
            }
        } catch (\Throwable) {
            // table may be missing on a fresh install
        }

        // Top up with open tasks so the rail reflects the real Tasks vertical.
        if (count($cards) < 6) {
            try {
                $tasks = TaskPost::where('status', TaskPost::STATUS_OPEN)
                    ->orderByDesc('created_at')
                    ->limit(6 - count($cards))
                    ->get();

                foreach ($tasks as $task) {
                    $cards[] = [
                        'id' => $task->id,
                        'title' => $task->title,
                        'subtitle' => \Illuminate\Support\Str::limit((string) $task->description, 80),
                        'image' => null,
                        'url' => "/tasks/{$task->id}",
                        'badge' => 'Task',
                        'price' => $task->budget !== null ? (float) $task->budget : null,
                        'rating' => null,
                    ];
                }
            } catch (\Throwable) {
            }
        }

        return $cards;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function jobCards(): array
    {
        try {
            return JobPost::where('is_active', true)
                ->orderByDesc('created_at')
                ->limit(6)
                ->get()
                ->map(fn (JobPost $job) => [
                    'id' => $job->id,
                    'title' => $job->title,
                    'subtitle' => trim(($job->company ?? '') . ($job->location !== null ? ' · ' . $job->location : '')),
                    'image' => null,
                    'url' => "/jobs/{$job->id}",
                    'badge' => $job->job_type,
                    'price' => null,
                    'rating' => null,
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function hotelCards(): array
    {
        try {
            return Hotel::where('is_active', true)
                ->orderByDesc('created_at')
                ->limit(6)
                ->get()
                ->map(fn (Hotel $hotel) => [
                    'id' => $hotel->id,
                    'title' => $hotel->name,
                    'subtitle' => $hotel->city,
                    'image' => $hotel->image_url,
                    'url' => "/hotels/{$hotel->id}",
                    'badge' => $hotel->star_rating !== null ? "{$hotel->star_rating}-star" : null,
                    'price' => null,
                    'rating' => null,
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function flightCards(): array
    {
        try {
            return Flight::where('is_active', true)
                ->orderByDesc('departure_time')
                ->limit(6)
                ->get()
                ->map(fn (Flight $flight) => [
                    'id' => $flight->id,
                    'title' => $flight->airline,
                    'subtitle' => trim($flight->origin_code . ' → ' . $flight->destination_code),
                    'image' => null,
                    'url' => "/flights/{$flight->id}",
                    'badge' => $flight->flight_number,
                    'price' => $flight->price !== null ? (float) $flight->price : null,
                    'rating' => null,
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function restaurantCards(): array
    {
        try {
            return Restaurant::where('is_active', true)
                ->orderByDesc('created_at')
                ->limit(6)
                ->get()
                ->map(fn (Restaurant $restaurant) => [
                    'id' => $restaurant->id,
                    'title' => $restaurant->name,
                    'subtitle' => $restaurant->cuisine_type,
                    'image' => $restaurant->image_url,
                    'url' => "/food/{$restaurant->id}",
                    'badge' => null,
                    'price' => null,
                    'rating' => $restaurant->rating !== null ? (float) $restaurant->rating : null,
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function agricultureCards(): array
    {
        try {
            return Product::where('is_active', true)
                ->whereNotNull('approved_at')
                ->where('category', 'ilike', '%agric%')
                ->orderByDesc('created_at')
                ->limit(6)
                ->get()
                ->map(fn (Product $product) => $this->productCard($product, 'Agriculture'))
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function propertyCards(): array
    {
        try {
            return Property::where('is_active', true)
                ->orderByDesc('created_at')
                ->limit(6)
                ->get()
                ->map(fn (Property $property) => [
                    'id' => $property->id,
                    'title' => $property->title,
                    'subtitle' => trim(
                        ($property->property_type ?? '') .
                        ($property->city !== null ? ' · ' . $property->city : '')
                    ),
                    'image' => $property->featured_image ?? $property->image_url ?? ($property->images[0] ?? null),
                    'url' => "/properties/{$property->id}",
                    'badge' => null,
                    'price' => $property->price !== null ? (float) $property->price : null,
                    'rating' => null,
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function workerCards(): array
    {
        try {
            return ServiceWorker::where('is_available', true)
                ->orderByDesc('rating')
                ->limit(6)
                ->get()
                ->map(fn (ServiceWorker $worker) => [
                    'id' => $worker->id,
                    'title' => $worker->full_name,
                    'subtitle' => $worker->worker_type,
                    'image' => $worker->avatar_url,
                    'url' => "/building-services/workers/{$worker->id}",
                    'badge' => 'Hourly',
                    'price' => $worker->hourly_rate !== null ? (float) $worker->hourly_rate : null,
                    'rating' => $worker->rating !== null ? (float) $worker->rating : null,
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Uniform section card for marketplace products.
     *
     * @return array<string, mixed>
     */
    private function productCard(Product $product, ?string $badge = null): array
    {
        return [
            'id' => $product->id,
            'title' => $product->name,
            'subtitle' => $product->category,
            'image' => $product->image_url ?? ($product->images[0] ?? null),
            'url' => "/products/{$product->id}",
            'badge' => $badge,
            'price' => (float) $product->price,
            'rating' => $product->rating !== null ? (float) $product->rating : null,
        ];
    }

    /**
     * Latest courses mapped to marketplace card shape.
     *
     * @return array<int, array<string, mixed>>
     */
    private function learningCards(): array
    {
        try {
            return Course::published()
                ->orderByDesc('created_at')
                ->limit(4)
                ->get()
                ->map(fn (Course $course) => [
                    'id' => $course->id,
                    'name' => $course->title,
                    'price' => (float) $course->price,
                    'originalPrice' => null,
                    'rating' => $course->rating !== null ? (float) $course->rating : null,
                    'image' => $course->thumbnail_url,
                    'category' => $course->category,
                    'vendor' => $course->instructor_name,
                    'type' => 'learning',
                    'badge' => 'Learning',
                    'link' => "/learn/{$course->id}",
                ])->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Healthcare spotlight: available doctors plus live community aid
     * requests (spec H-C) so the health vertical surfaces the Aid surface
     * from home. Real rows only.
     *
     * @return array<int, array<string, mixed>>
     */
    private function healthcareCards(): array
    {
        $cards = [];

        try {
            $doctors = Doctor::where('is_available', true)
                ->orderByDesc('rating')
                ->limit(3)
                ->get();

            foreach ($doctors as $doctor) {
                $cards[] = [
                    'id' => $doctor->id,
                    'name' => $doctor->full_name,
                    'price' => (float) $doctor->consultation_fee,
                    'originalPrice' => null,
                    'rating' => $doctor->rating !== null ? (float) $doctor->rating : null,
                    'image' => $doctor->avatar_url,
                    'category' => $doctor->specialization,
                    'vendor' => null,
                    'type' => 'healthcare',
                    'badge' => 'Doctor',
                    'link' => "/healthcare/doctors/{$doctor->id}/book",
                ];
            }
        } catch (\Throwable) {
        }

        // Live community aid requests (approved + funded only - never pending).
        try {
            $aids = \Modules\Healthcare\Entities\AidRequest::publiclyVisible()
                ->orderByDesc('created_at')
                ->limit(3)
                ->get();

            foreach ($aids as $aid) {
                $raised = (float) $aid->raised_amount;
                $goal = (float) $aid->goal_amount;
                $images = is_array($aid->images) ? $aid->images : [];
                $cards[] = [
                    'id' => $aid->id,
                    'name' => $aid->title,
                    'price' => $goal,
                    'originalPrice' => null,
                    'rating' => null,
                    'image' => is_string($images[0] ?? null) && $images[0] !== '' ? $images[0] : null,
                    'category' => 'Community Aid',
                    'vendor' => null,
                    'type' => 'healthcare',
                    'badge' => $raised >= $goal && $goal > 0 ? 'Funded' : 'Aid',
                    'link' => "/healthcare/aid/{$aid->id}",
                ];
            }
        } catch (\Throwable) {
        }

        return $cards;
    }

    /**
     * Cross-section experts: top doctors, instructors, and vendor.
     *
     * @return array<int, array<string, mixed>>
     */
    private function topExperts(): array
    {
        $experts = [];

        try {
            $doctors = Doctor::where('is_available', true)
                ->orderByDesc('rating')
                ->limit(2)
                ->get(['id', 'full_name', 'specialization', 'rating']);

            foreach ($doctors as $doctor) {
                $experts[] = [
                    'id' => $doctor->id,
                    'name' => $doctor->full_name,
                    'role' => $doctor->specialization ?? 'Health Expert',
                    'source' => 'healthcare',
                    'link' => "/healthcare/doctors/{$doctor->id}/book",
                ];
            }
        } catch (\Throwable) {
            // tables may be missing on a fresh install — fall through to fallback
        }

        try {
            $instructors = Course::query()
                ->whereNotNull('instructor_name')
                ->distinct()
                ->limit(2)
                ->pluck('instructor_name');

            foreach ($instructors as $index => $name) {
                $experts[] = [
                    'id' => "instructor-{$index}",
                    'name' => $name,
                    'role' => 'Learning Expert',
                    'source' => 'learning',
                    'link' => '/learn',
                ];
            }
        } catch (\Throwable) {
        }

        try {
            $vendor = Vendor::orderByDesc('rating')
                ->first(['id', 'store_name', 'category', 'rating']);

            if ($vendor) {
                $experts[] = [
                    'id' => $vendor->id,
                    'name' => $vendor->store_name,
                    'role' => $vendor->category ?? 'Vendor',
                    'source' => 'vendor',
                    'link' => "/vendors/{$vendor->id}",
                ];
            }
        } catch (\Throwable) {
        }

        return $experts;
    }

    private function cartCount(): int
    {
        if (!Auth::check()) {
            return 0;
        }

        $cart = Cart::with('items')->where('user_id', Auth::id())->first();

        if (!$cart) {
            return 0;
        }

        return (int) $cart->items->sum('quantity');
    }
}
