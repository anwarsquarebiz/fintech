import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { useState } from 'react';

import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/date';
import { formatCents } from '@/lib/money';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Referrals',
        href: '/sponsor/referrals',
    },
];

type ReferredUser = {
    id: number;
    name: string;
    created_at: string;
    invested: number;
};

export default function Referrals({ referralUrl, referredUsers }: { referralUrl: string; referredUsers: ReferredUser[] }) {
    const totalInvested = referredUsers.reduce((total, user) => total + user.invested, 0);
    const [copyStatus, setCopyStatus] = useState('');

    const copyLink = async () => {
        try {
            await navigator.clipboard.writeText(referralUrl);
            setCopyStatus('Link copied');
        } catch {
            setCopyStatus('Could not copy. Select the link and copy it yourself.');
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Referrals" />

            <div className="space-y-10 px-4 py-6">
                <div className="max-w-3xl">
                    <Heading title="Referrals" description="Share your link. Anyone who signs up through it is linked to you." />

                    <div className="grid gap-2">
                        <Label htmlFor="referral-url">Your referral link</Label>
                        <div className="flex gap-2 max-sm:flex-col">
                            <Input id="referral-url" readOnly value={referralUrl} onFocus={(e) => e.target.select()} />
                            <Button type="button" onClick={copyLink}>
                                Copy link
                            </Button>
                        </div>
                        <p role="status" className="text-muted-foreground min-h-5 text-sm">
                            {copyStatus}
                        </p>
                    </div>
                </div>

                <div className="max-w-3xl">
                    <div className="mb-3 flex flex-wrap items-baseline justify-between gap-x-4">
                        <h3 className="text-base font-medium">Your users ({referredUsers.length})</h3>
                        {referredUsers.length > 0 && (
                            <p className="text-muted-foreground text-sm tabular-nums">{formatCents(totalInvested)} invested in total</p>
                        )}
                    </div>

                    {referredUsers.length === 0 ? (
                        <p className="text-muted-foreground bg-card rounded-2xl border p-6 text-sm">No one has signed up through your link yet.</p>
                    ) : (
                        <ul className="bg-card divide-y overflow-hidden rounded-2xl border text-sm">
                            {referredUsers.map((user) => (
                                <li key={user.id}>
                                    <Link
                                        href={route('sponsor.referrals.show', user.id)}
                                        className="hover:bg-accent focus-visible:bg-accent flex items-center gap-4 px-4 py-3 outline-hidden"
                                    >
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate font-medium">{user.name}</p>
                                            <p className="text-muted-foreground">Joined {formatDate(user.created_at)}</p>
                                        </div>
                                        {user.invested > 0 ? (
                                            <div className="shrink-0 text-right">
                                                <p className="font-medium tabular-nums">{formatCents(user.invested)}</p>
                                                <p className="text-muted-foreground">invested</p>
                                            </div>
                                        ) : (
                                            <p className="text-muted-foreground shrink-0">Nothing invested</p>
                                        )}
                                        <ChevronRight className="text-muted-foreground size-5 shrink-0" aria-hidden="true" />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
