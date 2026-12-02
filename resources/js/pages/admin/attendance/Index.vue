<script setup lang="ts">
import AttendanceBadge from '@/components/AttendanceBadge.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type EmployeeOption } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';

const props = defineProps<{
    filters: { month: string; user_id: number | null };
    monthName: string;
    officeHours: string;
    employees: EmployeeOption[];
    summary: { id: number; name: string; employee_code: string | null; present_days: number; late_days: number }[];
    records: { id: number; date: string; employee: string; employee_code: string | null; check_in: string; late_minutes: number }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Attendance', href: route('admin.attendance.index') }];

const filters = reactive({ month: props.filters.month, user_id: props.filters.user_id });

watch(filters, () => {
    const query: Record<string, string | number> = { month: filters.month };
    if (filters.user_id) query.user_id = filters.user_id;
    router.get(route('admin.attendance.index'), query, { preserveState: true, preserveScroll: true, replace: true });
});
</script>

<template>
    <Head title="Attendance" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="text-xl font-semibold">Attendance report</h1>
                    <p class="text-sm text-muted-foreground">{{ monthName }} · Office hours {{ officeHours }}</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <div class="grid gap-1">
                        <Label for="month">Month</Label>
                        <Input id="month" v-model="filters.month" type="month" class="w-44" />
                    </div>
                    <div class="grid gap-1">
                        <Label for="employee">Employee</Label>
                        <NativeSelect id="employee" v-model="filters.user_id" class="w-56">
                            <option :value="null">All employees</option>
                            <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.name }}</option>
                        </NativeSelect>
                    </div>
                </div>
            </div>

            <section class="space-y-2">
                <h2 class="text-sm font-medium text-muted-foreground">Present days per employee</h2>
                <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-left text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3 font-medium">Employee</th>
                                <th class="px-4 py-3 font-medium">Code</th>
                                <th class="px-4 py-3 text-right font-medium">Present days</th>
                                <th class="px-4 py-3 text-right font-medium">Late days</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in summary" :key="row.id" class="border-t">
                                <td class="px-4 py-3 font-medium">{{ row.name }}</td>
                                <td class="px-4 py-3 text-muted-foreground">{{ row.employee_code ?? '-' }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ row.present_days }}</td>
                                <td class="px-4 py-3 text-right tabular-nums" :class="{ 'text-amber-600 dark:text-amber-400': row.late_days > 0 }">
                                    {{ row.late_days }}
                                </td>
                            </tr>
                            <tr v-if="summary.length === 0">
                                <td colspan="4" class="px-4 py-8 text-center text-muted-foreground">No employees.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="space-y-2">
                <h2 class="text-sm font-medium text-muted-foreground">Daily check-ins</h2>
                <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-left text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3 font-medium">Date</th>
                                <th class="px-4 py-3 font-medium">Employee</th>
                                <th class="px-4 py-3 font-medium">Check-in</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in records" :key="row.id" class="border-t">
                                <td class="px-4 py-3">{{ row.date }}</td>
                                <td class="px-4 py-3">
                                    {{ row.employee }}
                                    <span v-if="row.employee_code" class="text-muted-foreground">({{ row.employee_code }})</span>
                                </td>
                                <td class="px-4 py-3 tabular-nums">{{ row.check_in }}</td>
                                <td class="px-4 py-3"><AttendanceBadge present :late-minutes="row.late_minutes" /></td>
                            </tr>
                            <tr v-if="records.length === 0">
                                <td colspan="4" class="px-4 py-8 text-center text-muted-foreground">No check-ins in {{ monthName }}.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
