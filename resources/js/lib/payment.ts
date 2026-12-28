export type PaymentOptions = {
    /** Coin names by NOWPayments code. */
    currencies: Record<string, string>;
    isSandbox: boolean;
};

export type PaymentStatus = 'waiting' | 'confirming' | 'confirmed' | 'sending' | 'partially_paid' | 'finished' | 'failed' | 'refunded' | 'expired';

export const paymentLabels: Record<PaymentStatus, string> = {
    waiting: 'Waiting for your payment',
    confirming: 'Payment seen, being confirmed',
    confirmed: 'Payment confirmed',
    sending: 'Almost done',
    partially_paid: 'Partly paid',
    finished: 'Paid',
    failed: 'Failed',
    refunded: 'Refunded',
    expired: 'Expired',
};
