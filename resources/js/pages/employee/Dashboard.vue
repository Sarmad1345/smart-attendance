<script setup lang="ts">
import AttendanceBadge from '@/components/AttendanceBadge.vue';
import StatCard from '@/components/StatCard.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatLate } from '@/lib/attendance';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { AlarmClock, CalendarCheck, Clock } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    today: string;
    monthName: string;
    officeHours: string;
    todayCheckIn: string | null;
    todayLateMinutes: number;
    presentDays: number;
    lateDays: number;
    history: { id: number; date: string; check_in: string; late_minutes: number }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

const banner = computed(() => {
    if (!props.todayCheckIn) {
        return {
            cls: 'border-sidebar-border/70 bg-muted/40 dark:border-sidebar-border',
            title: 'No check-in yet today.',
            text: 'Check-in happens automatically when your laptop connects to the office Wi-Fi.',
        };
    }
    if (props.todayLateMinutes > 0) {
        return {
            cls: 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100',
            title: `You checked in at ${props.todayCheckIn}, ${formatLate(props.todayLateMinutes)} late.`,
            text: `Office starts at ${props.officeHours.split(' – ')[0]}.`,
        };
    }
    return {
        cls: 'border-green-200 bg-green-50 text-green-900 dark:border-green-900 dark:bg-green-950 dark:text-green-100',
        title: `You checked in on time at ${props.todayCheckIn}.`,
        text: '',
    };
});
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <div>
                <h1 class="text-xl font-semibold">My attendance</h1>
                <p class="text-sm text-muted-foreground">{{ today }} · Office hours {{ officeHours }}</p>
            </div>

            <div class="rounded-xl border p-5" :class="banner.cls">
                <p class="font-medium">{{ banner.title }}</p>
                <p v-if="banner.text" class="mt-1 text-sm opacity-80">{{ banner.text }}</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <StatCard
                    label="Today"
                    :value="todayCheckIn ?? 'Not checked in'"
                    :icon="Clock"
                    :tone="todayCheckIn ? (todayLateMinutes > 0 ? 'warn' : 'good') : 'neutral'"
                />
                <StatCard :label="`Present days in ${monthName}`" :value="presentDays" :icon="CalendarCheck" />
                <StatCard :label="`Late days in ${monthName}`" :value="lateDays" :icon="AlarmClock" :tone="lateDays > 0 ? 'warn' : 'neutral'" />
            </div>

            <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3 font-medium">Date</th>
                            <th class="px-4 py-3 font-medium">Check-in</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in history" :key="row.id" class="border-t">
                            <td class="px-4 py-3">{{ row.date }}</td>
                            <td class="px-4 py-3 tabular-nums">{{ row.check_in }}</td>
                            <td class="px-4 py-3"><AttendanceBadge present :late-minutes="row.late_minutes" /></td>
                        </tr>
                        <tr v-if="history.length === 0">
                            <td colspan="3" class="px-4 py-10 text-center text-muted-foreground">No attendance this month yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
