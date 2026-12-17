<script setup lang="ts">
import AttendanceBadge from '@/components/AttendanceBadge.vue';
import DataTable from '@/components/DataTable.vue';
import PageHeader from '@/components/PageHeader.vue';
import StatCard from '@/components/StatCard.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import AttendanceFormDialog from '@/pages/admin/attendance/components/AttendanceFormDialog.vue';
import LeaveFormDialog from '@/pages/admin/leaves/components/LeaveFormDialog.vue';
import { type BreadcrumbItem, type EmployeeOption } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { AlarmClock, CalendarOff, UserCheck, UserPlus, Users, UserX } from 'lucide-vue-next';
import { computed, ref } from 'vue';

type RowStatus = 'present' | 'late' | 'holiday' | 'leave' | 'off' | 'absent';
type CardFilter = 'all' | 'present' | 'late' | 'absent';

const props = defineProps<{
    today: string;
    officeHours: string;
    stats: { employees: number; present: number; late: number; absent: number };
    rows: {
        id: number;
        name: string;
        employee_code: string | null;
        status: RowStatus;
        status_label: string | null;
        check_in: string | null;
        check_out: string | null;
        late_minutes: number;
    }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

const columns = [
    { label: 'Employee' },
    { label: 'Code' },
    { label: 'Status' },
    { label: 'Check-in' },
    { label: 'Check-out' },
    { label: 'Actions', align: 'right' as const },
];

const filter = ref<CardFilter>('all');
const toggleFilter = (next: CardFilter) => {
    filter.value = filter.value === next ? 'all' : next;
};

const filteredRows = computed(() => {
    if (filter.value === 'present') return props.rows.filter((r) => r.status === 'present' || r.status === 'late');
    if (filter.value === 'late') return props.rows.filter((r) => r.status === 'late');
    if (filter.value === 'absent') return props.rows.filter((r) => r.status === 'absent');
    return props.rows;
});

const employeeOptions = computed<EmployeeOption[]>(() =>
    props.rows.map((r) => ({ id: r.id, name: r.name, employee_code: r.employee_code })),
);

const attendanceOpen = ref(false);
const leaveOpen = ref(false);
const selectedUserId = ref<number | null>(null);

const openAttendance = (userId: number) => {
    selectedUserId.value = userId;
    attendanceOpen.value = true;
};

const openLeave = (userId: number) => {
    selectedUserId.value = userId;
    leaveOpen.value = true;
};
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <PageHeader title="Today's attendance" :description="`${today} · Office hours ${officeHours}`" />

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard
                    label="Total employees"
                    :value="stats.employees"
                    :icon="Users"
                    clickable
                    :active="filter === 'all'"
                    @click="filter = 'all'"
                />
                <StatCard
                    label="Present"
                    :value="stats.present"
                    :icon="UserCheck"
                    tone="good"
                    clickable
                    :active="filter === 'present'"
                    @click="toggleFilter('present')"
                />
                <StatCard
                    label="Late"
                    :value="stats.late"
                    :icon="AlarmClock"
                    tone="warn"
                    clickable
                    :active="filter === 'late'"
                    @click="toggleFilter('late')"
                />
                <StatCard
                    label="Absent"
                    :value="stats.absent"
                    :icon="UserX"
                    tone="bad"
                    clickable
                    :active="filter === 'absent'"
                    @click="toggleFilter('absent')"
                />
            </div>

            <DataTable :columns="columns" :empty="filteredRows.length === 0">
                <tr v-for="row in filteredRows" :key="row.id" class="border-t">
                    <td class="px-4 py-3 font-medium">{{ row.name }}</td>
                    <td class="px-4 py-3 text-muted-foreground">{{ row.employee_code ?? '-' }}</td>
                    <td class="px-4 py-3">
                        <AttendanceBadge
                            :present="!!row.check_in"
                            :late-minutes="row.late_minutes"
                            :status="row.status"
                            :label="row.status_label"
                        />
                    </td>
                    <td class="px-4 py-3 tabular-nums">{{ row.check_in ?? '-' }}</td>
                    <td class="px-4 py-3 tabular-nums">{{ row.check_out ?? '-' }}</td>
                    <td class="px-4 py-3 text-right">
                        <div v-if="row.status === 'absent'" class="inline-flex items-center gap-1">
                            <Button size="sm" variant="ghost" @click="openAttendance(row.id)">
                                <UserPlus class="h-3.5 w-3.5" />
                                Mark present
                            </Button>
                            <Button size="sm" variant="ghost" @click="openLeave(row.id)">
                                <CalendarOff class="h-3.5 w-3.5" />
                                Add leave
                            </Button>
                        </div>
                        <span v-else class="text-muted-foreground">-</span>
                    </td>
                </tr>
                <template #empty>
                    <template v-if="rows.length === 0">
                        No employees yet.
                        <Link :href="route('admin.employees.create')" class="font-medium text-foreground underline">Add one</Link>
                    </template>
                    <template v-else>
                        No employees in this filter.
                        <button type="button" class="font-medium text-foreground underline" @click="filter = 'all'">Show all</button>
                    </template>
                </template>
            </DataTable>
        </div>

        <AttendanceFormDialog
            v-model:open="attendanceOpen"
            :record="null"
            :employees="employeeOptions"
            :default-user-id="selectedUserId"
        />
        <LeaveFormDialog v-model:open="leaveOpen" :leave="null" :employees="employeeOptions" :default-user-id="selectedUserId" />
    </AppLayout>
</template>
