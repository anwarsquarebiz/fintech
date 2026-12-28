import AppLogo from '@/components/app-logo';
import { PayoutIllustration } from '@/components/payout-illustration';
import { Button } from '@/components/ui/button';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { CalendarCheck, ChevronDown, ListChecks, LockKeyhole, Wallet } from 'lucide-react';
import { useState } from 'react';

type WelcomeProps = {
    investorRate: string;
    lockDays: number;
    minimumInvestment: number;
};

const wholeDollars = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 0 });

function InvestButton({ size = 'lg', className }: { size?: 'lg' | 'default'; className?: string }) {
    const { auth } = usePage<SharedData>().props;

    return (
        <Button size={size} className={className} asChild>
            <Link href={auth.user ? route('dashboard') : route('register')}>{auth.user ? 'Go to dashboard' : 'Start investing'}</Link>
        </Button>
    );
}

function Calculator({ rate, minimum }: { rate: number; minimum: number }) {
    const [amount, setAmount] = useState(10000);
    const yearly = (amount * rate) / 100;

    return (
        <section id="returns" className="bg-brand scroll-mt-16 text-white">
            <div className="mx-auto grid max-w-6xl gap-10 px-5 py-16 md:grid-cols-2 md:items-center md:py-24">
                <div>
                    <h2 className="text-3xl leading-tight font-semibold md:text-4xl">See what your money could earn</h2>
                    <p className="mt-3 max-w-md text-[#e4d5ec]">Move the slider to the amount you have in mind.</p>

                    <label htmlFor="calculator-amount" className="mt-10 block text-[#e4d5ec]">
                        Amount invested
                    </label>
                    <output htmlFor="calculator-amount" className="block text-4xl font-semibold tabular-nums">
                        {wholeDollars.format(amount)}
                    </output>
                    <input
                        id="calculator-amount"
                        type="range"
                        min={minimum}
                        max="100000"
                        step={minimum}
                        value={amount}
                        onChange={(e) => setAmount(Number(e.target.value))}
                        aria-valuetext={wholeDollars.format(amount)}
                        className="mt-4 h-11 w-full cursor-pointer accent-[#ff5f3a]"
                    />
                    <div className="flex justify-between text-sm text-[#e4d5ec]">
                        <span>{wholeDollars.format(minimum)}</span>
                        <span>$100,000</span>
                    </div>
                </div>

                <dl className="text-foreground dark:text-background rounded-3xl bg-white p-6 md:p-8">
                    <dt className="text-[#67606c]">Paid to you each month, about</dt>
                    <dd className="text-positive text-4xl font-semibold tabular-nums md:text-5xl dark:text-[#0c7a48]">
                        {wholeDollars.format(yearly / 12)}
                    </dd>
                    <div className="mt-6 grid grid-cols-2 gap-4 border-t border-[#e6e1e9] pt-6">
                        <div>
                            <dt className="text-sm text-[#67606c]">Over one year</dt>
                            <dd className="text-xl font-semibold tabular-nums">{wholeDollars.format(yearly)}</dd>
                        </div>
                        <div>
                            <dt className="text-sm text-[#67606c]">Yearly rate</dt>
                            <dd className="text-xl font-semibold tabular-nums">{rate}%</dd>
                        </div>
                    </div>
                    <p className="mt-6 text-sm text-[#67606c]">Based on today's rate for new investments. Returns are not guaranteed.</p>
                </dl>
            </div>
        </section>
    );
}

