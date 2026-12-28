import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';

import { AmountForm } from '@/components/amount-form';
import { DataTable, type DataColumn } from '@/components/data-table';
import { EntryRow } from '@/components/entry-row';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/date';
import { formatCents } from '@/lib/money';
import { entryLabels, formatChange, formatTime, type WalletEntry } from '@/lib/wallet';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Payouts',
        href: '/wallet',
    },
];

type Withdrawal = {
    id: number;
    amount: number;
    usdt_address: string;
    status: 'pending' | 'paid' | 'rejected';
    transaction_hash: string | null;
    rejection_reason: string | null;
    created_at: string;
};

const withdrawalLabels: Record<Withdrawal['status'], string> = {
    pending: 'Waiting to be sent',
    paid: 'Sent',
    rejected: 'Rejected, money returned',
};

type WalletProps = {
    balance: number;
    canDeposit: boolean;
    canInvest: boolean;
    withdrawals: Withdrawal[];
    entries: {
        data: WalletEntry[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
};

const entryColumns: DataColumn<WalletEntry>[] = [
    { header: 'Date', cell: (entry) => formatTime(entry.created_at) },
    { header: 'Type', cell: (entry) => entryLabels[entry.type] },
    { header: 'Amount', cell: (entry) => formatChange(entry.amount), numeric: true },
    { header: 'Balance', cell: (entry) => formatCents(entry.balance_after), numeric: true },
];

export default function Wallet({ balance, canInvest, canDeposit, withdrawals, entries }: WalletProps) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Payouts" />

            <div className="max-w-4xl space-y-10 px-4 py-6">
                <div>
                    <Heading
                        title="Payouts"
                        description={`${canInvest ? 'Returns and money you take out of investments arrive here.' : 'Your monthly commission arrives here.'} This is a demo, so no real money is moved.`}
                    />

                    <p className="text-muted-foreground text-sm">Available to withdraw</p>
                    <p className="text-3xl font-semibold tabular-nums">{formatCents(balance)}</p>
                </div>

                <div className="grid gap-6 sm:grid-cols-2">
                    <AmountForm
                        id="withdraw-amount"
                        label="Withdraw in USDT ($)"
                        button="Request withdrawal"
                        action={route('wallet.withdraw')}
                        max={balance}
                        withAddress
                    />
                    {canInvest && (
                        <AmountForm
                            id="reinvest-amount"
                            label="Invest again ($)"
                            button="Reinvest"
                            action={route('investments.reinvest')}
                            max={balance}
                            variant="outline"
                        />
                    )}
                    {canDeposit && (
                        <AmountForm
                            id="deposit-amount"
                            label="Add money to repay your loan ($)"
                            button="Add money"
                            action={route('wallet.deposit')}
                            variant="outline"
                        />
                    )}
                </div>

                {withdrawals.length > 0 && (
                    <div>
                        <h3 className="mb-3 text-base font-medium">Withdrawals</h3>
                        <ul className="bg-card divide-y rounded-2xl border">
                            {withdrawals.map((withdrawal) => (
                                <li key={withdrawal.id} className="space-y-1 p-4">
                                    <div className="flex flex-wrap justify-between gap-x-4">
                                        <p className="font-medium tabular-nums">{formatCents(withdrawal.amount)}</p>
                                        <p className="text-sm">{withdrawalLabels[withdrawal.status]}</p>
                                    </div>
                                    <p className="text-muted-foreground text-sm break-all">
                                        {formatDate(withdrawal.created_at)}, to {withdrawal.usdt_address}
                                    </p>
                                    {withdrawal.transaction_hash && (
                                        <p className="text-muted-foreground text-sm break-all">Transaction {withdrawal.transaction_hash}</p>
                                    )}
                                    {withdrawal.rejection_reason && <p className="text-muted-foreground text-sm">{withdrawal.rejection_reason}</p>}
                                </li>
                            ))}
                        </ul>
                    </div>
                )}

                <div>
                    <h3 className="mb-3 text-base font-medium">History</h3>

                    {entries.data.length === 0 ? (
                        <p className="text-muted-foreground bg-card rounded-2xl border p-6 text-sm">No payouts yet.</p>
                    ) : (
                        <DataTable
                            columns={entryColumns}
                            rows={entries.data}
                            rowKey={(entry) => entry.id}
                            mobileRow={(entry) => <EntryRow entry={entry} />}
                        />
                    )}

                    <div className="mt-4 flex gap-2">
                        {entries.prev_page_url && (
                            <Button variant="outline" size="sm" asChild>
                                <Link href={entries.prev_page_url}>Newer</Link>
                            </Button>
                        )}
                        {entries.next_page_url && (
                            <Button variant="outline" size="sm" asChild>
                                <Link href={entries.next_page_url}>Older</Link>
                            </Button>
                        )}
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
