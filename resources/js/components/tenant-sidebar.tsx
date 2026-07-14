import { Link, usePage } from '@inertiajs/react';
import {
    Bell,
    Building2,
    CalendarDays,
    ChartColumn,
    Code2,
    Contact,
    CreditCard,
    Fingerprint,
    FileText,
    Gauge,
    Globe,
    Globe2,
    HandHeart,
    HandHelping,
    KeyRound,
    HeartHandshake,
    LayoutGrid,
    Mail,
    Megaphone,
    Palette,
    QrCode,
    Repeat,
    Rocket,
    ScrollText,
    Send,
    Settings,
    ShieldCheck,
    Sparkles,
    UserSearch,
    Users,
    Wallet,
    Webhook,
    Workflow,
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
import { gettingStarted } from '@/routes/tenant';
import { index as analyticsIndex } from '@/routes/tenant/analytics';
import { index as apiKeysIndex } from '@/routes/tenant/api-keys';
import { index as auditIndex } from '@/routes/tenant/audit';
import { index as automationsIndex } from '@/routes/tenant/automations';
import { show as billingShow } from '@/routes/tenant/billing';
import { edit as brandingEdit } from '@/routes/tenant/branding';
import { index as broadcastsIndex } from '@/routes/tenant/broadcasts';
import { index as campaignsIndex } from '@/routes/tenant/campaigns';
import { edit as domainEdit } from '@/routes/tenant/domain';
import { index as donationsIndex } from '@/routes/tenant/donations';
import { index as donorsIndex, insights as donorInsights } from '@/routes/tenant/donors';
import { index as emailsIndex } from '@/routes/tenant/emails';
import { index as eventsIndex } from '@/routes/tenant/events';
import { index as grantsIndex } from '@/routes/tenant/grants';
import { index as insightsIndex } from '@/routes/tenant/insights';
import { index as membersIndex } from '@/routes/tenant/members';
import { edit as organizationEdit } from '@/routes/tenant/organization';
import { index as organizationsIndex } from '@/routes/tenant/organizations';
import { index as p2pIndex } from '@/routes/tenant/p2p';
import { show as paymentGatewayShow } from '@/routes/tenant/payment-gateway';
import { index as pushIndex } from '@/routes/tenant/push';
import { index as qrIndex } from '@/routes/tenant/qr';
import { index as recurringIndex } from '@/routes/tenant/recurring';
import { index as reportsIndex } from '@/routes/tenant/reports';
import { index as rolesIndex } from '@/routes/tenant/roles';
import { edit as ssoEdit } from '@/routes/tenant/sso';
import { index as volunteersIndex } from '@/routes/tenant/volunteers';
import { index as webhooksIndex } from '@/routes/tenant/webhooks';
import { edit as websiteEdit } from '@/routes/tenant/website';
import { edit as whiteLabelEdit } from '@/routes/tenant/white-label';
import { index as widgetsIndex } from '@/routes/tenant/widgets';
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
                    <SidebarMenuItem key={item.title} data-tour={item.tourId}>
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
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
            tourId: 'dashboard',
        },
        { title: 'Getting started', href: gettingStarted(), icon: Rocket },
        can('campaigns.view') && {
            title: 'Campaigns',
            href: campaignsIndex(),
            icon: Megaphone,
            tourId: 'campaigns',
        },
        can('campaigns.view') && {
            title: 'Fundraisers',
            href: p2pIndex(),
            icon: HandHeart,
        },
        can('campaigns.view') && {
            title: 'Events',
            href: eventsIndex(),
            icon: CalendarDays,
        },
        can('campaigns.view') && {
            title: 'Widgets',
            href: widgetsIndex(),
            icon: Code2,
        },
        can('campaigns.view') && {
            title: 'QR posters',
            href: qrIndex(),
            icon: QrCode,
        },
        can('donations.view') && {
            title: 'Donations',
            href: donationsIndex(),
            icon: HeartHandshake,
        },
        can('donations.view') && {
            title: 'Recurring',
            href: recurringIndex(),
            icon: Repeat,
        },
        can('donors.view') && {
            title: 'Donors',
            href: donorsIndex(),
            icon: Contact,
            tourId: 'crm',
        },
        can('donors.view') && {
            title: 'Donor insights',
            href: donorInsights(),
            icon: UserSearch,
        },
        can('donors.view') && {
            title: 'Volunteers',
            href: volunteersIndex(),
            icon: HandHelping,
        },
        can('donors.view') && {
            title: 'Broadcasts',
            href: broadcastsIndex(),
            icon: Send,
        },
        can('donors.view') && {
            title: 'Automations',
            href: automationsIndex(),
            icon: Workflow,
        },
        can('donors.view') && {
            title: 'Push',
            href: pushIndex(),
            icon: Bell,
        },
        can('donations.view') && {
            title: 'Analytics',
            href: analyticsIndex(),
            icon: ChartColumn,
            tourId: 'analytics',
        },
        can('donations.view') && {
            title: 'Insights',
            href: insightsIndex(),
            icon: Gauge,
        },
        can('donations.view') && {
            title: 'Reports',
            href: reportsIndex(),
            icon: FileText,
        },
        can('campaigns.view') && {
            title: 'Grant writer',
            href: grantsIndex(),
            icon: Sparkles,
        },
    ].filter(Boolean) as NavItem[];

    const workspace: NavItem[] = [
        can('members.view') && {
            title: 'Members',
            href: membersIndex(),
            icon: Users,
        },
        can('members.view') && {
            title: 'Roles',
            href: rolesIndex(),
            icon: ShieldCheck,
        },
        can('settings.view') && {
            title: 'Organizations',
            href: organizationsIndex(),
            icon: Building2,
        },
        can('billing.view') && {
            title: 'Billing',
            href: billingShow(),
            icon: CreditCard,
        },
        can('billing.view') && {
            title: 'Accept donations',
            href: paymentGatewayShow(),
            icon: Wallet,
            tourId: 'payments',
        },
        can('settings.view') && {
            title: 'Branding',
            href: brandingEdit(),
            icon: Palette,
        },
        can('settings.view') && {
            title: 'Website',
            href: websiteEdit(),
            icon: Globe2,
        },
        can('settings.view') && {
            title: 'Domain',
            href: domainEdit(),
            icon: Globe,
        },
        can('settings.view') && {
            title: 'White-label',
            href: whiteLabelEdit(),
            icon: Fingerprint,
        },
        can('settings.view') && {
            title: 'Single sign-on',
            href: ssoEdit(),
            icon: KeyRound,
        },
        can('settings.view') && {
            title: 'Emails',
            href: emailsIndex(),
            icon: Mail,
        },
        can('settings.view') && {
            title: 'API keys',
            href: apiKeysIndex(),
            icon: KeyRound,
        },
        can('settings.view') && {
            title: 'Webhooks',
            href: webhooksIndex(),
            icon: Webhook,
        },
        can('settings.view') && {
            title: 'Audit log',
            href: auditIndex(),
            icon: ScrollText,
        },
        can('settings.view') && {
            title: 'Settings',
            href: organizationEdit(),
            icon: Settings,
            tourId: 'settings',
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
                                        {tenant?.name
                                            ?.charAt(0)
                                            .toUpperCase() ?? 'W'}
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