export default function Welcome({ investorRate, lockDays, minimumInvestment }: WelcomeProps) {
    const { auth, name } = usePage<SharedData>().props;
    const rate = Number(investorRate);

    const facts = [
        { icon: CalendarCheck, title: 'Paid every month', text: 'Withdraw your returns as they arrive, or invest them again.' },
        { icon: LockKeyhole, title: `Locked for ${lockDays} days`, text: 'After that, ask for part or all of your money back whenever you like.' },
        { icon: Wallet, title: 'Your rate stays yours', text: 'Each investment keeps the rate it started with, even if ours changes.' },
        { icon: ListChecks, title: 'See every dollar', text: 'Your account lists each investment, payout and withdrawal.' },
    ];

    const steps = [
        { title: 'Create your account', text: 'Sign up with your name and email address.' },
        { title: 'Invest', text: `Enter ${wholeDollars.format(minimumInvestment)} or more and lock in ${rate}% a year.` },
        { title: 'Earn every day', text: 'Returns start building up from the next day.' },
        { title: 'Get paid monthly', text: 'Withdraw each payout, or invest it again.' },
    ];

    const questions = [
        {
            question: 'Can I take my money out early?',
            answer: `No. Each investment is locked for ${lockDays} days. Your monthly payouts are never locked, so you can withdraw them at any time.`,
        },
        {
            question: 'What happens after the lock period?',
            answer: 'Your investment keeps earning until you ask for it back. We review each request, then send it to your USDT address. If many people withdraw at once, requests are paid in the order they were made.',
        },
        {
            question: 'Are my returns guaranteed?',
            answer: 'No. Your rate is fixed when you invest, but payments depend on the platform being able to make them. You could lose some or all of your money.',
        },
        {
            question: 'Is this real money?',
            answer: 'Not yet. This is a demo, so balances and payouts are simulated.',
        },
    ];

    return (
        <div className="bg-background text-foreground min-h-svh">
            <Head title={`Earn ${rate}% a year, paid monthly`} />

            <header className="bg-background sticky top-0 z-30">
                <div className="mx-auto flex h-16 max-w-6xl items-center gap-6 px-5">
                    <Link href={route('home')} className="text-brand dark:text-foreground flex min-w-0 items-center gap-1">
                        <AppLogo />
                    </Link>
                    <nav aria-label="Page sections" className="ml-auto hidden gap-7 font-medium md:flex">
                        <a href="#returns" className="hover:text-primary">
                            Returns
                        </a>
                        <a href="#how" className="hover:text-primary">
                            How it works
                        </a>
                        <a href="#questions" className="hover:text-primary">
                            Questions
                        </a>
                    </nav>
                    <div className="flex items-center gap-2 max-md:ml-auto">
                        {!auth.user && (
                            <Button variant="ghost" className="max-sm:px-4" asChild>
                                <Link href={route('login')}>Log in</Link>
                            </Button>
                        )}
                        <InvestButton size="default" className="max-sm:hidden" />
                    </div>
                </div>
            </header>

            <main>
                <section className="bg-muted overflow-hidden rounded-b-[50%_2.5rem] md:rounded-b-[50%_5rem]">
                    <div className="mx-auto grid max-w-6xl items-center gap-6 px-5 pt-10 pb-14 md:grid-cols-2 md:pt-16 md:pb-28">
                        <div className="max-md:text-center">
                            <h1 className="text-brand dark:text-foreground text-4xl leading-[1.12] font-semibold tracking-tight md:text-6xl">
                                Earn {rate}% a year, paid every month
                            </h1>
                            <p className="text-muted-foreground mt-5 text-lg md:max-w-md md:text-xl">
                                Invest once and get a payout each month. Your money is locked for {lockDays} days, then you can ask for it back or
                                keep earning.
                            </p>
                            <InvestButton className="mt-8 max-sm:w-full" />
                        </div>
                        <PayoutIllustration className="mx-auto w-full max-w-sm md:max-w-lg" />
                    </div>
                </section>

                <section className="mx-auto max-w-6xl px-5 py-16 md:py-24">
                    <h2 className="text-brand dark:text-foreground text-center text-3xl font-semibold md:text-4xl">Simple terms, stated up front</h2>
                    <ul className="mt-12 grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-4">
                        {facts.map((fact) => (
                            <li key={fact.title} className="flex gap-4 sm:flex-col sm:items-center sm:text-center">
                                <fact.icon className="text-growth size-9 shrink-0" strokeWidth={1.75} aria-hidden="true" />
                                <div>
                                    <h3 className="text-lg font-semibold">{fact.title}</h3>
                                    <p className="text-muted-foreground mt-1">{fact.text}</p>
                                </div>
                            </li>
                        ))}
                    </ul>
                </section>

                <Calculator rate={rate} minimum={minimumInvestment} />

                <section id="how" className="mx-auto max-w-6xl scroll-mt-16 px-5 py-16 md:py-24">
                    <h2 className="text-brand dark:text-foreground text-3xl font-semibold md:text-4xl">How it works</h2>
                    <ol className="mt-10 grid gap-8 md:grid-cols-4 md:gap-6">
                        {steps.map((step, index) => (
                            <li key={step.title} className="flex gap-4 md:flex-col">
                                <span className="bg-secondary text-secondary-foreground flex size-11 shrink-0 items-center justify-center rounded-full text-lg font-semibold">
                                    {index + 1}
                                </span>
                                <div>
                                    <h3 className="text-lg font-semibold">{step.title}</h3>
                                    <p className="text-muted-foreground mt-1">{step.text}</p>
                                </div>
                            </li>
                        ))}
                    </ol>
                </section>

                <section id="questions" className="bg-muted scroll-mt-16">
                    <div className="mx-auto grid max-w-6xl gap-8 px-5 py-16 md:grid-cols-[1fr_1.6fr] md:py-24">
                        <h2 className="text-brand dark:text-foreground text-3xl leading-tight font-semibold md:text-4xl">
                            Good to know before you invest
                        </h2>
                        <div className="divide-y border-y">
                            {questions.map((item) => (
                                <details key={item.question} className="group">
                                    <summary className="flex min-h-16 cursor-pointer list-none items-center justify-between gap-4 py-4 text-lg font-medium [&::-webkit-details-marker]:hidden">
                                        {item.question}
                                        <ChevronDown className="text-primary size-5 shrink-0 transition-transform group-open:rotate-180" />
                                    </summary>
                                    <p className="text-muted-foreground max-w-prose pb-5">{item.answer}</p>
                                </details>
                            ))}
                        </div>
                    </div>
                </section>
            </main>

            <footer className="bg-brand text-white">
                <div className="mx-auto max-w-6xl px-5 py-14 md:py-20">
                    <div className="flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
                        <h2 className="max-w-xl text-3xl leading-tight font-semibold md:text-4xl">Put your savings on a monthly schedule</h2>
                        <InvestButton className="shrink-0" />
                    </div>
                    <p className="mt-12 max-w-3xl text-sm text-[#e4d5ec]">
                        {name} is a demo and does not accept real money. Investing involves risk, including the loss of the full amount invested.
                    </p>
                </div>
            </footer>
        </div>
    );
}
