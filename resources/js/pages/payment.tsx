import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePoll } from '@inertiajs/react';
import { CircleCheck, CircleX, LoaderCircle } from 'lucide-react';
import { QRCodeSVG } from 'qrcode.react';
import { useEffect } from 'react';

import { CopyField } from '@/components/copy-field';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatCents } from '@/lib/money';
import { paymentLabels, type PaymentStatus } from '@/lib/payment';

type PaymentProps = {
    isSandbox: boolean;
    payment: {
        id: number;
        amount: number;
        status: PaymentStatus;
        gateway_id: string;
        coin: string;
        pay_amount: string;
        pay_address: string;
        pay_memo: string | null;
        is_open: boolean;
    };
};

const outcomes: Partial<Record<PaymentStatus, { title: string; text: string }>> = {
    finished: { title: 'Your money is invested', text: 'The payment arrived and your investment has started.' },
    partially_paid: {
        title: 'We received less than the full amount',
        text: 'Your investment has not started. Contact us with the payment ID below and we will sort it out.',
    },
    failed: { title: 'The payment failed', text: 'Your investment has not started. You can try again with a new payment.' },
    refunded: { title: 'The payment was refunded', text: 'Your investment has not started. You can try again with a new payment.' },
    expired: { title: 'The payment expired', text: 'Do not send money to the old address. Start a new payment instead.' },
};

export default function Payment({ isSandbox, payment }: PaymentProps) {
    const { stop } = usePoll(10000, { only: ['payment'] });
    const outcome = outcomes[payment.status];
    const isPaid = payment.status === 'finished';

    useEffect(() => {
        if (!payment.is_open) {
            stop();
        }
    }, [payment.is_open, stop]);

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Investments', href: '/investments' },
        { title: 'Payment', href: `/payments/${payment.id}` },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Payment" />

            <div className="max-w-xl space-y-6 px-4 py-6">
                <Heading title={`Invest ${formatCents(payment.amount)}`} />

                <div role="status">
                    {outcome ? (
                        <div className="bg-card space-y-4 rounded-2xl border p-5">
                            <div className="flex gap-3">
                                {isPaid ? (
                                    <CircleCheck className="text-growth size-7 shrink-0" aria-hidden="true" />
                                ) : (
                                    <CircleX className="text-destructive size-7 shrink-0" aria-hidden="true" />
                                )}
                                <div>
                                    <h3 className="text-lg font-semibold">{outcome.title}</h3>
                                    <p className="text-muted-foreground">{outcome.text}</p>
                                </div>
                            </div>
                            <Button asChild>
                                <Link href={route('investments.index')}>{isPaid ? 'See your investments' : 'Back to investments'}</Link>
                            </Button>
                        </div>
                    ) : (
                        <p className="bg-secondary text-secondary-foreground flex items-center gap-3 rounded-2xl p-4 font-medium">
                            <LoaderCircle className="size-5 shrink-0 animate-spin motion-reduce:animate-none" aria-hidden="true" />
                            {paymentLabels[payment.status]}
                        </p>
                    )}
                </div>

                {payment.status === 'waiting' && (
                    <section className="bg-card space-y-5 rounded-2xl border p-5">
                        {isSandbox && <p className="font-medium">Test mode. Do not send real money. NOWPayments plays out this payment by itself.</p>}
                        <figure className="flex flex-col items-center gap-3 text-center">
                            <div className="rounded-xl border bg-white p-1">
                                <QRCodeSVG value={payment.pay_address} size={200} level="M" marginSize={4} title="QR code of the payment address" />
                            </div>
                            <figcaption className="text-muted-foreground text-sm">
                                Scan for the address, then enter the amount yourself and choose {payment.coin} in your wallet.
                            </figcaption>
                        </figure>
                        <CopyField label={`Send exactly this much ${payment.coin}`} value={payment.pay_amount} />
                        <CopyField label="To this address" value={payment.pay_address} />
                        {payment.pay_memo && <CopyField label="With this memo (required)" value={payment.pay_memo} />}
                        <p className="text-muted-foreground text-sm">
                            Send only {payment.coin}. Any other coin or network can be lost. Include your wallet's network fee, so that the full
                            amount arrives.
                        </p>
                    </section>
                )}

                {payment.is_open && (
                    <p className="text-muted-foreground text-sm">
                        This page updates by itself. You can close it, and your investment will still start once the payment is complete.
                    </p>
                )}

                <p className="text-muted-foreground text-sm">Payment ID {payment.gateway_id}</p>
            </div>
        </AppLayout>
    );
}
