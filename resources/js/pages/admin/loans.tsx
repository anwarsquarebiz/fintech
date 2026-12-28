import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/react';

import { DataTable, type DataColumn } from '@/components/data-table';
import { Detail } from '@/components/detail';
import Heading from '@/components/heading';
import { ReviewActions } from '@/components/review-actions';
import { Badge } from '@/components/ui/badge';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/date';
import { formatCents } from '@/lib/money';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Loans',
        href: '/admin/loans',
    },
];

type PendingLoan = {
    id: number;
    borrower: string;
    amount: number;
    annual_rate: string;
    already_owed: number;
    has_overdue_loan: boolean;
};

type ActiveLoan = {
    id: number;
    borrower: string;
    principal: number;
    annual_rate: string;
    interest_due: number;
    interest_paid: number;
    next_due_on: string;
};

type LoansProps = {
    lendableCash: number;
    totalLent: number;
    pendingLoans: PendingLoan[];
    activeLoans: ActiveLoan[];
};

const activeLoanColumns: DataColumn<ActiveLoan>[] = [
    { header: 'Borrower', cell: (loan) => loan.borrower },
    { header: 'Owed', cell: (loan) => formatCents(loan.principal), numeric: true },
    { header: 'Rate', cell: (loan) => `${loan.annual_rate}%`, numeric: true },
    { header: 'Interest paid', cell: (loan) => formatCents(loan.interest_paid), numeric: true },
    {
        header: 'Interest overdue',
        cell: (loan) => (loan.interest_due > 0 ? <Badge variant="destructive">{formatCents(loan.interest_due)}</Badge> : 'None'),
        numeric: true,
    },
    { header: 'Next due', cell: (loan) => formatDate(loan.next_due_on), numeric: true },
];

export default function Loans({ lendableCash, totalLent, pendingLoans, activeLoans }: LoansProps) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Loans" />

            <div className="max-w-5xl space-y-10 px-4 py-6">
                <div>
                    <Heading title="Loans" description="Review applications and follow the money that is lent out" />
                    <dl className="grid grid-cols-2 gap-4">
                        <Detail label="Cash available to lend" value={formatCents(lendableCash)} />
                        <Detail label="Lent out now" value={formatCents(totalLent)} />
                    </dl>
                </div>

                <div>
                    <h3 className="mb-3 text-base font-medium">Applications</h3>

                    {pendingLoans.length === 0 ? (
                        <p className="text-muted-foreground bg-card rounded-2xl border p-6 text-sm">No applications to review.</p>
                    ) : (
                        <ul className="bg-card divide-y rounded-2xl border">
                            {pendingLoans.map((loan) => (
                                <li key={loan.id} className="flex flex-wrap items-center justify-between gap-4 p-4">
                                    <div>
                                        <p className="font-medium tabular-nums">
                                            {formatCents(loan.amount)} at {loan.annual_rate}%
                                        </p>
                                        <p className="text-muted-foreground text-sm">
                                            {loan.borrower}, already owes {formatCents(loan.already_owed)}
                                        </p>
                                        {loan.has_overdue_loan && (
                                            <Badge variant="destructive" className="mt-1">
                                                Has overdue interest
                                            </Badge>
                                        )}
                                    </div>
                                    <ReviewActions
                                        approveUrl={route('admin.loans.approve', loan.id)}
                                        rejectUrl={route('admin.loans.reject', loan.id)}
                                    />
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                <div>
                    <h3 className="mb-3 text-base font-medium">Active loans</h3>

                    {activeLoans.length === 0 ? (
                        <p className="text-muted-foreground bg-card rounded-2xl border p-6 text-sm">No money is lent out.</p>
                    ) : (
                        <DataTable columns={activeLoanColumns} rows={activeLoans} rowKey={(loan) => loan.id} />
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
