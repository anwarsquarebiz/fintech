<?php

namespace App\Enums;

enum WithdrawalStatus: string
{
    /** Waiting for an admin to review it. */
    case Pending = 'pending';

    /** Approved, but waiting for the pool to have enough cash. */
    case Approved = 'approved';

    case Paid = 'paid';
    case Rejected = 'rejected';

    /**
     * Get the statuses that still claim part of the invested amount.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Pending, self::Approved];
    }
}
