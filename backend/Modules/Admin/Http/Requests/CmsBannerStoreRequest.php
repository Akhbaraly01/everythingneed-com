<?php

namespace Modules\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Admin\Services\Cms\BlockRegistry;

class CmsBannerStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'position' => 'nullable|string|max:100',
            'subtitle' => 'nullable|string|max:500',
            'cta_label' => 'nullable|string|max:100',
            'image_url' => BlockRegistry::safeUrlRule(),
            'mobile_image_url' => BlockRegistry::safeUrlRule(),
            'alt_text' => 'nullable|string|max:255',
            'link_url' => BlockRegistry::safeUrlRule(),
            'gradient' => 'nullable|string|max:255',
            // G17: side-banner slots reuse the TripleBanner icon vocabulary.
            'icon' => 'nullable|string|in:zap,gift,sparkles,percent,trending,star,learn,health,package',
            'image_position' => 'nullable|string|in:center,top,bottom,left,right',
            'background' => 'nullable|string|max:255',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'status' => 'nullable|string|in:draft,published',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
        ];
    }
}
