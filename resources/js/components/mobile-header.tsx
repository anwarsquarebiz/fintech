import AppLogo from '@/components/app-logo';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { useSidebar } from '@/components/ui/sidebar';
import { UserMenuContent } from '@/components/user-menu-content';
import { useInitials } from '@/hooks/use-initials';
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { Menu } from 'lucide-react';

export function MobileHeader() {
    const { auth } = usePage<SharedData>().props;
    const { openMobile, setOpenMobile } = useSidebar();
    const getInitials = useInitials();

    return (
        <header className="bg-background/95 sticky top-0 z-30 border-b pt-[env(safe-area-inset-top)] backdrop-blur md:hidden">
            <div className="flex h-14 items-center gap-1 px-2">
                <Button
                    variant="ghost"
                    size="icon"
                    className="size-11 [&_svg]:size-6"
                    aria-label="Open menu"
                    aria-expanded={openMobile}
                    onClick={() => setOpenMobile(true)}
                >
                    <Menu />
                </Button>

                <Link href={route('dashboard')} className="flex h-11 min-w-0 flex-1 items-center gap-1">
                    <AppLogo />
                </Link>

                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button variant="ghost" size="icon" className="size-11 rounded-full" aria-label="Open account menu">
                            <Avatar className="size-8">
                                <AvatarImage src={auth.user.avatar} alt="" />
                                <AvatarFallback className="bg-secondary text-secondary-foreground text-xs">
                                    {getInitials(auth.user.name)}
                                </AvatarFallback>
                            </Avatar>
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent className="w-60" align="end">
                        <UserMenuContent user={auth.user} />
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </header>
    );
}
