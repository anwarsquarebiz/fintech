import { useForm } from '@inertiajs/react';
import { FormEventHandler, useState } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { formatCents } from '@/lib/money';
import { type PaymentOptions } from '@/lib/payment';

interface InvestDialogProps {
    /** Yearly rate in percent. */
    rate: string;
    lockDays: number;
    /** The smallest investment, in dollars. */
    minimum: number;
    payment: PaymentOptions;
    className?: string;
}

export function InvestDialog({ rate, lockDays, minimum, payment, className }: InvestDialogProps) {
    const [isOpen, setIsOpen] = useState(false);
    const { data, setData, post, errors, processing, reset, clearErrors } = useForm({
        amount: '',
        currency: Object.keys(payment.currencies)[0] ?? '',
    });
    const coins = Object.entries(payment.currencies);
    const amount = Number(data.amount);

    const changeOpen = (open: boolean) => {
        setIsOpen(open);

        if (!open) {
            reset();
            clearErrors();
        }
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('investments.store'), { onSuccess: () => changeOpen(false) });
    };

    return (
        <Dialog open={isOpen} onOpenChange={changeOpen}>
            <DialogTrigger asChild>
                <Button className={className}>Invest</Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>How much do you want to invest?</DialogTitle>
                <DialogDescription>
                    You earn {Number(rate)}% a year, paid every month. The amount is locked for {lockDays} days.
                </DialogDescription>

                <form onSubmit={submit} className="space-y-5">
                    <div className="grid gap-2">
                        <Label htmlFor="new-investment-amount">Amount ($)</Label>
                        <Input
                            id="new-investment-amount"
                            className="h-14 text-2xl font-semibold md:text-2xl"
                            type="number"
                            inputMode="decimal"
                            min={minimum}
                            max="1000000"
                            step="0.01"
                            required
                            value={data.amount}
                            onChange={(e) => setData('amount', e.target.value)}
                        />
                        <p className="text-muted-foreground text-sm">Minimum ${minimum.toLocaleString('en-US')}</p>
                        <InputError message={errors.amount} />
                    </div>

                    {coins.length > 1 ? (
                        <div className="grid gap-2">
                            <Label htmlFor="payment-currency">Pay with</Label>
                            <Select value={data.currency} onValueChange={(currency) => setData('currency', currency)}>
                                <SelectTrigger id="payment-currency" className="h-11">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {coins.map(([code, name]) => (
                                        <SelectItem key={code} value={code}>
                                            {name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.currency} />
                        </div>
                    ) : (
                        <p>
                            You pay with <span className="font-medium">{coins[0]?.[1]}</span>.
                        </p>
                    )}

                    <div className="bg-muted flex items-baseline justify-between gap-4 rounded-xl p-4" aria-live="polite">
                        <span className="text-muted-foreground text-sm">Paid to you each month, about</span>
                        <span className="text-positive text-xl font-semibold tabular-nums">
                            {formatCents(Math.round((amount * Number(rate)) / 12))}
                        </span>
                    </div>

                    <Button size="lg" className="w-full" disabled={processing}>
                        {amount > 0 ? `Continue to pay ${formatCents(Math.round(amount * 100))}` : 'Continue to payment'}
                    </Button>
                    {payment.isSandbox && <p className="text-muted-foreground text-center text-sm">Test mode. Do not send real money.</p>}
                </form>
            </DialogContent>
        </Dialog>
    );
}
