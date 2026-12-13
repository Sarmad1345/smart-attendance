<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { BookOpen, CalendarCheck, CalendarOff, Laptop, LayoutGrid, PartyPopper, ScrollText, Users, Wifi } from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from './AppLogo.vue';

const page = usePage<SharedData>();
const isAdmin = computed(() => page.props.auth.user?.role === 'admin');

const mainNavItems: NavItem[] = [
    { title: 'Dashboard', href: route('dashboard'), icon: LayoutGrid },
    { title: 'Setup Docs', href: route('docs'), icon: BookOpen },
];

const adminNavItems = computed<NavItem[]>(() =>
    isAdmin.value
        ? [
              { title: 'Employees', href: route('admin.employees.index'), icon: Users },
              { title: 'Devices', href: route('admin.devices.index'), icon: Laptop },
              { title: 'Office Wi-Fi', href: route('admin.networks.index'), icon: Wifi },
              { title: 'Attendance', href: route('admin.attendance.index'), icon: CalendarCheck },
              { title: 'Holidays', href: route('admin.holidays.index'), icon: PartyPopper },
              { title: 'Leave', href: route('admin.leaves.index'), icon: CalendarOff },
              { title: 'Logs', href: route('admin.logs.index'), icon: ScrollText },
          ]
        : [],
);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain label="Overview" :items="mainNavItems" />
            <NavMain v-if="isAdmin" label="Admin" :items="adminNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
