<?php

namespace Tests\Feature\Security;

use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Route;
use Modules\Admin\Policies\AdminPolicy;
use Tests\TestCase;

/**
 * W8 (S-03): authorization coverage sweep pinned as a test.
 *
 * Rules:
 *  1. Every mutating (POST/PUT/PATCH/DELETE) route under api/admin is
 *     gated by role / permission / can (Gate) middleware.
 *  2. Every other mutating api route is authenticated, except a strict
 *     allowlist of intentionally public endpoints (auth flows, payment
 *     webhooks, newsletter, throttled AI assistant).
 *  3. Guest hits on a role-gated admin route answer 401 (no silent pass).
 *  4. (ADMIN-001A) Every admin READ route — api/admin GET/HEAD and the
 *     server-rendered /admin console pages — carries an authorization
 *     gate too (the console shell's admin.access counts as one).
 *  5. (ADMIN-001A) Every permission token referenced by any route gate
 *     exists in PermissionSeeder::CATALOG — a typo'd or retired token
 *     would silently never be grantable.
 *  6. (ADMIN-001A) Every `can:` ability used on an admin route resolves
 *     to an AdminPolicy method, and that method (bar the documented
 *     viewDashboard exemption) delegates to catalog permissions only —
 *     so the can:-gated bucket is permission-enforced, not a bypass.
 */
class AuthorizationCoverageTest extends TestCase
{
    private const MUTATING = ['POST', 'PUT', 'PATCH', 'DELETE'];

    /** Intentionally public mutating endpoints (uri patterns, {param} wildcards). */
    private const PUBLIC_ALLOWLIST = [
        'api/auth/*',
        'api/newsletter/subscribe',
        'api/webhooks/*',
        'api/ai/chat',
        // Guest suspension appeals: throttled 3/min, validated, generic
        // response (never discloses account existence).
        'api/appeals',
        // Public CMS form submissions (spec 106): throttled 10/min,
        // validated against the published form's schema - guests submit
        // lead/contact forms straight from rendered pages.
        'api/forms/*/submit',
        // Whole-page translation proxy: throttled, no provider credentials
        // exposed, and it only echoes translated text back.
        'api/i18n/auto-translate',
        // Search by photo: the shopper's picture is described by the vision
        // model server-side (throttled 10/min, the key never leaves the
        // server, the photo is never stored) and the description drives the
        // ordinary product search.
        'api/search/image',
        // Transport price estimate: a side-effect-free calculation of what
        // a transport booking would cost (throttled, writes nothing). It
        // lets a visitor see a price before they sign in.
        'api/transport/quote',
        // Reverse-geocode a browser coordinate: read-only lookup against the
        // configured geo provider (throttled 30/min, writes nothing, exposes
        // no provider key). Used by location pickers before sign-in.
        'api/geo/real',
        // Flight "Manage Booking" for guests who booked without an account:
        // requires BOTH a valid PNR and the booking contact email, returns a
        // generic 404 on mismatch, writes nothing, and is rate limited
        // (throttle:10,1) to make PNR/email enumeration impractical.
        // Deliberately public by product design, not an auth bypass.
        'api/flight-services/manage/lookup',
        // Product view tracking ping: fire-and-forget for anonymous shoppers
        // (guests counted by session fingerprint). Writes only analytics
        // counters, never order/PII data; always throttled by the global +
        // mutation rate limits. Deliberately public by product design.
        'api/products/*/view',
    ];

    private function isMutating($route): bool
    {
        foreach ($route->methods() as $method) {
            if (in_array($method, self::MUTATING, true)) {
                return true;
            }
        }

        return false;
    }

    private function middlewareOf($route): string
    {
        return implode(',', $route->gatherMiddleware());
    }

    private function isAuthorized(string $middleware): bool
    {
        return preg_match('/role:|permission:|can:|admin\.access|EnsureUserHasRole|EnsureUserHasPermission|EnsureAdminConsoleAccess|Authorize/i', $middleware) === 1;
    }

