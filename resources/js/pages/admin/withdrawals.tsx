import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/react';

import Heading from '@/components/heading';
import { ReviewActions } from '@/components/review-actions';
import { TransferCard, type Transfer } from '@/components/transfer-card';
import AppLayout from '@/layouts/app-layout';
import { formatCents } from '@/lib/money';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Withdrawals',
        href: '/admin/withdrawals',
    },
];

type Withdrawal = {
    id: number;
    investor: string;
    amount: number;
    usdt_address: string | null;
    status: 'pending' | 'approved' | 'paid' | 'rejected';
    rejection_reason: string | null;
    created_at: string;
};

type WithdrawalsProps = {
    poolBalance: number;
    openTransfers: Transfer[];
    recentTransfers: Transfer[];
    openWithdrawals: Withdrawal[];
    recentWithdrawals: Withdrawal[];
};

export default function Withdrawals({ poolBalance, openTransfers, recentTransfers, openWithdrawals, recentWithdrawals }: WithdrawalsProps) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Withdrawals" />

            <div className="max-w-4xl space-y-10 px-4 py-6">
                <div>
                    <Heading title="Withdrawals" description="Approve money leaving an investment first. It then joins the USDT transfers to send." />
                    <p className="text-muted-foreground text-sm">Cash in the pool</p>
                    <p className="text-3xl font-semibold tabular-nums">{formatCents(poolBalance)}</p>
                </div>

                <div>
                    <h3 className="mb-3 text-base font-medium">USDT to send</h3>
                    {openTransfers.length === 0 ? (
                        <p className="text-muted-foreground bg-card rounded-2xl border p-6 text-sm">Nothing to send.</p>
                    ) : (
                        <ul className="space-y-4">
                            {openTransfers.map((transfer) => (
                                <TransferCard key={transfer.id} transfer={transfer} />
                            ))}
                        </ul>
                    )}
                </div>

                <div>
                    <h3 className="mb-1 text-base font-medium">Investment withdrawals to approve</h3>
                    <p className="text-muted-foreground mb-3 text-sm">If the pool is short of cash, approved requests wait, oldest first.</p>

                    {openWithdrawals.length === 0 ? (
                        <p className="text-muted-foreground bg-card rounded-2xl border p-6 text-sm">No requests to review.</p>
                    ) : (
                        <ul className="bg-card divide-y rounded-2xl border">
                            {openWithdrawals.map((withdrawal) => (
                                <li key={withdrawal.id} className="flex flex-wrap items-center justify-between gap-4 p-4">
                                    <div>
                                        <p className="font-medium tabular-nums">{formatCents(withdrawal.amount)}</p>
                                        <p className="text-muted-foreground text-sm">
                                            {withdrawal.investor}, requested {new Date(withdrawal.created_at).toLocaleDateString('en-IN')}
                                        </p>
                                        <p className="text-muted-foreground text-sm break-all">
                                            {withdrawal.usdt_address
                                                ? `To ${withdrawal.usdt_address}`
                                                : 'No address given. The money goes to their Payouts balance.'}
                                        </p>
                                    </div>
                                    {withdrawal.status === 'pending' ? (
                                        <ReviewActions
                                            approveUrl={route('admin.withdrawals.approve', withdrawal.id)}
                                            rejectUrl={route('admin.withdrawals.reject', withdrawal.id)}
                                        />
                                    ) : (
                                        <p className="text-muted-foreground text-sm">Approved, waiting for pool cash</p>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                {recentTransfers.length > 0 && (
                    <div>
                        <h3 className="mb-3 text-base font-medium">Recent transfers</h3>
                        <ul className="bg-card divide-y rounded-2xl border text-sm">
                            {recentTransfers.map((transfer) => (
                                <li key={transfer.id} className="px-4 py-3">
                                    <p>
                                        {transfer.recipient}, <span className="tabular-nums">{formatCents(transfer.amount)}</span>
                                    </p>
                                    <p className="text-muted-foreground break-all">
                                        {transfer.status === 'paid' ? `Sent, ${transfer.transaction_hash}` : `Rejected: ${transfer.rejection_reason}`}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}

                {recentWithdrawals.length > 0 && (
                    <div>
                        <h3 className="mb-3 text-base font-medium">Recent investment decisions</h3>
                        <ul className="bg-card divide-y rounded-2xl border text-sm">
                            {recentWithdrawals.map((withdrawal) => (
                                <li key={withdrawal.id} className="flex flex-wrap justify-between gap-x-4 px-4 py-3">
                                    <span>
                                        {withdrawal.investor}, <span className="tabular-nums">{formatCents(withdrawal.amount)}</span>
                                    </span>
                                    <span className="text-muted-foreground">
                                        {withdrawal.status === 'paid' ? 'Approved' : `Rejected: ${withdrawal.rejection_reason}`}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
