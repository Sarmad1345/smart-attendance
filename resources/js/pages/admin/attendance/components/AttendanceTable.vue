<script setup lang="ts">
import AttendanceBadge from '@/components/AttendanceBadge.vue';
import DataTable from '@/components/DataTable.vue';
import { Button } from '@/components/ui/button';
import { type AttendanceRow } from '@/types';
import { Pencil } from 'lucide-vue-next';

defineProps<{ records: AttendanceRow[]; monthName: string }>();

const emit = defineEmits<{ edit: [row: AttendanceRow] }>();

const columns = [
    { label: 'Date' },
    { label: 'Employee' },
    { label: 'Check-in' },
    { label: 'Check-out' },
    { label: 'Status' },
    { label: 'Actions', srOnly: true },
];
</script>

<template>
    <section class="space-y-2">
        <h2 class="text-sm font-medium text-muted-foreground">Daily check-ins</h2>
        <DataTable :columns="columns" :empty="records.length === 0">
            <tr v-for="row in records" :key="row.id" class="border-t">
                <td class="px-4 py-3">{{ row.date }}</td>
                <td class="px-4 py-3">
                    {{ row.employee }}
                    <span v-if="row.employee_code" class="text-muted-foreground">({{ row.employee_code }})</span>
                </td>
                <td class="px-4 py-3 tabular-nums">{{ row.check_in }}</td>
                <td class="px-4 py-3 tabular-nums">
                    <span v-if="row.in_office" class="text-green-600 dark:text-green-400">In office</span>
                    <template v-else>{{ row.check_out ?? '-' }}</template>
                    <span v-if="row.early_minutes > 0" class="ml-1 text-xs text-amber-600 dark:text-amber-400"
                        >{{ row.early_minutes }} min early</span
                    >
                </td>
                <td class="px-4 py-3">
                    <AttendanceBadge present :late-minutes="row.late_minutes" />
                    <span v-if="row.manual" class="ml-2 text-xs text-muted-foreground" :title="row.note ?? ''">Manual</span>
                </td>
                <td class="px-4 py-3 text-right">
                    <Button variant="ghost" size="icon" title="Edit" :aria-label="`Edit ${row.employee} ${row.date}`" @click="emit('edit', row)">
                        <Pencil class="h-4 w-4" />
                    </Button>
                </td>
            </tr>
            <template #empty>No check-ins in {{ monthName }}.</template>
        </DataTable>
    </section>
</template>
