import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/react';

import { DataTable, type DataColumn } from '@/components/data-table';
import { Detail } from '@/components/detail';
import Heading from '@/components/heading';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/date';
import { formatCents } from '@/lib/money';

type Investment = {
    id: number;
    amount: number;
    principal: number;
    commission_paid: number;
    started_on: string;
};

type ReferralProps = {
    referredUser: { id: number; name: string; created_at: string };
    investments: Investment[];
};

const investmentColumns: DataColumn<Investment>[] = [
    { header: 'Invested on', cell: (investment) => formatDate(investment.started_on) },
    { header: 'Amount', cell: (investment) => formatCents(investment.amount), numeric: true },
    {
        header: 'Still invested',
        cell: (investment) => (investment.principal > 0 ? formatCents(investment.principal) : 'Fully withdrawn'),
        numeric: true,
    },
    { header: 'Commission paid to you', cell: (investment) => formatCents(investment.commission_paid), numeric: true },
];

export default function Referral({ referredUser, investments }: ReferralProps) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Referrals', href: '/sponsor/referrals' },
        { title: referredUser.name, href: `/sponsor/referrals/${referredUser.id}` },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={referredUser.name} />

            <div className="max-w-3xl space-y-8 px-4 py-6">
                <div>
                    <Heading title={referredUser.name} description={`Joined ${formatDate(referredUser.created_at)}`} />
                    <dl className="grid grid-cols-2 gap-4">
                        <Detail
                            label="Invested now"
                            value={formatCents(investments.reduce((total, investment) => total + investment.principal, 0))}
                        />
                        <Detail
                            label="Commission paid to you"
                            value={formatCents(investments.reduce((total, investment) => total + investment.commission_paid, 0))}
                        />
                    </dl>
                </div>

                <section>
                    <h3 className="mb-3 text-lg font-semibold">Investment history</h3>
                    {investments.length === 0 ? (
                        <p className="bg-card text-muted-foreground rounded-2xl border p-6">No investments yet.</p>
                    ) : (
                        <DataTable columns={investmentColumns} rows={investments} rowKey={(investment) => investment.id} />
                    )}
                </section>
            </div>
        </AppLayout>
    );
}
