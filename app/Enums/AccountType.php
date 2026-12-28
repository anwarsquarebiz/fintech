<?php

namespace App\Enums;

enum AccountType: string
{
    /** Money outside the platform. Its balance goes negative as users add money. */
    case External = 'external';

    /** A user's own money on the platform. */
    case Wallet = 'wallet';

    /** Invested money that is available to lend or pay back. */
    case Pool = 'pool';

    /** Money taken out of wallets that an admin still has to send. */
    case Withdrawals = 'withdrawals';

    /** The admin's earnings. A negative balance is what the admin has paid out of pocket. */
    case Platform = 'platform';

    /**
     * Determine if the account may be overdrawn.
     */
    public function allowsNegativeBalance(): bool
    {
        return in_array($this, [self::External, self::Platform], true);
    }
}
