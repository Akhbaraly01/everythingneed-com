<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Admin\Entities\HomeQuickLink;

/**
 * Phase 16 / G8: CRUD for the homepage quick-link icon row.
 *
 * Values are deliberately constrained (internal paths only, alphabetic icon
 * names, Tailwind class tokens only) so an admin edit can never inject a
 * `javascript:` URL or arbitrary markup into public markup.
 */
class AdminHomeQuickLinkController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => HomeQuickLink::ordered()->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());

        $link = new HomeQuickLink($data);
        $link->id = (string) Str::uuid();
        $link->save();

        return response()->json(['message' => 'Quick link created', 'data' => $link], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $link = HomeQuickLink::find($id);
        if (! $link) {
            return response()->json(['message' => 'Quick link not found'], 404);
        }

        $rules = collect($this->rules())->mapWithKeys(
            fn ($rule, $field) => [$field => array_merge(
                ['sometimes'],
                is_array($rule) ? $rule : explode('|', $rule)
            )]
        )->all();

        // Uniqueness must ignore the row being edited.
        $rules['slug'] = ['sometimes', 'string', 'max:80', 'alpha_dash', "unique:home_quick_links,slug,{$id}"];

        $link->fill($request->validate($rules));
        $link->save();

        return response()->json(['message' => 'Quick link updated', 'data' => $link->fresh()]);
    }

    public function destroy(string $id): JsonResponse
    {
        $deleted = HomeQuickLink::whereKey($id)->delete();

        if (! $deleted) {
            return response()->json(['message' => 'Quick link not found'], 404);
        }

        return response()->json(['message' => 'Quick link deleted']);
    }

    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:50'],
            'ids.*' => ['required', 'uuid'],
        ]);

        foreach ($data['ids'] as $order => $id) {
            HomeQuickLink::whereKey($id)->update(['sort_order' => $order]);
        }

        return response()->json(['message' => 'Quick links reordered', 'data' => HomeQuickLink::ordered()->get()]);
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'slug' => ['required', 'string', 'max:80', 'alpha_dash', 'unique:home_quick_links,slug'],
            'title' => ['required', 'string', 'max:100'],
            'icon' => ['nullable', 'string', 'max:80', 'regex:/^[A-Za-z][A-Za-z0-9]*$/'],
            'gradient' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9\s\-]*$/'],
            'href' => [
                'required',
                'string',
                'max:255',
                'regex:/^\/[A-Za-z0-9\/?=&_%.\-]*$/',
                // The leading-slash regex alone still accepts `//host`, which
                // browsers resolve as an absolute off-site URL. Reject that,
                // backslash variants and encoded separators explicitly.
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value)) {
                        return;
                    }

                    if (str_starts_with($value, '//')
                        || str_contains($value, '\\')
                        || preg_match('/%(?:2f|5c)/i', $value)) {
                        $fail('The href must be a local absolute path, not an external or escaped URL.');
                    }
                },
            ],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
