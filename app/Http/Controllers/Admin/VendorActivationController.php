<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\VendorActivationCheck;
use App\Models\VendorApplication;
use App\Services\VendorActivationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Admin endpoints for updating the four activation readiness checks and
 * explicitly activating approved live vendors.
 *
 * Follows the temporary local development arrangement from Stage 4 and Stage 5:
 * no auth middleware is attached here yet, while CSRF, live-record scoping and
 * service-level transactional validation remain strictly enforced.
 */
class VendorActivationController extends Controller
{
    /**
     * Update one of the four activation readiness checks on an approved,
     * not-yet-active live vendor application.
     */
    public function updateCheck(
        Request $request,
        VendorActivationService $activation,
        mixed $application,
        string $area,
    ): RedirectResponse {
        $actor = $this->actingUser($request);
        $liveApplication = $this->findLiveApplication($application);

        $validated = $request->validate([
            'is_checked' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:'.VendorActivationService::MAX_CHECK_NOTE_LENGTH],
        ], [
            'is_checked.required' => 'Please indicate whether this readiness check is complete.',
            'is_checked.boolean' => 'The readiness check state must be true or false.',
            'note.max' => 'The readiness check note may not be longer than 255 characters.',
        ]);

        validator(
            ['area' => $area],
            ['area' => ['required', 'string', Rule::in(array_keys(VendorActivationCheck::AREAS))]],
            ['area.in' => 'Unknown activation readiness area.'],
        )->validate();

        $check = $activation->updateCheck(
            $liveApplication,
            $area,
            (bool) $validated['is_checked'],
            $actor,
            isset($validated['note']) ? (string) $validated['note'] : null,
        );

        $label = VendorActivationCheck::AREAS[$check->area] ?? $check->area;

        return redirect()
            ->back(fallback: route('admin.vendor-applications.show', $liveApplication->getKey()))
            ->with('status', sprintf(
                '%s marked %s.',
                $label,
                $check->is_checked ? 'complete' : 'incomplete',
            ));
    }

    /**
     * Explicitly activate an approved live vendor once all four readiness
     * checks and automated prerequisites pass.
     */
    public function activate(
        Request $request,
        VendorActivationService $activation,
        mixed $application,
    ): RedirectResponse {
        $actor = $this->actingUser($request);
        $liveApplication = $this->findLiveApplication($application);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:'.VendorActivationService::MAX_ACTIVATION_NOTE_LENGTH],
        ], [
            'note.max' => 'The activation note may not be longer than 2000 characters.',
        ]);

        $vendor = $activation->activate(
            $liveApplication,
            $actor,
            isset($validated['note']) ? (string) $validated['note'] : null,
        );

        return redirect()
            ->back(fallback: route('admin.vendor-applications.show', $liveApplication->getKey()))
            ->with('status', sprintf(
                'Vendor %s has been activated and is now publicly visible.',
                $vendor->business_name ?: 'this vendor',
            ));
    }

    /**
     * Load a live application by numeric primary key, returning 404 for
     * unknown, non-numeric and demo records.
     */
    private function findLiveApplication(mixed $application): VendorApplication
    {
        $id = filter_var($application, FILTER_VALIDATE_INT);

        abort_if($id === false || $id < 1, 404);

        return VendorApplication::query()
            ->whereKey($id)
            ->whereIn('record_origin', array_keys(VendorApplication::ORIGINS))
            ->firstOrFail();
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
