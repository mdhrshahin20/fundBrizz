import { Link, usePage } from '@inertiajs/react';
import {
    Contact,
    CreditCard,
    HeartHandshake,
    LayoutGrid,
    Megaphone,
    Users,
    Wallet,
} from 'lucide-react';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { dashboard } from '@/routes';
import { show as billingShow } from '@/routes/tenant/billing';
import { index as campaignsIndex } from '@/routes/tenant/campaigns';
import { index as donationsIndex } from '@/routes/tenant/donations';
import { index as donorsIndex } from '@/routes/tenant/donors';
import { index as membersIndex } from '@/routes/tenant/members';
import { show as paymentGatewayShow } from '@/routes/tenant/payment-gateway';
import type { NavItem } from '@/types';

type TenantSidebarProps = {
    tenant: { id: string; name: string; hostname: string } | null;
    auth: { permissions: string[] };
};

/** A labelled group of sidebar nav links with active-state highlighting. */
function NavGroup({ label, items }: { label: string; items: NavItem[] }) {
    const { isCurrentOrParentUrl } = useCurrentUrl();

    if (items.length === 0) {
        return null;
    }

    return (
        <SidebarGroup className="px-2 py-0">
            <SidebarGroupLabel>{label}</SidebarGroupLabel>
            <SidebarMenu>
                {items.map((item) => (
                    <SidebarMenuItem key={item.title}>
                        <SidebarMenuButton
                            asChild
                            isActive={isCurrentOrParentUrl(item.href)}
                            tooltip={{ children: item.title }}
                        >
                            <Link href={item.href} prefetch>
                                {item.icon && <item.icon />}
                                <span>{item.title}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                ))}
            </SidebarMenu>
        </SidebarGroup>
    );
}

export function TenantSidebar() {
    const { tenant, auth } = usePage<TenantSidebarProps>().props;
    const can = (permission: string) => auth.permissions.includes(permission);

    const fundraising: NavItem[] = [
        { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
        can('campaigns.view') && {
            title: 'Campaigns',
            href: campaignsIndex(),
            icon: Megaphone,
        },
        can('donations.view') && {
            title: 'Donations',
            href: donationsIndex(),
            icon: HeartHandshake,
        },
        can('donors.view') && {
            title: 'Donors',
            href: donorsIndex(),
            icon: Contact,
        },
    ].filter(Boolean) as NavItem[];

    const workspace: NavItem[] = [
        can('members.view') && {
            title: 'Members',
            href: membersIndex(),
            icon: Users,
        },
        can('billing.view') && {
            title: 'Billing',
            href: billingShow(),
            icon: CreditCard,
        },
        can('billing.view') && {
            title: 'Payment gateway',
            href: paymentGatewayShow(),
            icon: Wallet,
        },
    ].filter(Boolean) as NavItem[];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <div className="flex aspect-square size-8 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground">
                                    <span className="text-sm font-semibold">
                                        {tenant?.name?.charAt(0).toUpperCase() ??
                                            'W'}
                                    </span>
                                </div>
                                <div className="grid flex-1 text-left text-sm leading-tight">
                                    <span className="truncate font-semibold">
                                        {tenant?.name ?? 'Workspace'}
                                    </span>
                                    <span className="truncate text-xs text-muted-foreground">
                                        {tenant?.hostname}
                                    </span>
                                </div>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavGroup label="Fundraising" items={fundraising} />
                <NavGroup label="Workspace" items={workspace} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
