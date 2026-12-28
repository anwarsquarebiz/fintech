import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/react';
import { useState } from 'react';

import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/date';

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
};

export default function Referrals({ referralUrl, referredUsers }: { referralUrl: string; referredUsers: ReferredUser[] }) {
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
                    <h3 className="mb-3 text-base font-medium">Your users ({referredUsers.length})</h3>

                    {referredUsers.length === 0 ? (
                        <p className="text-muted-foreground bg-card rounded-2xl border p-6 text-sm">No one has signed up through your link yet.</p>
                    ) : (
                        <ul className="bg-card divide-y rounded-2xl border text-sm">
                            {referredUsers.map((user) => (
                                <li key={user.id} className="flex justify-between gap-4 px-4 py-3">
                                    <span>{user.name}</span>
                                    <span className="text-muted-foreground">Joined {formatDate(user.created_at)}</span>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
