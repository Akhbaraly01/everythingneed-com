<?php

namespace Tests\Feature\Admin;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * ADMIN-001: domain CRUD breadth. Every domain the master requirements name
 * must expose real registered routes with a read surface and a write surface
 * (or the lifecycle's own action routes: moderate, approve, refund...).
 * Discovery is done against the live route registry, so an unregistered or
 * renamed surface fails here. Healthcare centers exist as read-only reference
 * data (api/health/centers) with no write surface, so they are not part of
 * the CRUD domain map. Route gates themselves are covered by
 * AuthorizationCoverageTest.
 */
class AdminDomainCrudCoverageTest extends TestCase
{
    /** domain => [read prefix, write prefix]. */
    private const DOMAIN_MAP = [
        'categories' => ['api/categories', 'api/categories'],
        'products' => ['api/admin/products', 'api/admin/products'],
        'services' => ['api/admin/services', 'api/admin/services'],
        'providers' => ['api/admin/needs/providers', 'api/admin/needs/providers'],
        'courses' => ['api/admin/courses', 'api/admin/courses'],
        // Schedules are provider-owned: the public calendar reads, the owner
        // (or admin) writes - object scoping is pinned in ObjectLevelAuthzProbeTest.
        'schedules' => ['api/doctors/{id}/availability', 'api/doctors/{id}/availability'],
        'home' => ['api/admin/home-sections', 'api/admin/home-sections'],
        'promotions' => ['api/admin/deals', 'api/admin/deals'],
        'bookings' => ['api/admin/services-bookings', 'api/admin/services-bookings'],
        'orders' => ['api/admin/orders', 'api/admin/orders'],
        'moderation' => ['api/admin/needs/listings', 'api/admin/needs/listings'],
        'refunds' => ['api/admin/refunds', 'api/admin/refunds'],
        'config' => ['api/admin/settings', 'api/admin/settings'],
    ];

    private const MUTATING = ['POST', 'PUT', 'PATCH', 'DELETE'];

    public function test_every_required_domain_exposes_read_and_write_routes(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())->map(fn ($route) => [
            'methods' => $route->methods(),
            'uri' => $route->uri(),
        ]);

        foreach (self::DOMAIN_MAP as $domain => [$read, $write]) {
            $hasRead = $routes->contains(fn (array $route) => str_starts_with($route['uri'], $read)
                && in_array('GET', $route['methods'], true));
            $hasWrite = $routes->contains(fn (array $route) => str_starts_with($route['uri'], $write)
                && array_intersect(self::MUTATING, $route['methods']));

            $this->assertTrue($hasRead, "ADMIN-001: '{$domain}' has no registered GET route under '{$read}'");
            $this->assertTrue($hasWrite, "ADMIN-001: '{$domain}' has no registered write route under '{$write}'");
        }
    }
}
