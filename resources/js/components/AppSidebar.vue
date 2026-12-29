<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Bell,
    Droplet,
    HeartPulse,
    Hospital,
    LayoutGrid,
    ListTodo,
    Map,
    Package,
    ShieldCheck,
    Siren,
    UserCheck,
    Users,
    Heart,
    Megaphone,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { NavItem } from '@/types';

const page = usePage();
const role = computed<string>(() => page.props.auth.user.role);
const unread = computed<number>(() =>
    Number(page.props.unreadNotifications ?? 0),
);

const notificationsItem = computed<NavItem>(() => ({
    title:
        unread.value > 0 ? `Notifications (${unread.value})` : 'Notifications',
    href: '/notifications',
    icon: Bell,
}));

// One shared layout; the menu differs by role. This is navigation only.
// Every page and action checks the role on the server.
const menus: Record<string, NavItem[]> = {
    user: [
        { title: 'Dashboard', href: '/dashboard', icon: LayoutGrid },
        { title: 'Disaster map', href: '/reports', icon: Map },
        { title: 'My reports', href: '/reports?scope=mine', icon: Siren },
        {
            title: 'Report a disaster',
            href: '/reports/create',
            icon: Megaphone,
        },
        { title: 'Blood donors', href: '/blood/donors', icon: Droplet },
        { title: 'Donor profile', href: '/blood/donor', icon: Heart },
        { title: 'Blood requests', href: '/blood/requests', icon: HeartPulse },
        {
            title: 'Volunteer application',
            href: '/volunteer/apply',
            icon: UserCheck,
        },
        { title: 'Relief tracker', href: '/relief', icon: Package },
        { title: 'Health & hospitals', href: '/health', icon: Hospital },
    ],
    volunteer: [
        {
            title: 'Volunteer dashboard',
            href: '/volunteer/dashboard',
            icon: LayoutGrid,
        },
        { title: 'Disaster map', href: '/reports', icon: Map },
        { title: 'Blood requests', href: '/blood/requests', icon: HeartPulse },
        { title: 'Relief tracker', href: '/relief', icon: Package },
        { title: 'Health & hospitals', href: '/health', icon: Hospital },
    ],
    admin: [
        {
            title: 'Admin dashboard',
            href: '/admin/dashboard',
            icon: LayoutGrid,
        },
        {
            title: 'Report approvals',
            href: '/admin/reports',
            icon: ShieldCheck,
        },
        {
            title: 'Volunteer approvals',
            href: '/admin/volunteers',
            icon: UserCheck,
        },
        { title: 'Tasks & assignments', href: '/admin/tasks', icon: ListTodo },
        { title: 'Users', href: '/admin/users', icon: Users },
        { title: 'Donors', href: '/admin/donors', icon: Droplet },
        { title: 'Disaster map', href: '/reports', icon: Map },
        { title: 'Blood requests', href: '/blood/requests', icon: HeartPulse },
        { title: 'Relief tracker', href: '/relief', icon: Package },
        { title: 'Health & hospitals', href: '/health', icon: Hospital },
    ],
};

const mainNavItems = computed<NavItem[]>(() => [
    ...(menus[role.value] ?? menus.user),
    notificationsItem.value,
]);

const footerNavItems: NavItem[] = [
    {
        title: 'Emergency: 999',
        href: '/health',
        icon: Siren,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link href="/">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
