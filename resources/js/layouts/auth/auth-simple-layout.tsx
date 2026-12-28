import AppLogo from '@/components/app-logo';
import { PayoutIllustration } from '@/components/payout-illustration';
import { Link } from '@inertiajs/react';

interface AuthLayoutProps {
    children: React.ReactNode;
    name?: string;
    title?: string;
    description?: string;
}

export default function AuthSimpleLayout({ children, title, description }: AuthLayoutProps) {
    return (
        <div className="bg-background grid min-h-svh lg:grid-cols-2">
            <aside className="bg-brand hidden flex-col justify-between p-12 text-white lg:flex">
                <Link href={route('home')} className="flex w-fit items-center gap-1">
                    <AppLogo />
                </Link>
                <PayoutIllustration className="mx-auto w-full max-w-md" />
                <p className="max-w-md text-3xl leading-tight font-semibold">Your money earns every day and pays you every month.</p>
            </aside>

            <main className="flex flex-col px-6 py-6 sm:px-10">
                <Link href={route('home')} className="flex h-11 w-fit items-center gap-1 lg:hidden">
                    <AppLogo />
                </Link>

                <div className="mx-auto flex w-full max-w-sm flex-1 flex-col justify-center gap-8 py-10">
                    <div className="space-y-2">
                        <h1 className="text-brand dark:text-foreground text-3xl font-semibold tracking-tight">{title}</h1>
                        <p className="text-muted-foreground">{description}</p>
                    </div>
                    {children}
                </div>
            </main>
        </div>
    );
}
