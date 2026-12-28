<?php

namespace App\Enums;

/**
 * The statuses of a NOWPayments payment.
 */
enum PaymentStatus: string
{
    case Waiting = 'waiting';
    case Confirming = 'confirming';
    case Confirmed = 'confirmed';
    case Sending = 'sending';

    /** Less than the price arrived. An admin has to settle it. */
    case PartiallyPaid = 'partially_paid';

    /** The money has arrived. Only this status starts an investment. */
    case Finished = 'finished';

    case Failed = 'failed';
    case Refunded = 'refunded';
    case Expired = 'expired';

    /**
     * Get the statuses that can still change on their own.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Waiting, self::Confirming, self::Confirmed, self::Sending];
    }
}
