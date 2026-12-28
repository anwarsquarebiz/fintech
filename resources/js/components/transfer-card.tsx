import { useForm } from '@inertiajs/react';
import { FormEventHandler, useState } from 'react';

import { CopyField } from '@/components/copy-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate } from '@/lib/date';
import { formatCents } from '@/lib/money';

export type Transfer = {
    id: number;
    recipient: string;
    amount: number;
    usdt_address: string;
    status: 'pending' | 'paid' | 'rejected';
    transaction_hash: string | null;
    rejection_reason: string | null;
    created_at: string;
};

/** One USDT transfer the admin has to make by hand, then record or reject. */
export function TransferCard({ transfer }: { transfer: Transfer }) {
    const [isRejecting, setIsRejecting] = useState(false);
    const { data, setData, post, errors, processing } = useForm({ transaction_hash: '', reason: '' });
    const reviewError = (errors as Record<string, string | undefined>).review;

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route(isRejecting ? 'admin.wallet-withdrawals.reject' : 'admin.wallet-withdrawals.sent', transfer.id), { preserveScroll: true });
    };

    return (
        <li className="bg-card space-y-4 rounded-2xl border p-5">
            <div>
                <p className="text-xl font-semibold tabular-nums">{formatCents(transfer.amount)}</p>
                <p className="text-muted-foreground text-sm">
                    {transfer.recipient}, requested {formatDate(transfer.created_at)}
                </p>
            </div>

            <CopyField label="USDT (BEP20) address" value={transfer.usdt_address} />

            <form onSubmit={submit} className="grid gap-2">
                {isRejecting ? (
                    <>
                        <Label htmlFor={`reason-${transfer.id}`}>Reason, shown to the user. The money returns to their balance.</Label>
                        <Input
                            id={`reason-${transfer.id}`}
                            maxLength={255}
                            required
                            autoFocus
                            value={data.reason}
                            onChange={(e) => setData('reason', e.target.value)}
                        />
                    </>
                ) : (
                    <>
                        <Label htmlFor={`hash-${transfer.id}`}>Transaction hash, after you have sent it</Label>
                        <Input
                            id={`hash-${transfer.id}`}
                            placeholder="0x..."
                            autoComplete="off"
                            spellCheck={false}
                            required
                            value={data.transaction_hash}
                            onChange={(e) => setData('transaction_hash', e.target.value.trim())}
                        />
                    </>
                )}
                <InputError message={(isRejecting ? errors.reason : errors.transaction_hash) ?? reviewError} />
                <div className="mt-1 flex flex-wrap gap-2">
                    <Button variant={isRejecting ? 'destructive' : 'default'} className="max-sm:flex-1" disabled={processing}>
                        {isRejecting ? 'Reject' : 'Mark as sent'}
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        className="max-sm:flex-1"
                        onClick={() => setIsRejecting(!isRejecting)}
                        disabled={processing}
                    >
                        {isRejecting ? 'Cancel' : 'Reject'}
                    </Button>
                </div>
            </form>
        </li>
    );
}
