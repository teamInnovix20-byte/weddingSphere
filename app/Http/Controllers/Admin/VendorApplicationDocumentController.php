<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\VendorApplication;
use App\Models\VendorApplicationDocument;
use App\Services\VendorApplicationDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin endpoints for reviewing and securely downloading private verification
 * documents attached to live vendor applications.
 *
 * Follows the temporary local development arrangement from Stage 4: no auth
 * middleware is attached here yet, while CSRF, scoping, private-disk and path
 * safeguards are enforced strictly.
 */
class VendorApplicationDocumentController extends Controller
{
    /**
     * Allowed safe MIME types for streamed document downloads.
     *
     * @var list<string>
     */
    private const SAFE_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
    ];

    /**
     * Stream a private verification document as a forced download attachment.
     *
     * Downloads intentionally do not write a central AuditLogger record.
     */
    public function download(mixed $application, mixed $document): StreamedResponse
    {
        [$liveApplication, $scopedDocument] = $this->findLiveApplicationAndDocument($application, $document);

        abort_unless($scopedDocument->disk === VendorApplicationDocumentService::PRIVATE_DISK, 404);

        $path = $this->validatedPrivatePath($liveApplication, (string) $scopedDocument->path);
        $disk = Storage::disk(VendorApplicationDocumentService::PRIVATE_DISK);

        abort_unless($disk->exists($path), 404);

        $realApplicationRoot = realpath($disk->path('vendor-docs/applications/'.$liveApplication->getKey()));
        $realFilePath = realpath($disk->path($path));

        abort_unless(
            is_string($realApplicationRoot)
            && is_string($realFilePath)
            && str_starts_with(
                $realFilePath,
                rtrim($realApplicationRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR,
            ),
            404,
        );

        $mime = in_array($scopedDocument->mime, self::SAFE_MIME_TYPES, true)
            ? $scopedDocument->mime
            : 'application/octet-stream';

        $downloadName = $this->sanitizeDownloadFilename($scopedDocument);

        return $disk->download($path, $downloadName, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Accept the latest submitted verification document on a live application.
     *
     * Document acceptance never approves the overall vendor application.
     */
    public function accept(
        Request $request,
        VendorApplicationDocumentService $documents,
        mixed $application,
        mixed $document,
    ): RedirectResponse {
        $actor = $this->actingUser($request);
        [$liveApplication, $scopedDocument] = $this->findLiveApplicationAndDocument($application, $document);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $accepted = $documents->accept(
            $liveApplication,
            $scopedDocument,
            $actor,
            isset($validated['note']) ? (string) $validated['note'] : null,
        );

        return redirect()
            ->back(fallback: route('admin.vendor-applications.show', $liveApplication->getKey()))
            ->with('status', sprintf(
                'Verification document version %d accepted.',
                $accepted->version,
            ));
    }

    /**
     * Request a replacement for the latest submitted verification document
     * with a mandatory review note.
     */
    public function requestReplacement(
        Request $request,
        VendorApplicationDocumentService $documents,
        mixed $application,
        mixed $document,
    ): RedirectResponse {
        $actor = $this->actingUser($request);
        [$liveApplication, $scopedDocument] = $this->findLiveApplicationAndDocument($application, $document);

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:2000'],
        ], [
            'note.required' => 'A review note is required when requesting a replacement document.',
            'note.max' => 'The review note may not be longer than 2000 characters.',
        ]);

        $updated = $documents->requestReplacement(
            $liveApplication,
            $scopedDocument,
            $actor,
            (string) $validated['note'],
        );

        return redirect()
            ->back(fallback: route('admin.vendor-applications.show', $liveApplication->getKey()))
            ->with('status', sprintf(
                'Replacement requested for verification document version %d.',
                $updated->version,
            ));
    }

    /**
     * Resolve a live application and verify that the document belongs to it.
     *
     * @return array{0: VendorApplication, 1: VendorApplicationDocument}
     */
    private function findLiveApplicationAndDocument(mixed $application, mixed $document): array
    {
        $applicationId = filter_var($application, FILTER_VALIDATE_INT);
        $documentId = filter_var($document, FILTER_VALIDATE_INT);

        abort_if($applicationId === false || $applicationId < 1, 404);
        abort_if($documentId === false || $documentId < 1, 404);

        $liveApplication = VendorApplication::query()
            ->whereKey($applicationId)
            ->whereIn('record_origin', array_keys(VendorApplication::ORIGINS))
            ->firstOrFail();

        $scopedDocument = VendorApplicationDocument::query()
            ->whereKey($documentId)
            ->where('vendor_application_id', $liveApplication->getKey())
            ->firstOrFail();

        return [$liveApplication, $scopedDocument];
    }

    /**
     * Ensure the stored path is a safe relative path scoped to the given
     * application's private document directory.
     */
    private function validatedPrivatePath(VendorApplication $application, string $path): string
    {
        $expectedPrefix = 'vendor-docs/applications/'.$application->getKey().'/';

        abort_if(
            $path === ''
            || str_contains($path, "\0")
            || str_contains($path, '\\')
            || str_starts_with($path, '/')
            || ! str_starts_with($path, $expectedPrefix),
            404,
        );

        $relative = substr($path, strlen($expectedPrefix));

        abort_if($relative === '' || str_contains($relative, '/'), 404);

        foreach (explode('/', $path) as $segment) {
            abort_if($segment === '' || $segment === '.' || $segment === '..', 404);
        }

        return $path;
    }

    /**
     * Build a safe Content-Disposition filename from the original document
     * metadata without exposing the internal stored path or filename.
     */
    private function sanitizeDownloadFilename(VendorApplicationDocument $document): string
    {
        $raw = (string) ($document->original_name ?? '');
        $name = str_replace(['\\', '/', "\0", "\r", "\n", '"', ';'], ' ', basename($raw));
        $name = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $name) ?? '');
        $name = trim(preg_replace('/\s+/', ' ', $name) ?? '');

        if ($name === '' || $name === '.' || $name === '..') {
            $extension = match ($document->mime) {
                'application/pdf' => 'pdf',
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                default => 'bin',
            };

            return sprintf('verification-document-v%d.%s', $document->version, $extension);
        }

        return Str::limit($name, 180, '');
    }

    /**
     * Resolve the acting user when a session is present, or null for local
     * development actions taken without authentication.
     */
    private function actingUser(Request $request): ?User
    {
        $user = $request->user();

        return $user instanceof User ? $user : null;
    }
}
