import { Check, Copy } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';

/** A value the user has to copy exactly, such as an address. */
export function CopyField({ label, value }: { label: string; value: string }) {
    const [isCopied, setIsCopied] = useState(false);

    const copy = async () => {
        await navigator.clipboard.writeText(value);
        setIsCopied(true);
        setTimeout(() => setIsCopied(false), 2000);
    };

    return (
        <div>
            <p className="text-muted-foreground text-sm">{label}</p>
            <div className="mt-1 flex items-center gap-3">
                <p className="min-w-0 flex-1 font-medium break-all">{value}</p>
                <Button type="button" variant="outline" size="sm" onClick={copy} aria-label={`Copy ${label.toLowerCase()}`}>
                    {isCopied ? <Check /> : <Copy />}
                    {isCopied ? 'Copied' : 'Copy'}
                </Button>
            </div>
        </div>
    );
}
