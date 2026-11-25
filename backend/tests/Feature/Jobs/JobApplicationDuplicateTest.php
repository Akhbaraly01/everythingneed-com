<?php

namespace Tests\Feature\Jobs;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Jobs\Entities\JobApplication;
use Modules\Jobs\Entities\JobPost;
use Tests\TestCase;

class JobApplicationDuplicateTest extends TestCase
{
    use RefreshDatabase;

    private function makeJob(User $employer): JobPost
    {
        return JobPost::create([
            'user_id' => $employer->id,
            'title' => 'Solar Technician',
            'description' => 'Install and maintain solar systems.',
            'company' => 'VoltWorks',
            'location' => 'Tema',
            'job_type' => 'full_time',
            'is_active' => true,
        ]);
    }

    private function apply(User $seeker, string $jobId)
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($seeker, 'sanctum')->postJson("/api/jobs/{$jobId}/apply", [
            'cover_letter' => 'I am qualified.',
            'resume_url' => 'https://example.test/cv.pdf',
        ]);
    }

    public function test_second_application_is_rejected_with_409_and_only_one_row_exists(): void
    {
        $job = $this->makeJob($this->createUser());
        $seeker = $this->createUser();

        $first = $this->apply($seeker, $job->id);
        $first->assertStatus(201);
        $second = $this->apply($seeker, $job->id);
        $second->assertStatus(409)->assertJsonFragment(['message' => 'You have already applied to this job']);

        $this->assertSame(1, JobApplication::where('job_post_id', $job->id)->where('user_id', $seeker->id)->count());
    }

    public function test_partial_unique_index_blocks_duplicates_but_allows_reapplication_after_soft_delete(): void
    {
        $job = $this->makeJob($this->createUser());
        $seeker = $this->createUser();

        $first = JobApplication::create([
            'job_post_id' => $job->id,
            'user_id' => $seeker->id,
            'status' => 'pending',
        ]);

        try {
            // A savepoint keeps the surrounding test transaction usable after
            // the expected duplicate-key failure.
            DB::transaction(fn () => JobApplication::create([
                'job_post_id' => $job->id,
                'user_id' => $seeker->id,
                'status' => 'pending',
            ]));
            $this->fail('The partial unique index did not reject a duplicate application');
        } catch (QueryException $e) {
            $this->assertSame('23505', (string) ($e->errorInfo[0] ?? ''));
        }

        $first->delete();
        $reapplied = JobApplication::create([
            'job_post_id' => $job->id,
            'user_id' => $seeker->id,
            'status' => 'pending',
        ]);
        $this->assertNotSame($first->id, $reapplied->id);
    }

    public function test_application_payload_fields_are_size_validated(): void
    {
        $job = $this->makeJob($this->createUser());
        $seeker = $this->createUser();

        $this->app['auth']->forgetGuards();
        $this->actingAs($seeker, 'sanctum');

        $this->postJson("/api/jobs/{$job->id}/apply", [
            'cover_letter' => str_repeat('a', 10001),
        ])->assertStatus(422)->assertJsonValidationErrors(['cover_letter']);

        $this->postJson("/api/jobs/{$job->id}/apply", [
            'resume_url' => str_repeat('u', 2049),
        ])->assertStatus(422)->assertJsonValidationErrors(['resume_url']);

        $this->postJson("/api/jobs/{$job->id}/apply", [
            'resume_url' => ['not-a-string'],
        ])->assertStatus(422)->assertJsonValidationErrors(['resume_url']);

        $this->assertSame(0, JobApplication::count());
    }
}
