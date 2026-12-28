import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';

import { BalanceCard } from '@/components/balance-card';
import { Detail } from '@/components/detail';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatCents } from '@/lib/money';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];

type DashboardProps = {
    walletBalance: number;
    userCount: number;
    invested: number;
    commissionPaid: number;
    commissionBuilding: number;
};

export default function Dashboard({ walletBalance, userCount, invested, commissionPaid, commissionBuilding }: DashboardProps) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dashboard" />

            <div className="max-w-4xl space-y-6 px-4 py-6">
                <Heading title="Dashboard" description="You earn commission every month on what your users have invested" />

                <BalanceCard
                    label="Commission received"
                    value={formatCents(commissionPaid)}
                    details={[
                        { label: 'Building up', value: formatCents(commissionBuilding) },
                        { label: 'Available to withdraw', value: formatCents(walletBalance) },
                    ]}
                >
                    <Button className="max-sm:flex-1" asChild>
                        <Link href={route('sponsor.referrals.index')}>Share your link</Link>
                    </Button>
                    <Button className="bg-white text-[#3b0a50] hover:bg-[#f3edf6] max-sm:flex-1" asChild>
                        <Link href={route('wallet.show')}>Withdraw</Link>
                    </Button>
                </BalanceCard>

                <dl className="bg-card grid grid-cols-2 gap-4 rounded-2xl border p-5">
                    <Detail label="Your users" value={String(userCount)} />
                    <Detail label="Invested by your users" value={formatCents(invested)} />
                </dl>
            </div>
        </AppLayout>
    );
}
