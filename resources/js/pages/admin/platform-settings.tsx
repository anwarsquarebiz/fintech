import { type BreadcrumbItem } from '@/types';
import { Transition } from '@headlessui/react';
import { Head, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Rates',
        href: '/admin/platform-settings',
    },
];

type PlatformSettings = {
    investor_rate: string;
    investor_rate_cap: string;
    borrower_rate: string;
    borrower_rate_cap: string;
    sponsor_share: string;
    investment_lock_days: string | number;
    minimum_investment: string | number;
    borrowing_limit: string | number;
};

const fields: { name: keyof PlatformSettings; label: string; help: string; min?: number; max?: number; step?: string }[] = [
    { name: 'investor_rate', label: 'Investor rate (% per year)', help: 'What investors earn on new investments.' },
    { name: 'investor_rate_cap', label: 'Investor rate limit (%)', help: 'The investor rate cannot be set above this.' },
    { name: 'borrower_rate', label: 'Borrower rate (% per year)', help: 'What borrowers pay on new loans.' },
    { name: 'borrower_rate_cap', label: 'Borrower rate limit (%)', help: 'The borrower rate cannot be set above this.' },
    {
        name: 'sponsor_share',
        label: 'Sponsor share (% of the spread)',
        help: 'Paid on the invested amount, whether or not it is lent. Applies to new investments.',
    },
    {
        name: 'investment_lock_days',
        label: 'Investment lock period (days)',
        help: 'How long new investments stay locked before they can be withdrawn.',
        max: 3650,
        step: '1',
    },
    {
        name: 'minimum_investment',
        label: 'Minimum investment ($)',
        help: 'The least an investor can put in at a time. Shown on the landing page.',
        min: 1,
        max: 100000,
        step: '1',
    },
    {
        name: 'borrowing_limit',
        label: 'Borrowing limit per user ($)',
        help: 'The most one user can owe, including applications. Existing loans are not affected.',
        max: 10000000,
        step: '1',
    },
];

export default function PlatformSettings({ settings }: { settings: PlatformSettings }) {
    const { data, setData, put, errors, processing, recentlySuccessful } = useForm<PlatformSettings>(settings);

    const spread = Number(data.borrower_rate) - Number(data.investor_rate);
    const sponsorCut = (spread * Number(data.sponsor_share)) / 100;

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        put(route('admin.platform-settings.update'), { preserveScroll: true });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Rates" />

            <div className="px-4 py-6">
                <Heading
                    title="Rates"
                    description="Set what investors earn, what borrowers pay, how the difference is shared, and the terms for new investments"
                />

                <form onSubmit={submit} className="max-w-3xl space-y-6">
                    <div className="grid gap-6 sm:grid-cols-2">
                        {fields.map((field) => (
                            <div key={field.name} className="grid content-start gap-2">
                                <Label htmlFor={field.name}>{field.label}</Label>
                                <Input
                                    id={field.name}
                                    type="number"
                                    min={field.min ?? 0}
                                    max={field.max ?? 100}
                                    step={field.step ?? '0.01'}
                                    required
                                    value={data[field.name]}
                                    onChange={(e) => setData(field.name, e.target.value)}
                                    aria-describedby={`${field.name}-help`}
                                />
                                <p id={`${field.name}-help`} className="text-muted-foreground text-sm">
                                    {field.help}
                                </p>
                                <InputError message={errors[field.name]} />
                            </div>
                        ))}
                    </div>

                    <p className="bg-card rounded-2xl border p-4 text-sm">
                        Spread: <strong>{spread.toFixed(2)}%</strong>. The sponsor gets <strong>{sponsorCut.toFixed(2)}%</strong> and admin keeps{' '}
                        <strong>{(spread - sponsorCut).toFixed(2)}%</strong>. If the investor has no sponsor, admin keeps it all.
                    </p>

                    <div className="flex items-center gap-4">
                        <Button disabled={processing}>Save</Button>

                        <Transition
                            show={recentlySuccessful}
                            enter="transition ease-in-out"
                            enterFrom="opacity-0"
                            leave="transition ease-in-out"
                            leaveTo="opacity-0"
                        >
                            <p className="text-muted-foreground text-sm">Saved</p>
                        </Transition>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
