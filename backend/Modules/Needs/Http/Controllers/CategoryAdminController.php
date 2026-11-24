<?php

namespace Modules\Needs\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\UserRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Needs\Entities\NeedCategory;
use Modules\Needs\Services\CategoryAdminResolver;

/**
 * Category-admin contact and assignment.
 *
 * Public side: every Needs category exposes the admins responsible for it,
 * so a provider can start a live chat instead of guessing who to contact.
 * Admin side: super admins assign/unassign those category-scoped roles.
 */
class CategoryAdminController extends Controller
{
    public function __construct(private readonly CategoryAdminResolver $resolver)
    {
    }

    /** GET /api/need-categories/{slug}/admins */
    public function contactOptions(string $slug): JsonResponse
    {
        $category = NeedCategory::query()->where('slug', $slug)->first();

        if (!$category) {
            return response()->json(['message' => 'Category not found'], 404);
        }

        return response()->json([
            'data' => [
                'category' => [
                    'id' => (string) $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                ],
                'admins' => $this->resolver->forCategory($category),
                'request_url' => '/needs/request?category='.rawurlencode($category->slug),
            ],
        ]);
    }

    /** GET /api/admin/needs/categories/admins */
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => [
                'assignments' => $this->resolver->allAssignments(),
                'assignable_roles' => CategoryAdminResolver::CATEGORY_ROLES,
            ],
        ]);
    }

    /** POST /api/admin/needs/categories/{id}/admins */
    public function assign(Request $request, string $id): JsonResponse
    {
        $category = NeedCategory::query()->findOrFail($id);
        $validated = $request->validate([
            'user_id' => 'required|uuid|exists:users,id',
            'role' => 'nullable|string|in:'.implode(',', CategoryAdminResolver::CATEGORY_ROLES),
        ]);
        $role = $validated['role'] ?? 'category_admin';

        $existing = UserRole::query()
            ->where('user_id', $validated['user_id'])
            ->where('category_id', $category->id)
            ->where('role', $role)
            ->first();

        if (!$existing) {
            UserRole::create([
                'user_id' => $validated['user_id'],
                'role' => $role,
                'category_id' => $category->id,
            ]);
        }

        return response()->json([
            'data' => [
                'category_id' => (string) $category->id,
                'admins' => $this->resolver->forCategory($category),
            ],
        ], $existing ? 200 : 201);
    }

    /** DELETE /api/admin/needs/categories/{id}/admins/{userId} */
    public function remove(string $id, string $userId): JsonResponse
    {
        $category = NeedCategory::query()->findOrFail($id);

        UserRole::query()
            ->where('user_id', $userId)
            ->where('category_id', $category->id)
            ->whereIn('role', CategoryAdminResolver::CATEGORY_ROLES)
            ->delete();

        return response()->json([
            'data' => [
                'category_id' => (string) $category->id,
                'admins' => $this->resolver->forCategory($category),
            ],
        ]);
    }
}
