<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $this->isCoupleOwner($user, $booking) || $this->isVendorOwner($user, $booking);
    }

    public function pay(User $user, Booking $booking): bool
    {
        return $this->isCoupleOwner($user, $booking);
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $this->isCoupleOwner($user, $booking);
    }

    public function dismissNotice(User $user, Booking $booking): bool
    {
        return $this->isCoupleOwner($user, $booking);
    }

    public function decide(User $user, Booking $booking): bool
    {
        return $this->isVendorOwner($user, $booking);
    }

    public function confirm(User $user, Booking $booking): bool
    {
        return $this->isVendorOwner($user, $booking);
    }

    private function isCoupleOwner(User $user, Booking $booking): bool
    {
        return (int) $booking->user_id === (int) $user->getKey();
    }

    private function isVendorOwner(User $user, Booking $booking): bool
    {
        return (int) $booking->vendor?->user_id === (int) $user->getKey();
    }
}
