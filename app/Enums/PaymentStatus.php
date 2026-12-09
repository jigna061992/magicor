<?php

namespace App\Enums;

/**
 * Where a manual USDT payment stands: submitted by the member, then approved or rejected by the admin.
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for admin approval',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
        };
    }
}