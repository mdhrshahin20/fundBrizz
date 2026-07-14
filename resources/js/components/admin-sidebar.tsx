import { Link, usePage } from '@inertiajs/react';
import {
    Building2,
    ChevronRight,
    CreditCard,
    LayoutGrid,
    LogOut,
    Newspaper,
    ScrollText,
    Settings,
    ShieldCheck,
    SlidersHorizontal,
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
import { home } from '@/routes';
import { dashboard } from '@/routes/admin';
import { index as apiKeysIndex } from '@/routes/admin/api-keys';
import { index as auditIndex } from '@/routes/admin/audit';
import { index as billingIndex } from '@/routes/admin/billing';
import { show as billingGatewayShow } from '@/routes/admin/billing-gateway';
import { index as blogIndex } from '@/routes/admin/blog';
import { index as blogCommentsIndex } from '@/routes/admin/blog-comments';
import { index as couponsIndex } from '@/routes/admin/coupons';
import { index as featuresIndex } from '@/routes/admin/features';
import { index as invoicesIndex } from '@/routes/admin/invoices';
import { index as notificationsIndex } from '@/routes/admin/notifications';
import { index as plansIndex } from '@/routes/admin/plans';
import { index as rolesIndex } from '@/routes/admin/roles';
import {
    ai as settingsAi,
    edit as settingsEdit,
    email as settingsEmail,
    push as settingsPush,
} from '@/routes/admin/settings';
import { index as staffIndex } from '@/routes/admin/staff';
import { index as systemIndex } from '@/routes/admin/system';
import { index as taxesIndex } from '@/routes/admin/taxes';
import { index as tenantsIndex } from '@/routes/admin/tenants';
import { index as webhooksIndex } from '@/routes/admin/webhooks';
import type { NavItem } from '@/types';

/** A destination inside a collapsible group; `group` gates it by platform role. */
type AdminLeaf = { title: string; href: NavItem['href']; group?: string };

/** A titled, collapsible section of related admin destinations. */
type AdminSection = {
    label: string;
    icon: NavItem['icon'];
    items: AdminLeaf[];
    defaultOpen?: boolean;
};

// One pinned link; everything else lives in a collapsible group so the panel
// stays short. Each leaf's `group` is the platform-role permission that reveals it.
const pinned: NavItem[] = [
    { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
];

const sections: AdminSection[] = [
    {
        label: 'Customers',
        icon: Building2,
        defaultOpen: true,
        items: [{ title: 'Tenants', href: tenantsIndex(), group: 'Customers' }],
    },
    {
        label: 'Revenue',
        icon: CreditCard,
        items: [
            { title: 'Plans', href: plansIndex(), group: 'Plans' },
            { title: 'Coupons', href: couponsIndex(), group: 'Coupons' },
            { title: 'Billing', href: billingIndex(), group: 'Billing' },
            {
                title: 'Billing gateway',
                href: billingGatewayShow(),
                group: 'Billing',
            },
            { title: 'Invoices', href: invoicesIndex(), group: 'Invoices' },
            { title: 'Taxes', href: taxesIndex(), group: 'Billing' },
        ],
    },
    {
        label: 'Content',
        icon: Newspaper,
        items: [
            { title: 'Blog', href: blogIndex(), group: 'Content' },
            { title: 'Comments', href: blogCommentsIndex(), group: 'Content' },
        ],
    },
    {
        label: 'Platform',
        icon: SlidersHorizontal,
        items: [
            {
                title: 'Feature flags',
                href: featuresIndex(),
                group: 'Settings',
            },
            { title: 'Webhooks', href: webhooksIndex(), group: 'Settings' },
            { title: 'API keys', href: apiKeysIndex(), group: 'Settings' },
            {
                title: 'Notifications',
                href: notificationsIndex(),
                group: 'Settings',
            },
            { title: 'Roles', href: rolesIndex(), group: 'Settings' },
            { title: 'Staff', href: staffIndex(), group: 'Settings' },
        ],
    },
    {
        label: 'Logs',
        icon: ScrollText,
        items: [
            { title: 'Audit log', href: auditIndex(), group: 'Logs' },
            { title: 'System health', href: systemIndex(), group: 'Logs' },
        ],
    },
    {
        label: 'Settings',
        icon: Settings,
        items: [
            {
                title: 'Global settings',
                href: settingsEdit(),
                group: 'Settings',
            },
            {
                title: 'Email settings',
                href: settingsEmail(),
                group: 'Settings',
            },
            { title: 'AI settings', href: settingsAi(), group: 'Settings' },
            { title: 'Push settings', href: settingsPush(), group: 'Settings' },
        ],
    },
];

export function AdminSidebar() {
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
    const accessible =
        usePage<{ auth: { platform: { groups: string[] } | null } }>().props
            .auth.platform?.groups ?? null;

    // Keep only the destinations this staff member's platform role can reach,
    // then drop any section left empty.
    const visibleSections = sections
        .map((section) => ({
            ...section,
            items: section.items.filter(
                (item) =>
                    !item.group ||
                    accessible === null ||
                    accessible.includes(item.group),
            ),
        }))
        .filter((section) => section.items.length > 0);

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <div className="flex aspect-square size-8 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground">
                                    <ShieldCheck className="size-5" />
                                </div>
                                <div className="grid flex-1 text-left text-sm leading-tight">
                                    <span className="truncate font-semibold">
                                        Platform Admin
                                    </span>
                                    <span className="truncate text-xs text-muted-foreground">
                                        Super administrator
                                    </span>
                                </div>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                {/* Pinned link — always visible, no group header. */}
                <SidebarGroup className="px-2 py-0">
                    <SidebarMenu>
                        {pinned.map((link) => (
                            <SidebarMenuItem key={link.title}>
                                <SidebarMenuButton
                                    asChild
                                    isActive={isCurrentUrl(link.href)}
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

                {/* Collapsible groups — open the one holding the current page. */}
                <SidebarGroup className="px-2 py-0">
                    <SidebarMenu>
                        {visibleSections.map((section) => (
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
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            asChild
                            tooltip={{ children: 'Exit admin' }}
                        >
                            <Link href={home()}>
                                <LogOut />
                                <span>Exit admin</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
