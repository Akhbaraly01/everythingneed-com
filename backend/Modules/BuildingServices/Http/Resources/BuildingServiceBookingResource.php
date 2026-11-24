<?php

namespace Modules\BuildingServices\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class BuildingServiceBookingResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'worker_id' => $this->worker_id,
            'worker' => $this->whenLoaded('worker', fn () => $this->worker
                ? (new ServiceWorkerResource($this->worker))->toArray($request)
                : null),
            'worker_type' => $this->worker_type,
            'service_category' => $this->service_category,
            'description' => $this->description,
            'address' => $this->address,
            'scheduled_date' => $this->scheduled_date?->toDateString(),
            'scheduled_time' => $this->scheduled_time,
            'estimated_cost' => $this->estimated_cost,
            'quoted_price' => $this->quoted_price,
            'currency' => $this->currency,
            'notes' => $this->notes,
            'completion_note' => $this->completion_note,
            'completed_at' => $this->completed_at,
            'customer_accepted_at' => $this->customer_accepted_at,
            'is_customer_accepted' => $this->customer_accepted_at !== null,
            'can_accept_completion' => $this->status === 'completed'
                && $this->customer_accepted_at === null
                && (string) auth()->id() === (string) $this->user_id,
            'status' => $this->status,
            'can_review' => $this->status === 'completed'
                && $this->worker_id
                && (string) auth()->id() === (string) $this->user_id,
            'events' => $this->whenLoaded('events', fn () => $this->events->map(fn ($event) => [
                'id' => $event->id,
                'action' => $event->action,
                'from_status' => $event->from_status,
                'to_status' => $event->to_status,
                'metadata' => $event->metadata,
                'actor' => $event->actor ? [
                    'id' => $event->actor->id,
                    'name' => $event->actor->name,
                ] : null,
                'created_at' => $event->created_at,
            ])),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
