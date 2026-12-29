import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { FormEventHandler, useState } from 'react';

import { Detail } from '@/components/detail';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/date';
import { formatCents } from '@/lib/money';
import { paymentLabels, type PaymentStatus } from '@/lib/payment';

type Investment = {
    id: number;
    amount: number;
    principal: number;
    annual_rate: string;
    started_on: string;
    recorded_on: string;
    recorded_by: string | null;
    payment_reference: string | null;
    admin_note: string | null;
};

type InvestorProps = {
    investor: { id: number; name: string; email: string };
    walletBalance: number;
    investorRate: string;
    lockDays: number;
    today: string;
    earliestReceivedOn: string;
    payments: { id: number; amount: number; status: PaymentStatus; gateway_id: string | null; created_at: string }[];
    investments: Investment[];
};

type InvestmentForm = {
    source: 'missed_deposit' | 'wallet';
    amount: string;
    payment_reference: string;
    received_on: string;
    note: string;
};

const sources: { value: InvestmentForm['source']; label: string; help: string }[] = [
    { value: 'missed_deposit', label: 'Missed deposit', help: 'The money reached our bank or UPI account but was never invested.' },
    { value: 'wallet', label: 'Their payouts', help: 'Reinvest money they have received and not withdrawn.' },
];

export default function Investor({
    investor,
    walletBalance,
    investorRate,
    lockDays,
    today,
    earliestReceivedOn,
    payments,
    investments,
}: InvestorProps) {
    const [isConfirming, setIsConfirming] = useState(false);
    const { data, setData, post, errors, processing, reset } = useForm<InvestmentForm>({
        source: 'missed_deposit',
        amount: '',
        payment_reference: '',
        received_on: '',
        note: '',
    });
    const isMissedDeposit = data.source === 'missed_deposit';

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Investors', href: '/admin/investors' },
        { title: investor.name, href: `/admin/investors/${investor.id}` },
    ];

    const review: FormEventHandler = (e) => {
        e.preventDefault();
        setIsConfirming(true);
    };

    const confirm = () =>
        post(route('admin.investors.investments.store', investor.id), {
            preserveScroll: true,
            onSuccess: () => reset(),
            onFinish: () => setIsConfirming(false),
        });

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={investor.name} />

            <div className="max-w-4xl space-y-8 px-4 py-6">
                <div>
                    <Heading title={investor.name} description={investor.email} />
                    <dl className="grid grid-cols-2 gap-4">
                        <Detail label="Invested" value={formatCents(investments.reduce((total, investment) => total + investment.principal, 0))} />
                        <Detail label="Available to withdraw" value={formatCents(walletBalance)} />
                    </dl>
                </div>

                <form onSubmit={review} className="bg-card space-y-5 rounded-2xl border p-5">
                    <div>
                        <h3 className="text-lg font-semibold">Invest for {investor.name}</h3>
                        <p className="text-muted-foreground text-sm">
                            Earns {investorRate}% a year and is locked for {lockDays} days, counted from{' '}
                            {isMissedDeposit ? 'the day the payment was received' : 'today'}.
                        </p>
                    </div>

                    <fieldset className="grid gap-3 sm:grid-cols-2">
                        <legend className="mb-2 text-sm font-medium">Where is the money?</legend>
                        {sources.map((source) => (
                            <label
                                key={source.value}
                                className="has-checked:border-primary has-checked:bg-primary/5 flex cursor-pointer gap-3 rounded-xl border p-4"
                            >
                                <input
                                    type="radio"
                                    name="source"
                                    value={source.value}
                                    checked={data.source === source.value}
                                    onChange={() => setData('source', source.value)}
                                    className="accent-primary mt-1 size-4 shrink-0"
                                />
                                <span>
                                    <span className="block font-medium">{source.label}</span>
                                    <span className="text-muted-foreground block text-sm">{source.help}</span>
                                </span>
                            </label>
                        ))}
                    </fieldset>
                    <InputError message={errors.source} />

                    <div className="grid gap-5 sm:grid-cols-2">
                        <div className="grid content-start gap-2">
                            <Label htmlFor="amount">Amount ($)</Label>
                            <Input
                                id="amount"
                                type="number"
                                min="1"
                                max="1000000"
                                step="0.01"
                                required
                                value={data.amount}
                                onChange={(e) => setData('amount', e.target.value)}
                            />
                            <InputError message={errors.amount} />
                        </div>

                        {isMissedDeposit && (
                            <div className="grid content-start gap-2">
                                <Label htmlFor="payment_reference">Bank or UPI reference (optional)</Label>
                                <Input
                                    id="payment_reference"
                                    maxLength={64}
                                    autoComplete="off"
                                    value={data.payment_reference}
                                    onChange={(e) => setData('payment_reference', e.target.value)}
                                />
                                <InputError message={errors.payment_reference} />
                            </div>
                        )}

                        {isMissedDeposit && (
                            <div className="grid content-start gap-2">
                                <Label htmlFor="received_on">Payment received on</Label>
                                <Input
                                    id="received_on"
                                    type="date"
                                    min={earliestReceivedOn}
                                    max={today}
                                    required
                                    value={data.received_on}
                                    onChange={(e) => setData('received_on', e.target.value)}
                                />
                                <p className="text-muted-foreground text-sm">The date on your bank or UPI statement, up to 30 days ago</p>
                                <InputError message={errors.received_on} />
                            </div>
                        )}
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="note">Reason (optional, only admins see this)</Label>
                        <Input id="note" maxLength={255} value={data.note} onChange={(e) => setData('note', e.target.value)} />
                        <InputError message={errors.note} />
                    </div>

                    <Button className="max-sm:w-full">Review investment</Button>
                </form>

                <section>
                    <h3 className="mb-3 text-lg font-semibold">Investments</h3>
                    {investments.length === 0 ? (
                        <p className="bg-card text-muted-foreground rounded-2xl border p-6">No investments yet.</p>
                    ) : (
                        <ul className="bg-card divide-y rounded-2xl border">
                            {investments.map((investment) => (
                                <li key={investment.id} className="space-y-1 p-4">
                                    <div className="flex flex-wrap justify-between gap-x-4">
                                        <p className="font-medium tabular-nums">
                                            {formatCents(investment.amount)} at {investment.annual_rate}%
                                        </p>
                                        <p className="text-muted-foreground text-sm">{formatDate(investment.started_on)}</p>
                                    </div>
                                    {(investment.recorded_by || investment.admin_note) && (
                                        <p className="text-muted-foreground text-sm break-words">
                                            Added by {investment.recorded_by ?? 'a former admin'} on {formatDate(investment.recorded_on)}
                                            {investment.payment_reference && `, reference ${investment.payment_reference}`}. {investment.admin_note}
                                        </p>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                {payments.length > 0 && (
                    <section>
                        <h3 className="mb-3 text-lg font-semibold">Recent payments</h3>
                        <ul className="bg-card divide-y rounded-2xl border">
                            {payments.map((payment) => (
                                <li key={payment.id} className="flex flex-wrap justify-between gap-x-4 p-4">
                                    <div>
                                        <p className="font-medium tabular-nums">{formatCents(payment.amount)}</p>
                                        <p className="text-muted-foreground text-sm">
                                            {formatDate(payment.created_at)}, NOWPayments ID {payment.gateway_id}
                                        </p>
                                    </div>
                                    <p className="text-sm">{paymentLabels[payment.status]}</p>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </div>

            <Dialog open={isConfirming} onOpenChange={setIsConfirming}>
                <DialogContent>
                    <DialogTitle>
                        Invest {formatCents(Math.round(Number(data.amount) * 100))} for {investor.name}?
                    </DialogTitle>
                    <DialogDescription>
                        {isMissedDeposit
                            ? `Check that ${data.payment_reference ? `payment ${data.payment_reference}` : 'the payment'} reached our account on ${data.received_on && formatDate(data.received_on)}. The amount is invested, earning from that date.`
                            : 'The amount is taken from their available balance and invested straight away.'}{' '}
                        It is locked for {lockDays} days{isMissedDeposit && ' from that date'} and cannot be undone here.
                        {isMissedDeposit &&
                            !data.payment_reference.trim() &&
                            ' There is no reference, so check the list below first: we cannot tell if this payment was already added.'}
                    </DialogDescription>
                    <DialogFooter className="gap-2">
                        <Button type="button" variant="outline" onClick={() => setIsConfirming(false)}>
                            Go back
                        </Button>
                        <Button type="button" onClick={confirm} disabled={processing}>
                            Invest now
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
