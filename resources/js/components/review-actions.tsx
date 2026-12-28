import { useForm } from '@inertiajs/react';
import { FormEventHandler, useId, useState } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export function ReviewActions({ approveUrl, rejectUrl }: { approveUrl: string; rejectUrl: string }) {
    const reasonId = useId();
    const [isRejecting, setIsRejecting] = useState(false);
    const { data, setData, post, errors, processing } = useForm({ reason: '' });
    const reviewError = (errors as Record<string, string | undefined>).review;

    const approve = () => post(approveUrl, { preserveScroll: true });

    const reject: FormEventHandler = (e) => {
        e.preventDefault();

        post(rejectUrl, { preserveScroll: true });
    };

    if (isRejecting) {
        return (
            <form onSubmit={reject} className="grid w-full gap-2">
                <Label htmlFor={reasonId}>Reason, shown to the user</Label>
                <div className="flex flex-wrap gap-2">
                    <Input
                        id={reasonId}
                        className="min-w-48 flex-1"
                        maxLength={255}
                        required
                        autoFocus
                        value={data.reason}
                        onChange={(e) => setData('reason', e.target.value)}
                    />
                    <Button variant="destructive" disabled={processing}>
                        Reject
                    </Button>
                    <Button type="button" variant="ghost" onClick={() => setIsRejecting(false)}>
                        Cancel
                    </Button>
                </div>
                <InputError message={errors.reason ?? reviewError} />
            </form>
        );
    }

    return (
        <div className="grid gap-2 max-sm:w-full">
            <div className="flex gap-2">
                <Button size="sm" className="max-sm:h-11 max-sm:flex-1" onClick={approve} disabled={processing}>
                    Approve
                </Button>
                <Button size="sm" variant="outline" className="max-sm:h-11 max-sm:flex-1" onClick={() => setIsRejecting(true)} disabled={processing}>
                    Reject
                </Button>
            </div>
            <InputError message={reviewError} />
        </div>
    );
}