    private function isPublic(string $uri): bool
    {
        foreach (self::PUBLIC_ALLOWLIST as $pattern) {
            $regex = '#^'.str_replace('\*', '.*', preg_quote($pattern, '#')).'$#';
            if (preg_match($regex, $uri) === 1) {
                return true;
            }
        }

        return false;
    }

    public function test_admin_mutating_routes_all_have_authorization_gates(): void
    {
        $offenders = [];
        foreach (Route::getRoutes() as $route) {
            if (!$this->isMutating($route)) {
                continue;
            }
            $uri = $route->uri();
            if (!str_starts_with($uri, 'api/admin/')) {
                continue;
            }
            if (!$this->isAuthorized($this->middlewareOf($route))) {
                $offenders[] = $route->methods()[0].' '.$uri;
            }
        }

        $this->assertSame([], $offenders, 'Admin mutating routes without role/permission gate: '.implode(', ', $offenders));
    }

    public function test_user_plane_mutating_routes_are_authenticated_or_allowlisted(): void
    {
        $offenders = [];
        foreach (Route::getRoutes() as $route) {
            if (!$this->isMutating($route)) {
                continue;
            }
            $uri = $route->uri();
            if (!str_starts_with($uri, 'api/') || str_starts_with($uri, 'api/admin/')) {
                continue;
            }
            $middleware = $this->middlewareOf($route);
            $authenticated = preg_match('/auth:|Authenticate|EnsureUserHasRole|EnsureUserHasPermission/i', $middleware) === 1
                || $this->isAuthorized($middleware);
            if ($authenticated || $this->isPublic($uri)) {
                continue;
            }
            $offenders[] = $route->methods()[0].' '.$uri;
        }

        $this->assertSame([], $offenders, 'Mutating api routes neither authenticated nor allowlisted: '.implode(', ', $offenders));
    }

    public function test_guest_hits_on_role_gated_admin_routes_answer_401(): void
    {
        // EnsureUserHasRole routes are not behind auth:sanctum, but the
        // middleware itself must 401 guests rather than pass through.
        $this->postJson('/api/admin/hotels', [])
            ->assertStatus(401);

        $this->putJson('/api/admin/jobs/some-id', [])
            ->assertStatus(401);
    }

    /** ADMIN-001A rule 4a: every admin READ route (api/admin GET/HEAD) is gated. */
    public function test_admin_read_routes_all_have_authorization_gates(): void
    {
        $offenders = [];
        foreach (Route::getRoutes() as $route) {
            if (array_intersect(['GET', 'HEAD'], $route->methods()) === []) {
                continue;
            }
            $uri = $route->uri();
            if (! str_starts_with($uri, 'api/admin/') && $uri !== 'api/admin') {
                continue;
            }
            if (! $this->isAuthorized($this->middlewareOf($route))) {
                $offenders[] = 'GET '.$uri;
            }
        }

        $this->assertSame([], $offenders, 'Admin read routes without authorization gate: '.implode(', ', $offenders));
    }

    /** ADMIN-001A rule 4b: every server-rendered /admin console page is gated. */
    public function test_web_admin_pages_all_have_authorization_gates(): void
    {
        $offenders = [];
        foreach (Route::getRoutes() as $route) {
            if (array_intersect(['GET', 'HEAD'], $route->methods()) === []) {
                continue;
            }
            $uri = $route->uri();
            if ($uri !== 'admin' && ! str_starts_with($uri, 'admin/')) {
                continue;
            }
            if (! $this->isAuthorized($this->middlewareOf($route))) {
                $offenders[] = 'GET '.$uri;
            }
        }

        $this->assertSame([], $offenders, 'Web admin pages without authorization gate: '.implode(', ', $offenders));
    }

