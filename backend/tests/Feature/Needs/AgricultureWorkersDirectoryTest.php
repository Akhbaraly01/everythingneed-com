<?php

namespace Tests\Feature\Needs;

use Modules\JobSeekers\Entities\WorkerProfile;
use Tests\TestCase;

/**
 * NEEDS-006A (D5): /agriculture/workers used to query the building-services
 * pool with type=agriculture, a value that never exists, so the page was
 * permanently empty. The page now reads the canonical farm-worker directory
 * (WorkerProfile with an Agriculture category - the same source the admin
 * agriculture console moderates).
 */
class AgricultureWorkersDirectoryTest extends TestCase
{
    private function makeProfile(string $category, array $over = []): WorkerProfile
    {
        return WorkerProfile::create(array_merge([
            'user_id' => $this->createUser()->id,
            'headline' => 'Farm hand available for planting season',
            'bio' => 'Experienced with maize and vegetable plots.',
            'category' => $category,
            'skills' => [['name' => 'Weeding', 'level' => 'advanced']],
            'experience' => [],
            'education' => [],
            'portfolio' => [],
            'hourly_rate' => 9.00,
            'daily_rate' => 60.00,
            'currency' => 'USD',
            'availability' => 'available',
            'city' => 'Accra',
            'country' => 'Ghana',
            'rating_avg' => 4.50,
            'rating_count' => 10,
            'completed_jobs' => 12,
            'is_verified' => true,
        ], $over));
    }

    public function test_agriculture_category_workers_are_returned_by_the_public_directory(): void
    {
        $farm = $this->makeProfile('Agriculture');
        $this->makeProfile('Electricians');

        $data = $this->getJson('/api/job-seekers?category=Agriculture')
            ->assertOk()
            ->json('data');

        $ids = array_column($data, 'id');
        $this->assertContains($farm->id, $ids, 'Farm workers must surface on the agriculture filter');
        $this->assertCount(1, $ids, 'Only Agriculture-category profiles belong in this directory');
    }

    public function test_availability_filter_works_for_the_page_badges(): void
    {
        $available = $this->makeProfile('Agriculture', ['availability' => 'available']);
        $this->makeProfile('Agriculture', ['availability' => 'unavailable']);

        $data = $this->getJson('/api/job-seekers?category=Agriculture&availability=available')
            ->assertOk()
            ->json('data');

        $this->assertSame([$available->id], array_column($data, 'id'));
    }

    public function test_agriculture_workers_page_renders(): void
    {
        $this->get('/agriculture/workers')->assertOk();
    }
}
