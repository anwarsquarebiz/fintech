import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/react';

import { AmountForm } from '@/components/amount-form';
import { Detail } from '@/components/detail';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/date';
import { formatCents } from '@/lib/money';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Loans',
        href: '/loans',
    },
];

type Loan = {
    id: number;
    amount: number;
    principal: number;
    annual_rate: string;
    status: 'pending' | 'active' | 'repaid' | 'rejected';
    rejection_reason: string | null;
    started_on: string | null;
    next_due_on: string | null;
    accrued_interest: number;
    interest_due: number;
    interest_paid: number;
    payoff_amount: number;
};

type LoansProps = {
    walletBalance: number;
    borrowerRate: string;
    canApply: boolean;
    remainingLimit: number;
    loans: Loan[];
};

const statusLabels: Record<Loan['status'], string> = {
    pending: 'Waiting for approval',
    active: 'Active',
    repaid: 'Repaid',
    rejected: 'Rejected',
};

function LoanCard({ loan }: { loan: Loan }) {
    const isActive = loan.status === 'active';
    const isOverdue = isActive && loan.interest_due > 0;

    return (
        <li className="bg-card space-y-5 rounded-2xl border p-5">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h3 className="font-medium">
                    {formatCents(loan.amount)} at {loan.annual_rate}%
                </h3>
                <Badge variant={isOverdue ? 'destructive' : isActive ? 'secondary' : 'outline'}>
                    {isOverdue ? 'Interest overdue' : statusLabels[loan.status]}
                </Badge>
            </div>

            {loan.rejection_reason && <p className="text-muted-foreground text-sm">{loan.rejection_reason}</p>}

            {isOverdue && (
                <p className="text-sm">
                    You owe {formatCents(loan.interest_due)} in overdue interest. Add money on the Payouts page and it is collected automatically, or
                    repay it here.
                </p>
            )}

            {(isActive || loan.status === 'repaid') && (
                <dl className="grid grid-cols-2 gap-4 sm:grid-cols-3">
                    <Detail label="Still borrowed" value={formatCents(loan.principal)} />
                    <Detail label="Interest paid" value={formatCents(loan.interest_paid)} />
                    {isActive && <Detail label="Interest building up" value={formatCents(loan.accrued_interest)} />}
                    {loan.started_on && <Detail label="Started" value={formatDate(loan.started_on)} />}
                    {isActive && loan.next_due_on && <Detail label="Next interest due" value={formatDate(loan.next_due_on)} />}
                    {isActive && <Detail label="To close today" value={formatCents(loan.payoff_amount)} />}
                </dl>
            )}

            {isActive && (
                <AmountForm
                    id={`repay-${loan.id}`}
                    label="Repay from your available balance ($)"
                    button="Repay"
                    action={route('loans.repayments.store', loan.id)}
                    max={loan.payoff_amount}
                />
            )}
        </li>
    );
}

export default function Loans({ walletBalance, borrowerRate, canApply, remainingLimit, loans }: LoansProps) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Loans" />

            <div className="max-w-4xl space-y-10 px-4 py-6">
                <div>
                    <Heading
                        title="Loans"
                        description={
                            canApply
                                ? `New loans cost ${borrowerRate}% a year. You pay only the interest each month, and repay the loan whenever you like.`
                                : 'You pay only the interest each month, and repay the loan whenever you like.'
                        }
                    />
                    {canApply && (
                        <AmountForm id="loan-amount" label="Apply for a loan ($)" button="Apply" action={route('loans.store')} max={remainingLimit} />
                    )}
                    <p className="text-muted-foreground mt-4 text-sm">
                        Interest is taken from your available balance on the due date. Available now: {formatCents(walletBalance)}
                    </p>
                </div>

                {loans.length === 0 ? (
                    <p className="text-muted-foreground bg-card rounded-2xl border p-6 text-sm">No loans yet.</p>
                ) : (
                    <ul className="space-y-4">
                        {loans.map((loan) => (
                            <LoanCard key={loan.id} loan={loan} />
                        ))}
                    </ul>
                )}
            </div>
        </AppLayout>
    );
}
