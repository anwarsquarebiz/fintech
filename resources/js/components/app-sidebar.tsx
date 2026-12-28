import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { Button } from '@/components/ui/button';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useNavigation } from '@/hooks/use-navigation';
import { Link } from '@inertiajs/react';
import { X } from 'lucide-react';
import AppLogo from './app-logo';

export function AppSidebar() {
    const items = useNavigation();
    const { isMobile, setOpenMobile } = useSidebar();

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader className="max-md:border-sidebar-border max-md:flex-row max-md:items-center max-md:border-b max-md:pt-[calc(0.5rem+env(safe-area-inset-top))]">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/dashboard" prefetch onClick={() => setOpenMobile(false)}>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                {isMobile && (
                    <Button variant="ghost" size="icon" className="size-11 shrink-0" aria-label="Close menu" onClick={() => setOpenMobile(false)}>
                        <X />
                    </Button>
                )}
            </SidebarHeader>

            <SidebarContent className="max-md:pt-3">
                <NavMain items={items} />
            </SidebarContent>

            <SidebarFooter className="max-md:border-sidebar-border max-md:border-t max-md:pb-[calc(0.5rem+env(safe-area-inset-bottom))]">
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
