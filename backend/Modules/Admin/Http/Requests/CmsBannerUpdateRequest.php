<?php

namespace Modules\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Admin\Services\Cms\BlockRegistry;

class CmsBannerUpdateRequest extends FormRequest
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
            'title' => 'sometimes|string|max:255',
            'position' => 'sometimes|string|max:100',
            'subtitle' => 'sometimes|nullable|string|max:500',
            'cta_label' => 'sometimes|nullable|string|max:100',
            'image_url' => array_merge(['sometimes'], BlockRegistry::safeUrlRule()),
            'mobile_image_url' => array_merge(['sometimes'], BlockRegistry::safeUrlRule()),
            'alt_text' => 'sometimes|nullable|string|max:255',
            'link_url' => array_merge(['sometimes'], BlockRegistry::safeUrlRule()),
            'gradient' => 'sometimes|nullable|string|max:255',
            'icon' => 'sometimes|nullable|string|in:zap,gift,sparkles,percent,trending,star,learn,health,package',
            'image_position' => 'sometimes|nullable|string|in:center,top,bottom,left,right',
            'background' => 'sometimes|nullable|string|max:255',
            'starts_at' => 'sometimes|nullable|date',
            'ends_at' => 'sometimes|nullable|date|after_or_equal:starts_at',
            'status' => 'sometimes|string|in:draft,published',
            'sort_order' => 'sometimes|integer|min:0|max:9999',
            'is_active' => 'sometimes|boolean',
        ];
    }
}
