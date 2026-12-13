<script setup lang="ts">
import { type CalendarDay, type CalendarStatus } from '@/types';
import { computed } from 'vue';

const props = defineProps<{ days: CalendarDay[] }>();

const weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

const statuses: Record<CalendarStatus, { text: string; cls: string }> = {
    present: { text: 'Present', cls: 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300' },
    late: { text: 'Late', cls: 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' },
    holiday: { text: 'Holiday', cls: 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300' },
    leave: { text: 'Leave', cls: 'bg-purple-100 text-purple-800 dark:bg-purple-950 dark:text-purple-300' },
    off: { text: 'Off', cls: 'bg-muted text-muted-foreground' },
    absent: { text: 'Absent', cls: 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300' },
};

// Empty cells before the 1st.
const offset = computed(() => (new Date(`${props.days[0].date}T00:00:00`).getDay() + 6) % 7);
</script>

<template>
    <div class="overflow-x-auto rounded-xl border p-3">
        <div class="grid min-w-[40rem] grid-cols-7 gap-1">
            <div v-for="name in weekdays" :key="name" class="px-2 py-1 text-xs font-medium text-muted-foreground">{{ name }}</div>
            <div v-for="n in offset" :key="`blank-${n}`" />
            <div v-for="d in days" :key="d.date" class="min-h-20 rounded-lg border p-2 text-xs" :class="d.status ? statuses[d.status].cls : ''">
                <div class="font-semibold">{{ d.day }}</div>
                <div v-if="d.status" class="font-medium">{{ statuses[d.status].text }}</div>
                <div v-if="d.check_in">
                    {{ d.check_in }}<span v-if="d.check_out"> – {{ d.check_out }}</span>
                </div>
                <div v-if="d.label" class="truncate" :title="d.label">{{ d.label }}</div>
            </div>
        </div>
    </div>
</template>
