<?php

namespace Tests\Feature\Needs;

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Needs\Entities\NeedCategory;
use Modules\Needs\Entities\NeedRequest;
use Tests\TestCase;

/**
 * Invite-only requests must never leak through the public Needs hub rails,
 * category pages, or request counts.
 */
class NeedsHubVisibilityTest extends TestCase
{
    private function category(): NeedCategory
    {
        $suffix = uniqid();

        return NeedCategory::create([
            'name' => 'Cleaning '.$suffix,
            'slug' => 'cleaning-'.$suffix,
            'icon' => 'sparkles',
            'color' => '#10B981',
        ]);
    }

    private function request(
        NeedCategory $category,
        string $visibility = NeedRequest::VISIBILITY_PUBLIC,
        array $invitedProviderIds = [],
    ): NeedRequest {
        return NeedRequest::create([
            'user_id' => $this->createUser()->id,
            'category_id' => $category->id,
            'request_number' => 'NR-'.uniqid(),
            'title' => 'Need '.uniqid(),
            'description' => 'Request created for visibility coverage.',
            'status' => NeedRequest::STATUS_PUBLISHED,
            'visibility' => $visibility,
            'invited_provider_ids' => $invitedProviderIds,
            'state' => 'Lagos',
            'lga' => 'Ikeja',
        ]);
    }

    public function test_public_hub_rails_and_category_pages_hide_invite_only_requests_from_strangers(): void
    {
        $category = $this->category();
        $public = $this->request($category);
        $invitedProvider = $this->createUser();
        $inviteOnly = $this->request(
            $category,
            NeedRequest::VISIBILITY_INVITE_ONLY,
            [$invitedProvider->id],
        );

        $this->actingAs($this->createUser(), 'web');

        $this->get('/needs')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('needs/Index')
            ->where('sections.activeRequests', function ($rows) use ($public, $inviteOnly) {
                $ids = collect($rows)->pluck('id')->all();

                return in_array($public->id, $ids, true)
                    && ! in_array($inviteOnly->id, $ids, true);
            }));

        $this->get('/needs/'.$category->slug)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('needs/Category')
            ->where('requests', function ($rows) use ($public, $inviteOnly) {
                $ids = collect($rows)->pluck('id')->all();

                return in_array($public->id, $ids, true)
                    && ! in_array($inviteOnly->id, $ids, true);
            }));
    }

    public function test_invited_provider_can_see_the_invite_only_request_on_the_hub(): void
    {
        $category = $this->category();
        $invitedProvider = $this->createUser();
        $inviteOnly = $this->request(
            $category,
            NeedRequest::VISIBILITY_INVITE_ONLY,
            [$invitedProvider->id],
        );

        $this->actingAs($invitedProvider, 'web');

        $this->get('/needs')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('needs/Index')
            ->where('sections.activeRequests', function ($rows) use ($inviteOnly) {
                return in_array(
                    $inviteOnly->id,
                    collect($rows)->pluck('id')->all(),
                    true,
                );
            }));
    }
}
