import { useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatCents } from '@/lib/money';

interface AmountFormProps {
    id: string;
    label: string;
    button: string;
    action: string;
    /** The largest amount that makes sense, in cents. */
    max?: number;
    variant?: 'default' | 'outline';
    /** Also ask for the USDT address to send the money to. */
    withAddress?: boolean;
}

export function AmountForm({ id, label, button, action, max, variant = 'default', withAddress = false }: AmountFormProps) {
    const { data, setData, post, errors, processing, reset } = useForm({ amount: '', usdt_address: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(action, { preserveScroll: true, onSuccess: () => reset() });
    };

    return (
        <form onSubmit={submit} className="grid max-w-md gap-2">
            <Label htmlFor={id}>{label}</Label>
            <div className="flex flex-wrap gap-2">
                <Input
                    id={id}
                    className="min-w-40 flex-1 grow-[99]"
                    type="number"
                    min="1"
                    max="1000000"
                    step="0.01"
                    required
                    value={data.amount}
                    onChange={(e) => setData('amount', e.target.value)}
                />
                {!withAddress && (
                    <Button variant={variant} className="max-sm:grow" disabled={processing}>
                        {button}
                    </Button>
                )}
            </div>
            {max !== undefined && (
                <p className="text-muted-foreground text-sm">
                    Up to {formatCents(max)}
                    {max > 0 && (
                        <Button
                            type="button"
                            variant="link"
                            size="sm"
                            className="h-auto py-0"
                            onClick={() => setData('amount', (max / 100).toFixed(2))}
                        >
                            Use this amount
                        </Button>
                    )}
                </p>
            )}
            <InputError message={errors.amount} />
            {withAddress && (
                <>
                    <Label htmlFor={`${id}-address`} className="mt-2">
                        Your USDT (BEP20) address
                    </Label>
                    <Input
                        id={`${id}-address`}
                        placeholder="0x..."
                        pattern="0x[0-9a-fA-F]{40}"
                        title="A BEP20 address starts with 0x and has 42 characters"
                        autoComplete="off"
                        spellCheck={false}
                        required
                        value={data.usdt_address}
                        onChange={(e) => setData('usdt_address', e.target.value.trim())}
                    />
                    <p className="text-muted-foreground text-sm">
                        Use only the BNB Smart Chain (BEP20) network. Money sent to a wrong address cannot be recovered.
                    </p>
                    <InputError message={errors.usdt_address} />
                    <Button variant={variant} className="mt-1" disabled={processing}>
                        {button}
                    </Button>
                </>
            )}
        </form>
    );
}
