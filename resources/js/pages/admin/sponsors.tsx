import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

import { DataTable, type DataColumn } from '@/components/data-table';
import Heading from '@/components/heading';
import HeadingSmall from '@/components/heading-small';
import InputError from '@/components/input-error';
import { PasswordInput } from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Sponsors',
        href: '/admin/sponsors',
    },
];

type Sponsor = {
    id: number;
    name: string;
    email: string;
    referral_code: string;
    referred_users_count: number;
};

type SponsorForm = {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
};

const fields: { name: keyof SponsorForm; label: string; type: string; autoComplete: string }[] = [
    { name: 'name', label: 'Name', type: 'text', autoComplete: 'off' },
    { name: 'email', label: 'Email address', type: 'email', autoComplete: 'off' },
    { name: 'password', label: 'Password', type: 'password', autoComplete: 'new-password' },
    { name: 'password_confirmation', label: 'Confirm password', type: 'password', autoComplete: 'new-password' },
];

const sponsorColumns: DataColumn<Sponsor>[] = [
    { header: 'Name', cell: (sponsor) => sponsor.name },
    { header: 'Email', cell: (sponsor) => sponsor.email },
    { header: 'Referral code', cell: (sponsor) => <span className="font-mono">{sponsor.referral_code}</span> },
    { header: 'Users', cell: (sponsor) => sponsor.referred_users_count, numeric: true },
];

export default function Sponsors({ sponsors }: { sponsors: Sponsor[] }) {
    const { data, setData, post, errors, processing, reset } = useForm<SponsorForm>({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('admin.sponsors.store'), {
            preserveScroll: true,
            onSuccess: () => reset(),
            onError: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Sponsors" />

            <div className="space-y-10 px-4 py-6">
                <div>
                    <Heading title="Sponsors" description="Marketing managers who bring in users through their referral link" />

                    {sponsors.length === 0 ? (
                        <p className="text-muted-foreground bg-card rounded-2xl border p-6 text-sm">No sponsors yet. Add the first one below.</p>
                    ) : (
                        <DataTable columns={sponsorColumns} rows={sponsors} rowKey={(sponsor) => sponsor.id} />
                    )}
                </div>

                <form onSubmit={submit} className="max-w-3xl space-y-6">
                    <HeadingSmall
                        title="Add a sponsor"
                        description="They log in with this email and password. The referral code is created for them."
                    />

                    <div className="grid gap-6 sm:grid-cols-2">
                        {fields.map((field) => (
                            <div key={field.name} className="grid content-start gap-2">
                                <Label htmlFor={field.name}>{field.label}</Label>
                                {field.type === 'password' ? (
                                    <PasswordInput
                                        id={field.name}
                                        autoComplete={field.autoComplete}
                                        required
                                        value={data[field.name]}
                                        onChange={(e) => setData(field.name, e.target.value)}
                                    />
                                ) : (
                                    <Input
                                        id={field.name}
                                        type={field.type}
                                        autoComplete={field.autoComplete}
                                        required
                                        value={data[field.name]}
                                        onChange={(e) => setData(field.name, e.target.value)}
                                    />
                                )}
                                <InputError message={errors[field.name]} />
                            </div>
                        ))}
                    </div>

                    <Button disabled={processing}>Add sponsor</Button>
                </form>
            </div>
        </AppLayout>
    );
}
