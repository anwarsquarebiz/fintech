import { type SVGAttributes } from 'react';

const ink = '#2a0639';
const stacks = [
    { x: 262, coins: 2 },
    { x: 330, coins: 4 },
    { x: 398, coins: 6 },
];
const paidDays = [2, 9];

function CoinStack({ x, coins }: { x: number; coins: number }) {
    return (
        <g stroke={ink} strokeWidth="3">
            {Array.from({ length: coins }, (_, index) => {
                const y = 352 - index * 20;

                return (
                    <g key={index}>
                        <path d={`M${x - 32} ${y}v14c0 6 14 11 32 11s32-5 32-11v-14z`} fill="#e9a31b" />
                        <path d={`M${x + 8} ${y + 8}v17c14-1 24-6 24-11v-14z`} fill="#c47f0c" stroke="none" />
                        <ellipse cx={x} cy={y} rx="32" ry="11" fill="#ffcf4d" />
                    </g>
                );
            })}
            <ellipse cx={x} cy={352 - (coins - 1) * 20} rx="20" ry="6" fill="none" stroke="#e9a31b" strokeWidth="2.5" />
        </g>
    );
}

/** A payout calendar beside coin stacks that grow each month. */
export function PayoutIllustration(props: SVGAttributes<SVGElement>) {
    return (
        <svg viewBox="0 0 480 420" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" {...props}>
            <ellipse cx="248" cy="380" rx="216" ry="18" fill={ink} opacity="0.12" />

            <g transform="rotate(-7 170 210)" stroke={ink} strokeWidth="3.5" strokeLinejoin="round">
                <rect x="62" y="92" width="232" height="236" rx="20" fill={ink} />
                <rect x="50" y="80" width="232" height="236" rx="20" fill="#ffffff" />
                <path d="M50 140v-40a20 20 0 0 1 20-20h192a20 20 0 0 1 20 20v40z" fill="#ff5f3a" />
                {[102, 230].map((x) => (
                    <rect key={x} x={x - 7} y="62" width="14" height="38" rx="7" fill="#ffffff" />
                ))}
                <g stroke="none">
                    {Array.from({ length: 12 }, (_, index) => {
                        const x = 88 + (index % 4) * 52;
                        const y = 180 + Math.floor(index / 4) * 48;

                        return paidDays.includes(index) ? (
                            <g key={index}>
                                <circle cx={x} cy={y} r="19" fill="#1fbf75" />
                                <path
                                    d={`M${x - 8} ${y}l6 6 11-12`}
                                    fill="none"
                                    stroke="#ffffff"
                                    strokeWidth="4.5"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                />
                            </g>
                        ) : (
                            <rect key={index} x={x - 13} y={y - 11} width="26" height="22" rx="6" fill="#ece3f0" />
                        );
                    })}
                </g>
            </g>

            {stacks.map((stack) => (
                <CoinStack key={stack.x} {...stack} />
            ))}

            <g stroke={ink} strokeWidth="3" strokeLinejoin="round" strokeLinecap="round">
                <path d="M398 250c0-34-4-58 4-92" fill="none" strokeWidth="6" />
                <path d="M400 206c-42 4-58-22-60-48 34-2 58 14 60 48z" fill="#1fbf75" />
                <path d="M402 178c-2-42 22-64 58-68 2 38-18 64-58 68z" fill="#45d692" />
                <path d="M402 178c12-22 26-38 42-52M400 206c-14-18-26-28-42-36" fill="none" strokeWidth="2.5" />
            </g>

            <g transform="rotate(16 316 84)" stroke={ink} strokeWidth="3">
                <circle cx="321" cy="88" r="30" fill="#c47f0c" />
                <circle cx="316" cy="84" r="30" fill="#ffcf4d" />
                <circle cx="316" cy="84" r="21" fill="none" stroke="#e9a31b" />
                <path
                    d="M325 76c-2-4-5-5-9-5-5 0-9 2-9 6 0 9 18 5 18 14 0 4-4 6-9 6-4 0-8-1-9-5M316 66v36"
                    fill="none"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                />
            </g>
        </svg>
    );
}
