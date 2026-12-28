<?php

namespace App\Enums;

enum LoanStatus: string
{
    /** Waiting for an admin to review it. */
    case Pending = 'pending';

    /** Paid out and not fully repaid. */
    case Active = 'active';

    case Repaid = 'repaid';
    case Rejected = 'rejected';

    /**
     * Get the statuses that count towards the borrowing limit.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Pending, self::Active];
    }
}