    /**
     * ADMIN-001A rule 5: every permission token a route gate references
     * exists in PermissionSeeder::CATALOG. A typo'd or retired token
     * fails closed (ungrantable) yet reads as "gated" to every sweep —
     * so it must be pinned in the opposite direction of
     * ConsoleNavPermissionTest (nav → catalog): routes → catalog.
     */
    public function test_route_permission_tokens_exist_in_the_catalog(): void
    {
        $catalog = PermissionSeeder::CATALOG;
        $offenders = [];

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            foreach ($route->gatherMiddleware() as $middleware) {
                if (! is_string($middleware) || ! str_contains($middleware, 'permission:')) {
                    continue;
                }
                $params = substr($middleware, strpos($middleware, 'permission:') + strlen('permission:'));
                foreach (explode(',', $params) as $requirement) {
                    foreach (explode('&', $requirement) as $token) {
                        $token = trim($token);
                        if ($token === '') {
                            continue; // Empty tokens fail closed in the middleware itself.
                        }
                        if (str_ends_with($token, '.*')) {
                            $prefix = substr($token, 0, -2);
                            if (! collect($catalog)->contains(fn (string $c): bool => str_starts_with($c, $prefix))) {
                                $offenders[] = $token.' ('.$route->methods()[0].' '.$uri.')';
                            }

                            continue;
                        }
                        if (! in_array($token, $catalog, true)) {
                            $offenders[] = $token.' ('.$route->methods()[0].' '.$uri.')';
                        }
                    }
                }
            }
        }

        $this->assertNotEmpty($catalog, 'Catalog must not be empty for this sweep to mean anything.');
        $this->assertSame([], $offenders, 'Route gates referencing unknown permission tokens: '.implode(', ', $offenders));
    }

    /**
     * ADMIN-001A rule 6: the can:-gated admin bucket (CMS, settings,
     * analytics, audit, support, users/roles reads) is not a bypass —
     * every ability resolves to an AdminPolicy method whose body
     * delegates to catalog permissions (viewDashboard keeps its
     * documented role-list exemption: no quoted permission tokens).
     */
    public function test_admin_gate_abilities_resolve_to_catalog_permissions(): void
    {
        $abilities = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! str_starts_with($uri, 'api/admin/') && $uri !== 'api/admin'
                && $uri !== 'admin' && ! str_starts_with($uri, 'admin/')) {
                continue;
            }
            foreach ($route->gatherMiddleware() as $middleware) {
                if (! is_string($middleware)) {
                    continue;
                }
                if (str_starts_with($middleware, 'can:')) {
                    $abilities[] = substr($middleware, strlen('can:'));
                } elseif (preg_match('/Authorize:([A-Za-z0-9_]+)$/', $middleware, $hit) === 1) {
                    $abilities[] = $hit[1];
                }
            }
        }
        $abilities = array_values(array_unique($abilities));

        $this->assertNotEmpty($abilities, 'Expected at least one can: ability on the admin surface.');

        $source = file_get_contents((new \ReflectionClass(AdminPolicy::class))->getFileName());

        foreach ($abilities as $ability) {
            $this->assertTrue(
                method_exists(AdminPolicy::class, $ability),
                "Route ability {$ability} has no AdminPolicy method — the Gate would fail closed and the route would be unreachable.",
            );

            if ($ability === 'viewDashboard') {
                continue; // Documented exemption: console role list, mirrored by config.
            }

            $matched = preg_match('/function\s+'.preg_quote($ability, '/').'\b(.*?)\n    \}/s', (string) $source, $body);
            $this->assertSame(1, $matched, "Could not extract AdminPolicy::{$ability} body for token validation.");
            $bodyText = $body[1];

            preg_match_all("/'([^']+)'/", $bodyText, $tokens);
            $this->assertNotEmpty($tokens[1], "AdminPolicy::{$ability} delegates to no permission — gate would be a blanket allow.");

            foreach ($tokens[1] as $token) {
                $this->assertContains(
                    $token,
                    PermissionSeeder::CATALOG,
                    "AdminPolicy::{$ability} references token {$token} that is not in the catalog — stored-but-unenforced gate.",
                );
            }
        }
    }
}
