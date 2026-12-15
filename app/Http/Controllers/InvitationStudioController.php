<?php

namespace App\Http\Controllers;

use App\Http\Requests\InvitationSchemaRequest;
use App\Invitations\BlockRegistry;
use App\Invitations\InvitationDesignService;
use App\Invitations\PresetRegistry;
use App\Models\InvitationAsset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * No-code digital invitation editor for the couple workspace.
 */
class InvitationStudioController extends Controller
{
    public function __construct(private readonly InvitationDesignService $designs)
    {
    }

    /**
     * Render the editor with its current draft schema.
     */
    public function index(): View|RedirectResponse
    {
        $wedding = $this->activeWedding();

        if (! $wedding) {
            return redirect()
                ->route('workspace.weddings')
                ->with('status', 'Create a wedding before designing an invitation.');
        }

        $draft = $this->designs->draftFor($wedding);
        $schema = $this->designs->normalize($draft->schema ?? [], $wedding);
        $published = $this->designs->publishedFor($wedding);

        return view('workspace.guests.studio', [
            'wedding' => $wedding,
            'draft' => $draft,
            'schema' => $schema,
            'presets' => PresetRegistry::all(),
            'activePreset' => $draft->preset_key ?? PresetRegistry::defaultKey(),
            'catalog' => BlockRegistry::catalog(),
            'definitions' => BlockRegistry::definitions(),
            'fonts' => config('invitation.fonts', []),
            'palettes' => config('invitation.palettes', []),
            'motifs' => config('invitation.motifs', []),
            'languages' => config('invitation.languages', []),
            'published' => $published,
            'previewParty' => $wedding->guestParties()->with('guests')->first(),
            'assets' => $this->designs->assetMap($wedding),
        ]);
    }

    /**
     * Debounced autosave from the editor.
     */
    public function saveDraft(InvitationSchemaRequest $request): JsonResponse|RedirectResponse
    {
        $wedding = $this->activeWedding();

        if (! $wedding) {
            return $this->fail($request, 'Create a wedding before saving an invitation.');
        }

        $validated = $request->validated();

        $design = $this->designs->saveDraft(
            $wedding,
            $validated['schema'],
            $validated['preset_key'] ?? null
        );

        if ($request->expectsJson()) {
            return response()->json([
                'saved_at' => $design->updated_at?->toIso8601String(),
                'preview_url' => route('workspace.guests.studio.preview'),
            ]);
        }

        return redirect()->route('workspace.guests.studio')->with('status', 'Draft saved.');
    }

    /**
     * Copy the draft into the live snapshot.
     */
    public function publish(Request $request): RedirectResponse
    {
        $wedding = $this->activeWedding();

        if (! $wedding) {
            return redirect()->route('workspace.weddings');
        }

        $this->designs->publish($wedding);

        return redirect()
            ->route('workspace.guests.studio')
            ->with('status', 'Invitation published. Guests now see the live design.');
    }

    /**
     * Take the invitation offline (guests fall back to the default preset).
     */
    public function unpublish(Request $request): RedirectResponse
    {
        $wedding = $this->activeWedding();

        if (! $wedding) {
            return redirect()->route('workspace.weddings');
        }

        $this->designs->unpublish($wedding);

        return redirect()
            ->route('workspace.guests.studio')
            ->with('status', 'Published invitation withdrawn.');
    }

    /**
     * Replace the draft with a fresh preset layout.
     */
    public function applyPreset(Request $request): RedirectResponse
    {
        $wedding = $this->activeWedding();

        if (! $wedding) {
            return redirect()->route('workspace.weddings');
        }

        $validated = $request->validate([
            'preset' => ['required', 'string', Rule::in(array_keys(PresetRegistry::all()))],
        ]);

        $this->designs->applyPreset($wedding, $validated['preset']);

        return redirect()
            ->route('workspace.guests.studio')
            ->with('status', 'Preset applied. Personalise it below.');
    }

    public function addBlock(Request $request): RedirectResponse
    {
        $wedding = $this->activeWedding();

        if (! $wedding) {
            return redirect()->route('workspace.weddings');
        }

        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(BlockRegistry::keys())],
        ]);

        $this->designs->addBlock($wedding, $validated['type']);

        return back()->with('status', 'Block added.');
    }

    public function removeBlock(Request $request, string $block): RedirectResponse
    {
        $wedding = $this->activeWedding();

        if (! $wedding) {
            return redirect()->route('workspace.weddings');
        }

        $this->designs->removeBlock($wedding, $block);

        return back()->with('status', 'Block removed.');
    }

    public function moveBlock(Request $request, string $block): RedirectResponse
    {
        $wedding = $this->activeWedding();

        if (! $wedding) {
            return redirect()->route('workspace.weddings');
        }

        $validated = $request->validate([
            'direction' => ['required', Rule::in(['up', 'down'])],
        ]);

        $this->designs->moveBlock($wedding, $block, $validated['direction']);

        return back()->with('status', 'Block order updated.');
    }

    /**
     * Full-page preview of the draft (loaded inside the studio iframe).
     */
    public function preview(): View|RedirectResponse
    {
        $wedding = $this->activeWedding();

        if (! $wedding) {
            return redirect()->route('workspace.weddings');
        }

        $draft = $this->designs->draftFor($wedding);
        $schema = $this->designs->normalize($draft->schema ?? [], $wedding);
        $party = $wedding->guestParties()->with('guests')->first();

        return view('invitation.preview', $this->designs->viewData($wedding, $schema, $party, true));
    }

    /**
     * Upload an image used by a block.
     */
    public function uploadAsset(Request $request): JsonResponse
    {
        $wedding = $this->activeWedding();

        if (! $wedding) {
            return response()->json(['message' => 'Create a wedding first.'], 422);
        }

        $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,avif', 'max:'.(int) config('invitation.limits.max_upload_kb', 6144)],
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('image');
        $path = $file->store('invitations/'.$wedding->id, 'public');

        $asset = InvitationAsset::create([
            'wedding_id' => $wedding->id,
            'disk' => 'public',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
            'kind' => 'block',
            'checksum' => hash_file('sha256', Storage::disk('public')->path($path)) ?: null,
        ]);

        return response()->json([
            'id' => $asset->id,
            'url' => $asset->url(),
            'name' => $asset->original_name,
        ]);
    }

    private function fail(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return redirect()->route('workspace.weddings')->with('status', $message);
    }
}
