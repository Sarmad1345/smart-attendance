<script setup lang="ts">
import DataTable from '@/components/DataTable.vue';
import { type AttendanceSummaryRow } from '@/types';

defineProps<{ summary: AttendanceSummaryRow[] }>();

const columns = [
    { label: 'Employee' },
    { label: 'Code' },
    { label: 'Present days', class: 'text-right' },
    { label: 'Late days', class: 'text-right' },
];
</script>

<template>
    <section class="space-y-2">
        <h2 class="text-sm font-medium text-muted-foreground">Present days per employee</h2>
        <DataTable :columns="columns" :empty="summary.length === 0">
            <tr v-for="row in summary" :key="row.id" class="border-t">
                <td class="px-4 py-3 font-medium">{{ row.name }}</td>
                <td class="px-4 py-3 text-muted-foreground">{{ row.employee_code ?? '-' }}</td>
                <td class="px-4 py-3 text-right tabular-nums">{{ row.present_days }}</td>
                <td class="px-4 py-3 text-right tabular-nums" :class="{ 'text-amber-600 dark:text-amber-400': row.late_days > 0 }">
                    {{ row.late_days }}
                </td>
            </tr>
            <template #empty>No employees.</template>
        </DataTable>
    </section>
</template>
