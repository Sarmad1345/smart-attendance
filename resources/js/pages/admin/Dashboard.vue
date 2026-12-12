<script setup lang="ts">
import AttendanceBadge from '@/components/AttendanceBadge.vue';
import DataTable from '@/components/DataTable.vue';
import PageHeader from '@/components/PageHeader.vue';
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

const columns = [{ label: 'Employee' }, { label: 'Code' }, { label: 'Status' }, { label: 'Check-in' }];
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <PageHeader title="Today's attendance" :description="`${today} · Office hours ${officeHours}`" />

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard label="Total employees" :value="stats.employees" :icon="Users" />
                <StatCard label="Present" :value="stats.present" :icon="UserCheck" tone="good" />
                <StatCard label="Late" :value="stats.late" :icon="AlarmClock" tone="warn" />
                <StatCard label="Absent" :value="stats.absent" :icon="UserX" tone="bad" />
            </div>

            <DataTable :columns="columns" :empty="rows.length === 0">
                <tr v-for="row in rows" :key="row.id" class="border-t">
                    <td class="px-4 py-3 font-medium">{{ row.name }}</td>
                    <td class="px-4 py-3 text-muted-foreground">{{ row.employee_code ?? '-' }}</td>
                    <td class="px-4 py-3"><AttendanceBadge :present="!!row.check_in" :late-minutes="row.late_minutes" /></td>
                    <td class="px-4 py-3 tabular-nums">{{ row.check_in ?? '-' }}</td>
                </tr>
                <template #empty>
                    No employees yet.
                    <Link :href="route('admin.employees.create')" class="font-medium text-foreground underline">Add one</Link>
                </template>
            </DataTable>
        </div>
    </AppLayout>
</template>
