<?php

namespace Tests\Feature\Needs;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Needs\Entities\NeedRequest;
use Tests\TestCase;

/**
 * Signed private request attachments: evidence lives on the private disk,
 * edits round-trip canonical paths, readers receive fresh signed URLs, and
 * forged paths/signatures never reach another user's files.
 */
class NeedPrivateAttachmentsTest extends TestCase
{
    private function upload(object $user, string $kind = 'document'): array
    {
        $this->actingAs($user, 'sanctum');

        $file = $kind === 'image'
            ? UploadedFile::fake()->image('photo.jpg', 80, 80)
            : UploadedFile::fake()->create('brief.pdf', 40, 'application/pdf');

        return $this->post('/api/needs/attachments', [
            'kind' => $kind,
            'file' => $file,
        ], ['Accept' => 'application/json'])
            ->assertStatus(201)
            ->json('data');
    }

    public function test_upload_requires_authentication_and_stores_privately(): void
    {
        Storage::fake('local');

        $this->post('/api/needs/attachments', [
            'kind' => 'image',
            'file' => UploadedFile::fake()->image('photo.jpg', 40, 40),
        ], ['Accept' => 'application/json'])->assertStatus(401);

        $owner = $this->createUser();
        $data = $this->upload($owner, 'image');

        $this->assertStringStartsWith('needs/'.$owner->id.'/', $data['path']);
        $this->assertSame('photo.jpg', $data['name']);
        $this->assertStringContainsString('signed-storage/stream', $data['url']);

        Storage::disk('local')->assertExists($data['path']);
        Storage::disk('public')->assertMissing($data['path']);
    }

    public function test_request_persists_private_path_and_show_mints_signed_urls(): void
    {
        Storage::fake('local');

        $owner = $this->createUser();
        $uploaded = $this->upload($owner, 'image');

        $this->actingAs($owner, 'sanctum');
        $requestId = $this->postJson('/api/need-requests', [
            'title' => 'Fix leaking bathroom pipe',
            'description' => 'Water under the sink; photo attached.',
            'images' => [$uploaded['path']],
        ])->assertStatus(201)->json('data.id');

        // Stored value stays path-addressed, never an expiring URL.
        $this->assertSame([$uploaded['path']], NeedRequest::find($requestId)->images);

        $show = $this->getJson("/api/need-requests/{$requestId}")
            ->assertOk()
            ->assertJsonPath('data.image_sources.0', $uploaded['path'])
            ->json('data');

        $this->assertStringContainsString('signed-storage/stream', $show['images'][0]);
        $this->get($show['images'][0])->assertOk();
    }

    public function test_forged_foreign_missing_or_traversing_paths_are_rejected(): void
    {
        Storage::fake('local');

        $owner = $this->createUser();
        $other = $this->createUser();
        $foreign = $this->upload($other, 'document');

        $this->actingAs($owner, 'sanctum');

        foreach ([
            $foreign['path'],
            'needs/'.$owner->id.'/../../../etc/passwd',
            'needs/'.$owner->id.'/missing.pdf',
            'public/uploads/evidence.pdf',
        ] as $forged) {
            $this->postJson('/api/need-requests', [
                'title' => 'Forged evidence',
                'description' => 'Should never persist.',
                'attachments' => [$forged],
            ])->assertStatus(422);
        }

        $this->assertSame(0, NeedRequest::count());
    }

    public function test_tampered_signed_url_is_refused(): void
    {
        Storage::fake('local');

        $owner = $this->createUser();
        $uploaded = $this->upload($owner, 'document');

        $tampered = preg_replace('/signature=[^&]+/', 'signature=tampered', $uploaded['url']);
        $this->get($tampered)->assertStatus(403);
    }
}
