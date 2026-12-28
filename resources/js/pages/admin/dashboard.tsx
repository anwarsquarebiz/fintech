import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/react';

import { BalanceCard } from '@/components/balance-card';
import { DataTable, type DataColumn } from '@/components/data-table';
import { Detail } from '@/components/detail';
import Heading from '@/components/heading';
import AppLayout from '@/layouts/app-layout';
import { formatCents } from '@/lib/money';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];

type Month = {
    month: string;
    interest_received: number;
    returns_paid: number;
    commission_paid: number;
    net: number;
};

type Position = {
    invested: number;
    lent: number;
    idle_cash: number;
    returns_owed: number;
    commission_owed: number;
    interest_building: number;
    interest_overdue: number;
};

function formatMonth(month: string): string {
    return new Date(month).toLocaleDateString('en-IN', { month: 'long', year: 'numeric', timeZone: 'UTC' });
}

function formatNet(net: number): string {
    if (net === 0) {
        return formatCents(0);
    }

    return `${net > 0 ? 'Profit' : 'Loss'} ${formatCents(Math.abs(net))}`;
}

const monthColumns: DataColumn<Month>[] = [
    { header: 'Month', cell: (month) => formatMonth(month.month) },
    { header: 'From borrowers', cell: (month) => formatCents(month.interest_received), numeric: true },
    { header: 'To investors', cell: (month) => formatCents(month.returns_paid), numeric: true },
    { header: 'To sponsors', cell: (month) => formatCents(month.commission_paid), numeric: true },
    { header: 'Result', cell: (month) => <span className="font-medium">{formatNet(month.net)}</span>, numeric: true },
];

export default function Dashboard({ months, position }: { months: Month[]; position: Position }) {
    const [current] = months;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dashboard" />

            <div className="max-w-5xl space-y-10 px-4 py-6">
                <div>
                    <Heading title="Dashboard" description="What you received, what you paid and where the money is" />

                    <BalanceCard
                        label={`${formatMonth(current.month)} so far`}
                        value={formatNet(current.net)}
                        details={[
                            { label: 'Received from borrowers', value: formatCents(current.interest_received) },
                            { label: 'Paid to investors', value: formatCents(current.returns_paid) },
                            { label: 'Paid to sponsors', value: formatCents(current.commission_paid) },
                        ]}
                    />
                </div>

                <section>
                    <h3 className="mb-3 text-base font-medium">Month by month</h3>
                    <DataTable columns={monthColumns} rows={months} rowKey={(month) => month.month} />
                </section>

                <section className="space-y-4">
                    <h3 className="text-base font-medium">Right now</h3>
                    <dl className="bg-card grid grid-cols-2 gap-x-4 gap-y-5 rounded-2xl border p-4 sm:grid-cols-3 sm:p-5">
                        <Detail label="Invested by users" value={formatCents(position.invested)} />
                        <Detail label="Lent to borrowers" value={formatCents(position.lent)} />
                        <Detail label="Idle cash in the pool" value={formatCents(position.idle_cash)} />
                        <Detail label="Owed to investors, not yet paid" value={formatCents(position.returns_owed)} />
                        <Detail label="Owed to sponsors, not yet paid" value={formatCents(position.commission_owed)} />
                        <Detail label="Borrower interest, not yet due" value={formatCents(position.interest_building)} />
                        <Detail label="Borrower interest overdue" value={formatCents(position.interest_overdue)} />
                    </dl>
                </section>
            </div>
        </AppLayout>
    );
}
