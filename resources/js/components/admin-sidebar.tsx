import { Link, usePage } from '@inertiajs/react';
import {
    Activity,
    Bell,
    Building2,
    ChevronRight,
    Code2,
    CreditCard,
    FileText,
    KeyRound,
    LayoutGrid,
    LogOut,
    MessageSquare,
    Newspaper,
    Percent,
    ScrollText,
    Settings,
    ShieldCheck,
    SlidersHorizontal,
    Tag,
    Tags,
    UserCog,
    UsersRound,
    Webhook,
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
    SidebarGroupLabel,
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

type AdminNavItem = NavItem & { group?: string; children?: NavItem[] };

const groups: { label: string; items: AdminNavItem[] }[] = [
    {
        label: 'Overview',
        items: [
            { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
            {
                title: 'Tenants',
                href: tenantsIndex(),
                icon: Building2,
                group: 'Customers',
            },
        ],
    },
    {
        label: 'Revenue',
        items: [
            { title: 'Plans', href: plansIndex(), icon: Tags, group: 'Plans' },
            {
                title: 'Coupons',
                href: couponsIndex(),
                icon: Tag,
                group: 'Coupons',
            },
            {
                title: 'Billing',
                href: billingIndex(),
                icon: CreditCard,
                group: 'Billing',
            },
            {
                title: 'Billing gateway',
                href: billingGatewayShow(),
                icon: KeyRound,
                group: 'Billing',
            },
            {
                title: 'Invoices',
                href: invoicesIndex(),
                icon: FileText,
                group: 'Invoices',
            },
            {
                title: 'Taxes',
                href: taxesIndex(),
                icon: Percent,
                group: 'Billing',
            },
        ],
    },
    {
        label: 'Content',
        items: [
            {
                title: 'Blog',
                href: blogIndex(),
                icon: Newspaper,
                group: 'Content',
            },
            {
                title: 'Comments',
                href: blogCommentsIndex(),
                icon: MessageSquare,
                group: 'Content',
            },
        ],
    },
    {
        label: 'Platform',
        items: [
            {
                title: 'Feature flags',
                href: featuresIndex(),
                icon: SlidersHorizontal,
                group: 'Settings',
            },
            {
                title: 'Webhooks',
                href: webhooksIndex(),
                icon: Webhook,
                group: 'Settings',
            },
            {
                title: 'API keys',
                href: apiKeysIndex(),
                icon: Code2,
                group: 'Settings',
            },
        ],
    },
    {
        label: 'System',
        items: [
            {
                title: 'Notifications',
                href: notificationsIndex(),
                icon: Bell,
                group: 'Settings',
            },
            {
                title: 'Roles',
                href: rolesIndex(),
                icon: UsersRound,
                group: 'Settings',
            },
            {
                title: 'Staff',
                href: staffIndex(),
                icon: UserCog,
                group: 'Settings',
            },
            {
                title: 'Audit log',
                href: auditIndex(),
                icon: ScrollText,
                group: 'Logs',
            },
            {
                title: 'System health',
                href: systemIndex(),
                icon: Activity,
                group: 'Logs',
            },
            {
                title: 'Settings',
                href: settingsEdit(),
                icon: Settings,
                group: 'Settings',
                children: [
                    { title: 'Global settings', href: settingsEdit() },
                    { title: 'Email settings', href: settingsEmail() },
                    { title: 'AI settings', href: settingsAi() },
                    { title: 'Push settings', href: settingsPush() },
                ],
            },
        ],
    },
];

export function AdminSidebar() {
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
    const accessible =
        usePage<{ auth: { platform: { groups: string[] } | null } }>().props
            .auth.platform?.groups ?? null;

    const visibleGroups = groups
        .map((group) => ({
            ...group,
            items: group.items.filter(
                (item) =>
                    !item.group ||
                    accessible === null ||
                    accessible.includes(item.group),
            ),
        }))
        .filter((group) => group.items.length > 0);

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
                {visibleGroups.map((group) => (
                    <SidebarGroup key={group.label} className="px-2 py-0">
                        <SidebarGroupLabel>{group.label}</SidebarGroupLabel>
                        <SidebarMenu>
                            {group.items.map((item) =>
                                item.children && item.children.length > 0 ? (
                                    <Collapsible
                                        key={item.title}
                                        asChild
                                        defaultOpen={item.children.some((c) =>
                                            isCurrentOrParentUrl(c.href),
                                        )}
                                        className="group/collapsible"
                                    >
                                        <SidebarMenuItem>
                                            <CollapsibleTrigger asChild>
                                                <SidebarMenuButton
                                                    tooltip={{
                                                        children: item.title,
                                                    }}
                                                >
                                                    {item.icon && <item.icon />}
                                                    <span>{item.title}</span>
                                                    <ChevronRight className="ml-auto transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90" />
                                                </SidebarMenuButton>
                                            </CollapsibleTrigger>
                                            <CollapsibleContent>
                                                <SidebarMenuSub>
                                                    {item.children.map(
                                                        (child) => (
                                                            <SidebarMenuSubItem
                                                                key={
                                                                    child.title
                                                                }
                                                            >
                                                                <SidebarMenuSubButton
                                                                    asChild
                                                                    isActive={isCurrentUrl(
                                                                        child.href,
                                                                    )}
                                                                >
                                                                    <Link
                                                                        href={
                                                                            child.href
                                                                        }
                                                                        prefetch
                                                                    >
                                                                        <span>
                                                                            {
                                                                                child.title
                                                                            }
                                                                        </span>
                                                                    </Link>
                                                                </SidebarMenuSubButton>
                                                            </SidebarMenuSubItem>
                                                        ),
                                                    )}
                                                </SidebarMenuSub>
                                            </CollapsibleContent>
                                        </SidebarMenuItem>
                                    </Collapsible>
                                ) : (
                                    <SidebarMenuItem key={item.title}>
                                        <SidebarMenuButton
                                            asChild
                                            isActive={isCurrentOrParentUrl(
                                                item.href,
                                            )}
                                            tooltip={{ children: item.title }}
                                        >
                                            <Link href={item.href} prefetch>
                                                {item.icon && <item.icon />}
                                                <span>{item.title}</span>
                                            </Link>
                                        </SidebarMenuButton>
                                    </SidebarMenuItem>
                                ),
                            )}
                        </SidebarMenu>
                    </SidebarGroup>
                ))}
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
