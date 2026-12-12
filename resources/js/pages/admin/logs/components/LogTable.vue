<script setup lang="ts">
import DataTable from '@/components/DataTable.vue';
import Pagination from '@/components/Pagination.vue';
import { resultBadge, toneClass } from '@/lib/checkInResults';
import { type LogRow, type Paginated } from '@/types';

defineProps<{ logs: Paginated<LogRow> }>();

const columns = [{ label: 'Time' }, { label: 'Employee / device' }, { label: 'Wi-Fi' }, { label: 'IP' }, { label: 'Result' }, { label: 'Message' }];
</script>

<template>
    <DataTable :columns="columns" :empty="logs.data.length === 0">
        <tr v-for="log in logs.data" :key="log.id" class="border-t align-top">
            <td class="whitespace-nowrap px-4 py-3 tabular-nums text-muted-foreground">{{ log.time ?? '-' }}</td>
            <td class="px-4 py-3">
                <div class="font-medium">{{ log.employee ?? 'Unknown' }}</div>
                <div class="text-xs text-muted-foreground">{{ log.device ?? 'no device' }}</div>
            </td>
            <td class="px-4 py-3">
                <div>{{ log.ssid || '-' }}</div>
                <div class="font-mono text-xs text-muted-foreground">{{ log.bssid || '-' }}</div>
            </td>
            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-muted-foreground">{{ log.ip_address ?? '-' }}</td>
            <td class="px-4 py-3">
                <span
                    class="inline-flex items-center whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium"
                    :class="toneClass(resultBadge(log.result).tone)"
                >
                    {{ resultBadge(log.result).label }}
                </span>
                <span class="ml-1 text-xs text-muted-foreground">{{ log.status }}</span>
            </td>
            <td class="px-4 py-3 text-muted-foreground">{{ log.message ?? '-' }}</td>
        </tr>
        <template #empty>No check-in attempts logged yet.</template>
    </DataTable>

    <Pagination :links="logs.links" preserve-state />
</template>
