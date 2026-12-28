<?php

namespace App\Http\Controllers;

use App\Http\Requests\RejectBookingRequest;
use App\Models\Booking;
use App\Services\BookingService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class VendorBookingRequestController extends Controller
{
    public function __construct(
        private readonly BookingService $bookings,
    ) {}

    /**
     * Accept a pending booking request so the couple can record their deposit.
     */
    public function accept(Booking $booking): RedirectResponse
    {
        Gate::authorize('decide', $booking);
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        try {
            $this->bookings->accept($booking, $user);
        } catch (DomainException $e) {
            return redirect()
                ->to(route('vendor.dashboard').'#vendor-booking-requests')
                ->withErrors(['booking_request' => $e->getMessage()]);
        }

        return redirect()
            ->to(route('vendor.dashboard').'#vendor-booking-requests')
            ->with('status', 'Booking request '.$booking->reference_code.' accepted. Deposit payment is now unlocked for the couple.');
    }

    /**
     * Reject a pending booking request with a mandatory reason.
     */
    public function reject(RejectBookingRequest $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('decide', $booking);
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        try {
            $this->bookings->reject($booking, $user, (string) $request->validated('rejection_reason'));
        } catch (DomainException $e) {
            return redirect()
                ->to(route('vendor.dashboard').'#vendor-booking-requests')
                ->withErrors(['booking_request' => $e->getMessage()]);
        }

        return redirect()
            ->to(route('vendor.dashboard').'#vendor-booking-requests')
            ->with('status', 'Booking request '.$booking->reference_code.' declined.');
    }

    /**
     * Mark a deposit-paid booking as confirmed.
     */
    public function confirm(Booking $booking): RedirectResponse
    {
        Gate::authorize('confirm', $booking);
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        try {
            $this->bookings->confirm($booking, $user);
        } catch (DomainException $e) {
            return redirect()
                ->to(route('vendor.dashboard').'#vendor-booking-requests')
                ->withErrors(['booking_request' => $e->getMessage()]);
        }

        return redirect()
            ->to(route('vendor.dashboard').'#vendor-booking-requests')
            ->with('status', 'Booking '.$booking->reference_code.' confirmed and date locked on your calendar.');
    }
}
