<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import StatCard from '@/components/StatCard.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type LogFiltersData, type LogRow, type Paginated } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Activity, CircleCheck, CircleX, RefreshCw } from 'lucide-vue-next';
import { onBeforeUnmount, ref, watch } from 'vue';
import LogFilters from './components/LogFilters.vue';
import LogTable from './components/LogTable.vue';

defineProps<{
    filters: LogFiltersData;
    logs: Paginated<LogRow>;
    last24h: { success: number; failed: number; total: number };
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Logs', href: route('admin.logs.index') }];

// Auto-refresh: poll the table every 10 seconds so new attempts show up on their own.
const auto = ref(false);
let timer: ReturnType<typeof setInterval> | undefined;
const refresh = () => router.reload({ only: ['logs', 'last24h'] });
watch(auto, (on) => {
    clearInterval(timer);
    if (on) timer = setInterval(refresh, 10000);
});
onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <Head title="Logs" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <PageHeader
                title="Check-in logs"
                description="Every attempt a laptop makes, so you can see why attendance is or is not marked."
                align="start"
            >
                <div class="flex items-center gap-2">
                    <Button variant="outline" size="sm" @click="refresh"><RefreshCw class="h-4 w-4" /> Refresh</Button>
                    <Button :variant="auto ? 'default' : 'outline'" size="sm" @click="auto = !auto">
                        <RefreshCw class="h-4 w-4" :class="{ 'animate-spin': auto }" /> {{ auto ? 'Live: on' : 'Live: off' }}
                    </Button>
                </div>
            </PageHeader>

            <div class="grid gap-4 sm:grid-cols-3">
                <StatCard label="Checked in (24h)" :value="last24h.success" :icon="CircleCheck" tone="good" />
                <StatCard label="Failed (24h)" :value="last24h.failed" :icon="CircleX" :tone="last24h.failed > 0 ? 'bad' : 'neutral'" />
                <StatCard label="Total calls (24h)" :value="last24h.total" :icon="Activity" />
            </div>

            <LogFilters :filters="filters" />
            <LogTable :logs="logs" />
        </div>
    </AppLayout>
</template>
