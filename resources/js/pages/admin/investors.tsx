import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { FormEventHandler, useState } from 'react';

import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { formatCents } from '@/lib/money';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Investors', href: '/admin/investors' }];

type InvestorsProps = {
    search: string;
    investors: {
        data: { id: number; name: string; email: string; is_sponsor: boolean; invested: number }[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
};

export default function Investors({ search, investors }: InvestorsProps) {
    const [term, setTerm] = useState(search);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        router.get(route('admin.investors.index'), term ? { search: term } : {}, { preserveState: true });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Investors" />

            <div className="max-w-4xl space-y-6 px-4 py-6">
                <Heading title="Investors" description="Find a customer or sponsor to see their investments or add one for them" />

                <form onSubmit={submit} role="search" className="grid max-w-md gap-2">
                    <Label htmlFor="investor-search">Name or email</Label>
                    <div className="flex gap-2">
                        <Input id="investor-search" type="search" value={term} onChange={(e) => setTerm(e.target.value)} />
                        <Button>Search</Button>
                    </div>
                </form>

                {investors.data.length === 0 ? (
                    <p className="bg-card text-muted-foreground rounded-2xl border p-6">No one found.</p>
                ) : (
                    <ul className="bg-card divide-y overflow-hidden rounded-2xl border">
                        {investors.data.map((investor) => (
                            <li key={investor.id}>
                                <Link
                                    href={route('admin.investors.show', investor.id)}
                                    className="hover:bg-accent focus-visible:bg-accent flex items-center gap-4 p-4 outline-hidden"
                                >
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate font-medium">{investor.name}</span>
                                        <span className="text-muted-foreground block truncate text-sm">{investor.email}</span>
                                        {investor.is_sponsor && <span className="text-muted-foreground block text-sm">Sponsor</span>}
                                    </span>
                                    <span className="text-right">
                                        <span className="block font-medium tabular-nums">{formatCents(investor.invested)}</span>
                                        <span className="text-muted-foreground block text-sm">invested</span>
                                    </span>
                                    <ChevronRight className="text-muted-foreground size-5 shrink-0" aria-hidden="true" />
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                <div className="flex gap-2">
                    {investors.prev_page_url && (
                        <Button variant="outline" size="sm" asChild>
                            <Link href={investors.prev_page_url}>Previous</Link>
                        </Button>
                    )}
                    {investors.next_page_url && (
                        <Button variant="outline" size="sm" asChild>
                            <Link href={investors.next_page_url}>Next</Link>
                        </Button>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
