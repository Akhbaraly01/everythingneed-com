<?php

namespace Modules\BuildingServices\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public worker projection. `phone` and `user_id` are deliberately absent:
 * both are private and were previously leaked by the listing/profile APIs
 * and the Inertia page props.
 */
class ServiceWorkerResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'worker_type' => $this->worker_type,
            'bio' => $this->bio,
            'avatar_url' => $this->avatar_url,
            'hourly_rate' => $this->hourly_rate,
            'experience_years' => $this->experience_years,
            'completed_jobs' => $this->completed_jobs,
            'is_available' => (bool) $this->is_available,
            'is_verified' => $this->isApproved(),
            'verification_status' => $this->verification_status,
            'verification_note' => $this->verification_note,
            'verified_at' => $this->verified_at,
            'rating' => $this->rating,
            'availability_days' => $this->availability_days,
            'availability_start' => $this->availability_start,
            'availability_end' => $this->availability_end,
            'has_verification_document' => $this->verification_document_path !== null,
        ];
    }
}
