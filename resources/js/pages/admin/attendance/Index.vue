<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    type AttendanceFilters,
    type AttendanceRow,
    type AttendanceSummaryRow,
    type BreadcrumbItem,
    type CalendarDay,
    type EmployeeOption,
} from '@/types';
import { Head } from '@inertiajs/vue3';
import { Download, Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import AttendanceCalendar from './components/AttendanceCalendar.vue';
import AttendanceFormDialog from './components/AttendanceFormDialog.vue';
import AttendanceSummaryTable from './components/AttendanceSummaryTable.vue';
import AttendanceTable from './components/AttendanceTable.vue';
import MonthFilter from './components/MonthFilter.vue';

const props = defineProps<{
    filters: AttendanceFilters;
    monthName: string;
    officeHours: string;
    employees: EmployeeOption[];
    summary: AttendanceSummaryRow[];
    records: AttendanceRow[];
    calendar: CalendarDay[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Attendance', href: route('admin.attendance.index') }];

const exportUrl = computed(() => {
    const { month, user_id } = props.filters;

    return route('admin.attendance.export', user_id ? { month, user_id } : { month });
});

const open = ref(false);
const editing = ref<AttendanceRow | null>(null);

const openForm = (row: AttendanceRow | null) => {
    editing.value = row;
    open.value = true;
};
</script>

<template>
    <Head title="Attendance" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <PageHeader title="Attendance report" :description="`${monthName} · Office hours ${officeHours}`" align="end">
                <MonthFilter :filters="filters" :employees="employees">
                    <Button variant="outline" as-child>
                        <a :href="exportUrl"><Download class="h-4 w-4" /> Export CSV</a>
                    </Button>
                    <Button :disabled="employees.length === 0" @click="openForm(null)"><Plus class="h-4 w-4" /> Add attendance</Button>
                </MonthFilter>
            </PageHeader>

            <AttendanceSummaryTable :summary="summary" />
            <AttendanceCalendar v-if="calendar.length" :days="calendar" />
            <AttendanceTable :records="records" :month-name="filters.date ?? monthName" @edit="openForm" />
        </div>

        <AttendanceFormDialog v-model:open="open" :record="editing" :employees="employees" :default-user-id="filters.user_id" />
    </AppLayout>
</template>
