import { useNavigation } from '@/hooks/use-navigation';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';

/** More tabs than this are too narrow to tap. The rest are in the menu. */
const MAX_TABS = 5;

export function MobileTabBar() {
    const items = useNavigation().slice(0, MAX_TABS);

    return (
        <nav
            aria-label="Main pages"
            className="bg-background/95 fixed inset-x-0 bottom-0 z-30 border-t pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden"
        >
            <ul className="flex h-16">
                {items.map((item) => (
                    <li key={item.url} className="min-w-0 flex-1">
                        <Link
                            href={item.url}
                            prefetch
                            aria-current={item.isActive ? 'page' : undefined}
                            className={cn(
                                'focus-visible:ring-ring flex h-full flex-col items-center justify-center gap-1 text-[11px] outline-hidden transition-colors focus-visible:ring-2 focus-visible:ring-inset',
                                item.isActive ? 'text-primary dark:text-foreground font-semibold' : 'text-muted-foreground font-medium',
                            )}
                        >
                            <span
                                className={cn(
                                    'flex h-7 w-12 items-center justify-center rounded-full',
                                    item.isActive && 'bg-primary/10 dark:bg-secondary',
                                )}
                            >
                                {item.icon && <item.icon className="size-5" />}
                            </span>
                            <span className="max-w-full truncate max-[359px]:text-[10px] max-[359px]:tracking-tight">{item.title}</span>
                        </Link>
                    </li>
                ))}
            </ul>
        </nav>
    );
}
