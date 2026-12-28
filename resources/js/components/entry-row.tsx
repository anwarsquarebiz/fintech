import { formatCents } from '@/lib/money';
import { cn } from '@/lib/utils';
import { entryLabels, formatChange, formatTime, type WalletEntry } from '@/lib/wallet';

export function EntryRow({ entry }: { entry: WalletEntry }) {
    return (
        <div className="flex justify-between gap-4">
            <div className="min-w-0">
                <p className="font-medium">{entryLabels[entry.type]}</p>
                <p className="text-muted-foreground text-sm">{formatTime(entry.created_at)}</p>
            </div>
            <div className="shrink-0 text-right whitespace-nowrap tabular-nums">
                <p className={cn('font-medium', entry.amount > 0 && 'text-positive')}>{formatChange(entry.amount)}</p>
                <p className="text-muted-foreground text-sm">{formatCents(entry.balance_after)}</p>
            </div>
        </div>
    );
}
