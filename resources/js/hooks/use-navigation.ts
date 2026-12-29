import { type NavItem, type SharedData, type UserRole } from '@/types';
import { usePage } from '@inertiajs/react';
import { ArrowDownToLine, HandCoins, LayoutGrid, Percent, Share2, TrendingUp, UserRound, Users, Wallet } from 'lucide-react';

const dashboard: NavItem = { title: 'Dashboard', url: '/dashboard', icon: LayoutGrid };
const investments: NavItem = { title: 'Investments', url: '/investments', icon: TrendingUp };
const payouts: NavItem = { title: 'Payouts', url: '/wallet', icon: Wallet };

const navItems: Record<UserRole, NavItem[]> = {
    admin: [
        dashboard,
        { title: 'Investors', url: '/admin/investors', icon: UserRound },
        { title: 'Loans', url: '/admin/loans', icon: HandCoins },
        { title: 'Withdrawals', url: '/admin/withdrawals', icon: ArrowDownToLine },
        { title: 'Sponsors', url: '/admin/sponsors', icon: Users },
        { title: 'Rates', url: '/admin/platform-settings', icon: Percent },
    ],
    sponsor: [dashboard, { title: 'Referrals', url: '/sponsor/referrals', icon: Share2 }, investments, payouts],
    user: [dashboard, investments, payouts, { title: 'Loans', url: '/loans', icon: HandCoins }],
};

/** Get the main pages for the user's role, with the current one marked active. */
export function useNavigation(): NavItem[] {
    const page = usePage<SharedData>();
    const { auth, showLoans } = page.props;
    const currentPath = page.url.split('?')[0];

    return navItems[auth.user.role]
        .filter((item) => showLoans || !['/loans', '/admin/loans'].includes(item.url))
        .map((item) => ({ ...item, isActive: item.url === currentPath || currentPath.startsWith(`${item.url}/`) }));
}
