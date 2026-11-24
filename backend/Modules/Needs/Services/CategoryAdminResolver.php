<?php

namespace Modules\Needs\Services;

use App\Models\UserRole;
use Illuminate\Support\Facades\DB;
use Modules\Needs\Entities\NeedCategory;

/**
 * Resolves the humans responsible for a Needs category.
 *
 * The spec requires that a Request Your Need is seen by "the admin of that
 * category", and that providers can reach that admin by live chat. RBAC
 * already supports category-scoped roles through user_roles.category_id,
 * but nothing surfaced those assignments on the public Needs pages. This
 * resolver is the single source of truth for both the public contact card
 * and the admin assignment console.
 *
 * Resolution order (most specific first):
 *   1. Admins scoped to this category.
 *   2. Admins scoped to any ancestor of this category (a root vertical's
 *      owner covers every vertical underneath it).
 *   3. Platform-level Needs administrators as a guaranteed fallback, so a
 *      brand-new category with no assignment is never a dead end.
 *
 * Only id/name/role are returned. Emails, permissions and phone numbers
 * must never leak through a public endpoint.
 */
class CategoryAdminResolver
{
    /** Roles that may be scoped to an individual category. */
    public const CATEGORY_ROLES = [
        'category_admin',
        'marketplace_admin',
        'needs_admin',
    ];

    /** Roles that cover the whole Needs vertical when category_id is null. */
    public const PLATFORM_ROLES = [
        'needs_admin',
        'marketplace_admin',
        'administrator',
        'super_admin',
        'platform_ops',
    ];

    private const MAX_RESULTS = 4;

    /**
     * @return list<array{id: string, name: string, role: string, role_label: string, scope: string}>
     */
    public function forSlug(?string $slug): array
    {
        $slug = trim((string) $slug);

        if ($slug === '') {
            return $this->platformFallback();
        }

        try {
            $category = NeedCategory::query()->where('slug', $slug)->first();
        } catch (\Throwable) {
            $category = null;
        }

        return $this->forCategory($category);
    }

    /**
     * @return list<array{id: string, name: string, role: string, role_label: string, scope: string}>
     */
    public function forCategory(?NeedCategory $category): array
    {
        $chain = $category ? $this->ancestorChain($category) : [];

        try {
            $assignments = UserRole::query()
                ->whereNull('deleted_at')
                ->whereIn('role', self::CATEGORY_ROLES)
                ->when($chain !== [], fn ($q) => $q->whereIn('category_id', $chain))
                ->when($chain === [], fn ($q) => $q->whereNull('category_id'))
                ->orderByDesc('created_at')
                ->get(['user_id', 'role', 'category_id']);
        } catch (\Throwable) {
            $assignments = collect();
        }

        $found = [];
        foreach ($assignments as $assignment) {
            $userId = (string) $assignment->user_id;
            if (isset($found[$userId])) {
                continue;
            }
            $found[$userId] = [
                'role' => (string) $assignment->role,
                'scope' => $assignment->category_id ? 'category' : 'platform',
                'category_id' => $assignment->category_id ? (string) $assignment->category_id : null,
            ];
        }

        $result = $this->hydrate($found, $chain);

        if ($result === []) {
            return $this->platformFallback();
        }

        return $result;
    }

    /**
     * All category assignments, used by the admin console.
     *
     * @return list<array{user_id: string, name: string, email: string, role: string, category_id: string|null, category_name: string|null}>
     */
    public function allAssignments(): array
    {
        try {
            $rows = DB::table('user_roles')
                ->leftJoin('users', 'users.id', '=', 'user_roles.user_id')
                ->leftJoin('need_categories', 'need_categories.id', '=', 'user_roles.category_id')
                ->whereNull('user_roles.deleted_at')
                ->whereIn('user_roles.role', self::CATEGORY_ROLES)
                ->orderBy('need_categories.name')
                ->orderBy('user_roles.role')
                ->get([
                    'user_roles.user_id',
                    'user_roles.role',
                    'user_roles.category_id',
                    'users.name as user_name',
                    'users.email as user_email',
                    'need_categories.name as category_name',
                ]);
        } catch (\Throwable) {
            return [];
        }

        return $rows->map(fn ($row) => [
            'user_id' => (string) $row->user_id,
            'name' => (string) ($row->user_name ?? 'Unknown user'),
            'email' => (string) ($row->user_email ?? ''),
            'role' => (string) $row->role,
            'category_id' => $row->category_id ? (string) $row->category_id : null,
            'category_name' => $row->category_name ? (string) $row->category_name : null,
        ])->all();
    }

    /**
     * @param  array<string, array{role: string, scope: string, category_id: string|null}>  $found
     * @param  list<string>  $chain
     * @return list<array{id: string, name: string, role: string, role_label: string, scope: string}>
     */
    private function hydrate(array $found, array $chain = []): array
    {
        if ($found === []) {
            return [];
        }

        try {
            $users = DB::table('users')
                ->whereIn('id', array_keys($found))
                ->where('is_active', true)
                ->whereNull('suspended_at')
                ->get(['id', 'name']);
        } catch (\Throwable) {
            return [];
        }

        // Exact-category admins outrank ancestor admins, which outrank
        // platform fallbacks, so the visible contact is the most relevant one.
        $selfId = $chain[0] ?? null;
        $rows = $users->map(function ($user) use ($found, $selfId) {
            $meta = $found[(string) $user->id];
            // Exact owner > ancestor owner > platform fallback. Without the
            // exact-category check every scoped admin would tie at rank 0.
            $rank = $meta['scope'] !== 'category'
                ? 2
                : (($meta['category_id'] ?? null) === $selfId ? 0 : 1);

            return [
                'id' => (string) $user->id,
                'name' => (string) ($user->name ?: 'Category admin'),
                'role' => $meta['role'],
                'role_label' => $this->roleLabel($meta['role']),
                'scope' => $meta['scope'],
                '_rank' => $rank,
            ];
        })->sortBy('_rank')->values();

        return $rows->take(self::MAX_RESULTS)->map(function ($row) {
            unset($row['_rank']);

            return $row;
        })->all();
    }

    /**
     * @return list<array{id: string, name: string, role: string, role_label: string, scope: string}>
     */
    private function platformFallback(): array
    {
        try {
            $roles = UserRole::query()
                ->whereNull('deleted_at')
                ->whereNull('category_id')
                ->whereIn('role', self::PLATFORM_ROLES)
                ->orderByDesc('created_at')
                ->get(['user_id', 'role']);
        } catch (\Throwable) {
            return [];
        }

        $found = [];
        foreach ($roles as $role) {
            $id = (string) $role->user_id;
            if (!isset($found[$id])) {
                $found[$id] = [
                    'role' => (string) $role->role,
                    'scope' => 'platform',
                    'category_id' => null,
                ];
            }
        }

        return $this->hydrate($found);
    }

    /** @return list<string> */
    private function ancestorChain(NeedCategory $category): array
    {
        $chain = [(string) $category->id];
        $cursor = $category;
        $depth = 0;

        while ($cursor->parent_id && $depth < 8) {
            $parent = NeedCategory::query()->find($cursor->parent_id);
            if (!$parent || in_array((string) $parent->id, $chain, true)) {
                break;
            }
            $chain[] = (string) $parent->id;
            $cursor = $parent;
            $depth++;
        }

        return $chain;
    }

    private function roleLabel(string $role): string
    {
        return ucwords(str_replace('_', ' ', $role));
    }
}
