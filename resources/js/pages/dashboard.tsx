import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { CalendarCheck } from 'lucide-react';

import { BalanceCard } from '@/components/balance-card';
import { Detail } from '@/components/detail';
import { EntryRow } from '@/components/entry-row';
import Heading from '@/components/heading';
import { InvestDialog } from '@/components/invest-dialog';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/date';
import { formatCents } from '@/lib/money';
import { type PaymentOptions } from '@/lib/payment';
import { type WalletEntry } from '@/lib/wallet';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];

type DashboardProps = {
    investorRate: string;
    lockDays: number;
    minimumInvestment: number;
    paymentOptions: PaymentOptions;
    walletBalance: number;
    invested: number;
    returnsPaid: number;
    returnsBuilding: number;
    nextPayout: { date: string; amount: number } | null;
    recentEntries: WalletEntry[];
    borrowed: number;
    interestBuilding: number;
    interestOverdue: number;
};

export default function Dashboard(props: DashboardProps) {
    const { auth, showLoans } = usePage<SharedData>().props;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dashboard" />

            <div className="max-w-5xl space-y-6 px-4 py-6">
                <Heading title={`Hello, ${auth.user.name.split(' ')[0]}`} />

                <BalanceCard
                    label="Total invested"
                    value={formatCents(props.invested)}
                    details={[
                        { label: 'Returns paid to you', value: formatCents(props.returnsPaid) },
                        { label: 'Available to withdraw', value: formatCents(props.walletBalance) },
                    ]}
                >
                    <InvestDialog
                        rate={props.investorRate}
                        lockDays={props.lockDays}
                        minimum={props.minimumInvestment}
                        payment={props.paymentOptions}
                        className="max-sm:flex-1"
                    />
                    <Button className="bg-white text-[#3b0a50] hover:bg-[#f3edf6] max-sm:flex-1" asChild>
                        <Link href={route('wallet.show')}>Withdraw</Link>
                    </Button>
                </BalanceCard>

                <div className="grid gap-6 md:grid-cols-2">
                    <section className="bg-card rounded-2xl border p-5">
                        <h3 className="flex items-center gap-2 font-semibold">
                            <CalendarCheck className="text-growth size-5" aria-hidden="true" />
                            Next payout
                        </h3>
                        {props.nextPayout ? (
                            <>
                                <p className="text-positive mt-3 text-3xl font-semibold tabular-nums">{formatCents(props.nextPayout.amount)}</p>
                                <p className="text-muted-foreground mt-1">On {formatDate(props.nextPayout.date)}</p>
                            </>
                        ) : (
                            <p className="text-muted-foreground mt-3">Make your first investment to start getting monthly payouts.</p>
                        )}
                    </section>

                    <section className="bg-card rounded-2xl border p-5">
                        <h3 className="font-semibold">Building up</h3>
                        <p className="mt-3 text-3xl font-semibold tabular-nums">{formatCents(props.returnsBuilding)}</p>
                        <p className="text-muted-foreground mt-1">Earned since your last payout</p>
                    </section>
                </div>

                {showLoans && (
                    <section className="bg-card space-y-4 rounded-2xl border p-5">
                        <div className="flex items-center justify-between gap-4">
                            <h3 className="font-semibold">Loans</h3>
                            <Button variant="outline" size="sm" asChild>
                                <Link href={route('loans.index')}>Open loans</Link>
                            </Button>
                        </div>
                        <dl className="grid grid-cols-2 gap-4 sm:grid-cols-3">
                            <Detail label="Borrowed now" value={formatCents(props.borrowed)} />
                            <Detail label="Interest building up" value={formatCents(props.interestBuilding)} />
                            <Detail label="Interest overdue" value={formatCents(props.interestOverdue)} />
                        </dl>
                    </section>
                )}

                <section>
                    <div className="mb-3 flex items-center justify-between gap-4">
                        <h3 className="text-lg font-semibold">Recent activity</h3>
                        <Button variant="ghost" size="sm" asChild>
                            <Link href={route('wallet.show')}>See all</Link>
                        </Button>
                    </div>
                    {props.recentEntries.length === 0 ? (
                        <p className="bg-card text-muted-foreground rounded-2xl border p-6">Nothing yet. Your monthly returns will show here.</p>
                    ) : (
                        <ul className="bg-card divide-y rounded-2xl border">
                            {props.recentEntries.map((entry) => (
                                <li key={entry.id} className="p-4">
                                    <EntryRow entry={entry} />
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </AppLayout>
    );
}
