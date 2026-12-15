<script setup lang="ts">
import { formatLate } from '@/lib/attendance';
import { computed } from 'vue';

const props = defineProps<{
    present: boolean;
    lateMinutes?: number;
    status?: 'present' | 'late' | 'holiday' | 'leave' | 'off' | 'absent';
    label?: string | null;
}>();

const state = computed(() => {
    if (props.status === 'holiday') {
        return { text: props.label ? `Holiday · ${props.label}` : 'Holiday', cls: 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300' };
    }
    if (props.status === 'leave') {
        return { text: props.label ? `Leave · ${props.label}` : 'Leave', cls: 'bg-purple-100 text-purple-800 dark:bg-purple-950 dark:text-purple-300' };
    }
    if (props.status === 'off') {
        return { text: 'Day off', cls: 'bg-muted text-muted-foreground' };
    }
    if (!props.present) return { text: 'Absent', cls: 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300' };
    if (props.lateMinutes && props.lateMinutes > 0) {
        return { text: `Late · ${formatLate(props.lateMinutes)}`, cls: 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' };
    }
    return { text: 'On time', cls: 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300' };
});
</script>

<template>
    <span class="inline-flex items-center whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium" :class="state.cls">
        {{ state.text }}
    </span>
</template>
