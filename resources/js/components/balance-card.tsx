import { type ReactNode } from 'react';

interface BalanceCardProps {
    label: string;
    value: string;
    /** Smaller figures that explain the main one. */
    details: { label: string; value: string }[];
    children?: ReactNode;
}

/** The main figure of a dashboard, on the brand colour. */
export function BalanceCard({ label, value, details, children }: BalanceCardProps) {
    return (
        <section className="bg-brand rounded-3xl p-6 text-white md:p-8">
            <p className="text-[#e4d5ec]">{label}</p>
            <p className="mt-1 text-4xl font-semibold tracking-tight break-words tabular-nums md:text-5xl">{value}</p>
            <dl className="border-brand-soft mt-6 flex flex-wrap gap-x-10 gap-y-4 border-t pt-5">
                {details.map((detail) => (
                    <div key={detail.label}>
                        <dt className="text-sm text-[#e4d5ec]">{detail.label}</dt>
                        <dd className="text-lg font-semibold tabular-nums">{detail.value}</dd>
                    </div>
                ))}
            </dl>
            {children && <div className="mt-6 flex flex-wrap gap-3">{children}</div>}
        </section>
    );
}
