import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';

import { AmountForm } from '@/components/amount-form';
import { BalanceCard } from '@/components/balance-card';
import { Detail } from '@/components/detail';
import Heading from '@/components/heading';
import { InvestDialog } from '@/components/invest-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/date';
import { formatCents } from '@/lib/money';
import { paymentLabels, type PaymentOptions, type PaymentStatus } from '@/lib/payment';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Investments',
        href: '/investments',
    },
];

type Withdrawal = {
    id: number;
    amount: number;
    usdt_address: string | null;
    status: 'pending' | 'approved' | 'paid' | 'rejected';
    rejection_reason: string | null;
    created_at: string;
};

type Investment = {
    id: number;
    amount: number;
    principal: number;
    annual_rate: string;
    started_on: string;
    locked_until: string;
    next_payout_on: string;
    is_locked: boolean;
    is_closed: boolean;
    accrued_returns: number;
    returns_paid: number;
    added_by_team: boolean;
    payment_reference: string | null;
    withdrawable: number;
    withdrawals: Withdrawal[];
};

type InvestmentsProps = {
    minimumInvestment: number;
    investorRate: string;
    lockDays: number;
    paymentOptions: PaymentOptions;
    payments: { id: number; amount: number; status: PaymentStatus }[];
    investments: Investment[];
};

const withdrawalLabels: Record<Withdrawal['status'], string> = {
    pending: 'Waiting for approval',
    approved: 'Approved, waiting for funds',
    paid: 'Approved, see Payouts',
    rejected: 'Rejected',
};

function InvestmentCard({ investment }: { investment: Investment }) {
    const status = investment.is_closed ? 'Closed' : investment.is_locked ? `Locked until ${formatDate(investment.locked_until)}` : 'Unlocked';

    return (
        <li className="bg-card space-y-5 rounded-2xl border p-5">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h3 className="font-medium">
                    {formatCents(investment.amount)} at {investment.annual_rate}%
                </h3>
                <Badge variant={investment.is_closed ? 'outline' : 'secondary'}>{status}</Badge>
            </div>

            <dl className="grid grid-cols-2 gap-4 sm:grid-cols-3">
                <Detail label="Still invested" value={formatCents(investment.principal)} />
                <Detail label="Returns paid" value={formatCents(investment.returns_paid)} />
                <Detail label="Returns building up" value={formatCents(investment.accrued_returns)} />
                <Detail label="Started" value={formatDate(investment.started_on)} />
                {!investment.is_closed && <Detail label="Next payout" value={formatDate(investment.next_payout_on)} />}
            </dl>

            {investment.added_by_team && (
                <p className="text-muted-foreground text-sm">
                    Added for you by our team{investment.payment_reference && `, payment reference ${investment.payment_reference}`}.
                </p>
            )}

            {investment.withdrawals.length > 0 && (
                <div>
                    <h4 className="mb-2 text-sm font-medium">Withdrawal requests</h4>
                    <ul className="space-y-2 text-sm">
                        {investment.withdrawals.map((withdrawal) => (
                            <li key={withdrawal.id} className="flex flex-wrap justify-between gap-x-4">
                                <span className="tabular-nums">{formatCents(withdrawal.amount)}</span>
                                <span className="text-muted-foreground">
                                    {withdrawalLabels[withdrawal.status]}
                                    {withdrawal.rejection_reason && `: ${withdrawal.rejection_reason}`}
                                </span>
                                {withdrawal.usdt_address && (
                                    <span className="text-muted-foreground w-full break-all">To {withdrawal.usdt_address}</span>
                                )}
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            {!investment.is_locked && investment.withdrawable > 0 && (
                <AmountForm
                    id={`withdraw-${investment.id}`}
                    label="Withdraw ($)"
                    button="Request withdrawal"
                    action={route('investments.withdrawals.store', investment.id)}
                    max={investment.withdrawable}
                    withAddress
                />
            )}
        </li>
    );
}

export default function Investments({ minimumInvestment, investorRate, lockDays, paymentOptions, payments, investments }: InvestmentsProps) {
    const total = (field: 'principal' | 'returns_paid' | 'accrued_returns') =>
        formatCents(investments.reduce((sum, investment) => sum + investment[field], 0));

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Investments" />

            <div className="max-w-4xl space-y-10 px-4 py-6">
                <div>
                    <Heading
                        title="Investments"
                        description={`New investments earn ${investorRate}% a year, paid every month, and are locked for ${lockDays} days.`}
                    />
                    <BalanceCard
                        label="Total invested"
                        value={total('principal')}
                        details={[
                            { label: 'Returns paid to you', value: total('returns_paid') },
                            { label: 'Building up', value: total('accrued_returns') },
                        ]}
                    >
                        <InvestDialog
                            rate={investorRate}
                            lockDays={lockDays}
                            minimum={minimumInvestment}
                            payment={paymentOptions}
                            className="max-sm:flex-1"
                        />
                        <Button className="bg-white text-[#3b0a50] hover:bg-[#f3edf6] max-sm:flex-1" asChild>
                            <Link href={route('wallet.show')}>See payouts</Link>
                        </Button>
                    </BalanceCard>
                </div>

                {payments.length > 0 && (
                    <section>
                        <h3 className="mb-3 text-lg font-semibold">Payments in progress</h3>
                        <ul className="bg-card divide-y overflow-hidden rounded-2xl border">
                            {payments.map((payment) => (
                                <li key={payment.id}>
                                    <Link
                                        href={route('payments.show', payment.id)}
                                        className="hover:bg-accent focus-visible:bg-accent flex items-center gap-4 p-4 outline-hidden"
                                    >
                                        <span className="font-medium tabular-nums">{formatCents(payment.amount)}</span>
                                        <span className="text-muted-foreground ml-auto text-right text-sm">{paymentLabels[payment.status]}</span>
                                        <ChevronRight className="text-muted-foreground size-5 shrink-0" aria-hidden="true" />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                {investments.length === 0 ? (
                    <p className="text-muted-foreground bg-card rounded-2xl border p-6 text-sm">
                        No investments yet. Choose Invest to make your first one.
                    </p>
                ) : (
                    <ul className="space-y-4">
                        {investments.map((investment) => (
                            <InvestmentCard key={investment.id} investment={investment} />
                        ))}
                    </ul>
                )}
            </div>
        </AppLayout>
    );
}
