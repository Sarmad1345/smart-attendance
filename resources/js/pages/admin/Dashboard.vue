<script setup lang="ts">
import AttendanceBadge from '@/components/AttendanceBadge.vue';
import StatCard from '@/components/StatCard.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { AlarmClock, UserCheck, Users, UserX } from 'lucide-vue-next';

defineProps<{
    today: string;
    officeHours: string;
    stats: { employees: number; present: number; late: number; absent: number };
    rows: { id: number; name: string; employee_code: string | null; check_in: string | null; late_minutes: number }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <div>
                <h1 class="text-xl font-semibold">Today's attendance</h1>
                <p class="text-sm text-muted-foreground">{{ today }} · Office hours {{ officeHours }}</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard label="Total employees" :value="stats.employees" :icon="Users" />
                <StatCard label="Present" :value="stats.present" :icon="UserCheck" tone="good" />
                <StatCard label="Late" :value="stats.late" :icon="AlarmClock" tone="warn" />
                <StatCard label="Absent" :value="stats.absent" :icon="UserX" tone="bad" />
            </div>

            <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3 font-medium">Employee</th>
                            <th class="px-4 py-3 font-medium">Code</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 font-medium">Check-in</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in rows" :key="row.id" class="border-t">
                            <td class="px-4 py-3 font-medium">{{ row.name }}</td>
                            <td class="px-4 py-3 text-muted-foreground">{{ row.employee_code ?? '-' }}</td>
                            <td class="px-4 py-3"><AttendanceBadge :present="!!row.check_in" :late-minutes="row.late_minutes" /></td>
                            <td class="px-4 py-3 tabular-nums">{{ row.check_in ?? '-' }}</td>
                        </tr>
                        <tr v-if="rows.length === 0">
                            <td colspan="4" class="px-4 py-10 text-center text-muted-foreground">
                                No employees yet.
                                <Link :href="route('admin.employees.create')" class="font-medium text-foreground underline">Add one</Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
