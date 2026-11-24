<?php

namespace Modules\Needs\Http\Controllers;

use App\Http\Controllers\Controller;
use Core\Services\Contracts\SignedStorageServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Private request attachments.
 *
 * Browse-to-upload happens before a request row exists, so this endpoint
 * stores the bytes on the PRIVATE disk and returns both the canonical path
 * (persisted in need_requests.images/attachments) and a short-lived signed
 * URL (preview only). The public /api/upload endpoint is deliberately not
 * used here: request evidence can contain personal documents.
 */
class NeedAttachmentController extends Controller
{
    private const DISK = 'local';

    private const MAX_MB = 10;

    private const IMAGE_MIMES = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    private const DOCUMENT_MIMES = [
        'jpg', 'jpeg', 'png', 'gif', 'webp',
        'mp4', 'mov', 'avi', 'mkv', 'webm',
        'pdf', 'txt', 'csv', 'md', 'zip',
        'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
    ];

    /**
     * POST /api/needs/attachments — authenticated, user-scoped, private.
     */
    public function store(Request $request): JsonResponse
    {
        $kind = (string) $request->input('kind', 'document');
        $mimes = $kind === 'image' ? self::IMAGE_MIMES : self::DOCUMENT_MIMES;

        $validated = $request->validate([
            'kind' => ['nullable', 'string', Rule::in(['image', 'document'])],
            'file' => ['required', 'file', 'max:'.(self::MAX_MB * 1024), 'mimes:'.implode(',', $mimes)],
        ]);

        $upload = $validated['file'];
        // MIME-guessed extension first: a client-supplied .php must never win
        // even though the bytes already passed the mimes allowlist.
        $extension = strtolower((string) ($upload->extension() ?: $upload->getClientOriginalExtension() ?: 'bin'));

        $path = $upload->storeAs(
            'needs/'.$request->user()->id,
            Str::uuid().'.'.$extension,
            self::DISK,
        );

        if ($path === false) {
            return response()->json(['message' => 'Could not store the file'], 500);
        }

        $url = app(SignedStorageServiceInterface::class)->generateSignedUrl(
            $path,
            self::DISK,
            30,
            [
                'entity_type' => 'need_attachment',
                'performed_by' => $request->user()->id,
            ],
        );

        return response()->json([
            'message' => 'File uploaded',
            'data' => [
                'path' => $path,
                'url' => $url,
                'name' => $upload->getClientOriginalName(),
                'mime' => $upload->getClientMimeType(),
                'size' => $upload->getSize(),
            ],
        ], 201);
    }
}
