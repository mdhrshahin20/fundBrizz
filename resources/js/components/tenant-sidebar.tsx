import { Link, usePage } from '@inertiajs/react';
import {
    ChartColumn,
    ChevronRight,
    Contact,
    LayoutGrid,
    Megaphone,
    Rocket,
    Send,
    Settings,
    Wallet,
} from 'lucide-react';
import { NavUser } from '@/components/nav-user';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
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
import {
    index as donorsIndex,
    insights as donorInsights,
} from '@/routes/tenant/donors';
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

/** A destination inside a collapsible group (no icon — the group carries it). */
type Leaf = { title: string; href: NavItem['href']; tourId?: string };

/** A titled, collapsible section of related destinations. */
type NavSection = {
    label: string;
    icon: NavItem['icon'];
    items: Leaf[];
    defaultOpen?: boolean;
};

export function TenantSidebar() {
    const { tenant, auth } = usePage<TenantSidebarProps>().props;
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
    const can = (permission: string) => auth.permissions.includes(permission);

    // Two pinned links; everything else lives in a collapsible group so the menu
    // stays short no matter how many destinations exist.
    const pinned: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
            tourId: 'dashboard',
        },
        { title: 'Getting started', href: gettingStarted(), icon: Rocket },
    ];

    const sections: NavSection[] = (
        [
            {
                label: 'Raise',
                icon: Megaphone,
                defaultOpen: true,
                items: [
                    can('campaigns.view') && {
                        title: 'Campaigns',
                        href: campaignsIndex(),
                        tourId: 'campaigns',
                    },
                    can('campaigns.view') && {
                        title: 'Fundraisers',
                        href: p2pIndex(),
                    },
                    can('campaigns.view') && {
                        title: 'Events',
                        href: eventsIndex(),
                    },
                    can('campaigns.view') && {
                        title: 'Widgets',
                        href: widgetsIndex(),
                    },
                    can('campaigns.view') && {
                        title: 'QR posters',
                        href: qrIndex(),
                    },
                    can('campaigns.view') && {
                        title: 'Grant writer',
                        href: grantsIndex(),
                    },
                ].filter(Boolean) as Leaf[],
            },
            {
                label: 'Money',
                icon: Wallet,
                defaultOpen: true,
                items: [
                    can('donations.view') && {
                        title: 'Donations',
                        href: donationsIndex(),
                    },
                    can('donations.view') && {
                        title: 'Recurring',
                        href: recurringIndex(),
                    },
                ].filter(Boolean) as Leaf[],
            },
            {
                label: 'People',
                icon: Contact,
                items: [
                    can('donors.view') && {
                        title: 'Donors',
                        href: donorsIndex(),
                        tourId: 'crm',
                    },
                    can('donors.view') && {
                        title: 'Donor insights',
                        href: donorInsights(),
                    },
                    can('donors.view') && {
                        title: 'Volunteers',
                        href: volunteersIndex(),
                    },
                ].filter(Boolean) as Leaf[],
            },
            {
                label: 'Marketing',
                icon: Send,
                items: [
                    can('donors.view') && {
                        title: 'Broadcasts',
                        href: broadcastsIndex(),
                    },
                    can('donors.view') && {
                        title: 'Automations',
                        href: automationsIndex(),
                    },
                    can('donors.view') && { title: 'Push', href: pushIndex() },
                ].filter(Boolean) as Leaf[],
            },
            {
                label: 'Reporting',
                icon: ChartColumn,
                items: [
                    can('donations.view') && {
                        title: 'Analytics',
                        href: analyticsIndex(),
                        tourId: 'analytics',
                    },
                    can('donations.view') && {
                        title: 'Insights',
                        href: insightsIndex(),
                    },
                    can('donations.view') && {
                        title: 'Reports',
                        href: reportsIndex(),
                    },
                ].filter(Boolean) as Leaf[],
            },
            {
                label: 'Workspace',
                icon: Settings,
                items: [
                    can('members.view') && {
                        title: 'Members',
                        href: membersIndex(),
                    },
                    can('members.view') && {
                        title: 'Roles',
                        href: rolesIndex(),
                    },
                    can('settings.view') && {
                        title: 'Organizations',
                        href: organizationsIndex(),
                    },
                    can('billing.view') && {
                        title: 'Billing',
                        href: billingShow(),
                    },
                    can('billing.view') && {
                        title: 'Accept donations',
                        href: paymentGatewayShow(),
                        tourId: 'payments',
                    },
                    can('settings.view') && {
                        title: 'Branding',
                        href: brandingEdit(),
                    },
                    can('settings.view') && {
                        title: 'Website',
                        href: websiteEdit(),
                    },
                    can('settings.view') && {
                        title: 'Domain',
                        href: domainEdit(),
                    },
                    can('settings.view') && {
                        title: 'Emails',
                        href: emailsIndex(),
                    },
                    can('settings.view') && {
                        title: 'API keys',
                        href: apiKeysIndex(),
                    },
                    can('settings.view') && {
                        title: 'Webhooks',
                        href: webhooksIndex(),
                    },
                    can('settings.view') && {
                        title: 'White-label',
                        href: whiteLabelEdit(),
                    },
                    can('settings.view') && {
                        title: 'Single sign-on',
                        href: ssoEdit(),
                    },
                    can('settings.view') && {
                        title: 'Audit log',
                        href: auditIndex(),
                    },
                    can('settings.view') && {
                        title: 'Settings',
                        href: organizationEdit(),
                        tourId: 'settings',
                    },
                ].filter(Boolean) as Leaf[],
            },
        ] as NavSection[]
    ).filter((section) => section.items.length > 0);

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
                {/* Pinned links — always visible, no group header. */}
                <SidebarGroup className="px-2 py-0">
                    <SidebarMenu>
                        {pinned.map((link) => (
                            <SidebarMenuItem
                                key={link.title}
                                data-tour={link.tourId}
                            >
                                <SidebarMenuButton
                                    asChild
                                    isActive={isCurrentOrParentUrl(link.href)}
                                    tooltip={{ children: link.title }}
                                >
                                    <Link href={link.href} prefetch>
                                        {link.icon && <link.icon />}
                                        <span>{link.title}</span>
                                    </Link>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        ))}
                    </SidebarMenu>
                </SidebarGroup>

                {/* Collapsible groups — open the ones holding the current page. */}
                <SidebarGroup className="px-2 py-0">
                    <SidebarMenu>
                        {sections.map((section) => (
                            <Collapsible
                                key={section.label}
                                asChild
                                defaultOpen={
                                    section.defaultOpen ||
                                    section.items.some((item) =>
                                        isCurrentOrParentUrl(item.href),
                                    )
                                }
                                className="group/collapsible"
                            >
                                <SidebarMenuItem>
                                    <CollapsibleTrigger asChild>
                                        <SidebarMenuButton
                                            tooltip={{ children: section.label }}
                                        >
                                            {section.icon && <section.icon />}
                                            <span>{section.label}</span>
                                            <ChevronRight className="ml-auto transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90" />
                                        </SidebarMenuButton>
                                    </CollapsibleTrigger>
                                    <CollapsibleContent>
                                        <SidebarMenuSub>
                                            {section.items.map((item) => (
                                                <SidebarMenuSubItem
                                                    key={item.title}
                                                    data-tour={item.tourId}
                                                >
                                                    <SidebarMenuSubButton
                                                        asChild
                                                        isActive={isCurrentUrl(
                                                            item.href,
                                                        )}
                                                    >
                                                        <Link
                                                            href={item.href}
                                                            prefetch
                                                        >
                                                            <span>
                                                                {item.title}
                                                            </span>
                                                        </Link>
                                                    </SidebarMenuSubButton>
                                                </SidebarMenuSubItem>
                                            ))}
                                        </SidebarMenuSub>
                                    </CollapsibleContent>
                                </SidebarMenuItem>
                            </Collapsible>
                        ))}
                    </SidebarMenu>
                </SidebarGroup>
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
