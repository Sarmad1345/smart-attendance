<script setup lang="ts">
import NativeSelect from '@/components/NativeSelect.vue';
import StatCard from '@/components/StatCard.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Activity, CircleCheck, CircleX, RefreshCw } from 'lucide-vue-next';
import { onBeforeUnmount, reactive, ref, watch } from 'vue';

interface LogRow {
    id: number;
    time: string | null;
    employee: string | null;
    employee_code: string | null;
    device: string | null;
    ssid: string | null;
    bssid: string | null;
    ip_address: string | null;
    status: number;
    result: string;
    message: string | null;
}

const props = defineProps<{
    filters: { result: string | null; only_errors: boolean };
    logs: Paginated<LogRow>;
    last24h: { success: number; failed: number; total: number };
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Logs', href: route('admin.logs.index') }];

const RESULTS: Record<string, { label: string; tone: 'good' | 'bad' | 'warn' }> = {
    success: { label: 'Checked in', tone: 'good' },
    already: { label: 'Already in', tone: 'good' },
    not_office_network: { label: 'Not office Wi-Fi', tone: 'bad' },
    home_network: { label: 'Home Wi-Fi', tone: 'warn' },
    outside_hours: { label: 'Outside office hours', tone: 'warn' },
    agent_error: { label: 'Laptop script error', tone: 'bad' },
    invalid_token: { label: 'Bad token', tone: 'bad' },
    wrong_ip: { label: 'Wrong IP', tone: 'bad' },
    validation_error: { label: 'Bad request', tone: 'warn' },
};

const toneClass = (tone: string) =>
    tone === 'good'
        ? 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300'
        : tone === 'warn'
          ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'
          : 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300';

const badge = (result: string) => RESULTS[result] ?? { label: result, tone: 'warn' as const };

const filters = reactive({ result: props.filters.result ?? '', only_errors: props.filters.only_errors });

watch(filters, () => {
    const query: Record<string, string> = {};
    if (filters.result) query.result = filters.result;
    if (filters.only_errors) query.only_errors = '1';
    router.get(route('admin.logs.index'), query, { preserveState: true, preserveScroll: true, replace: true });
});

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
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-xl font-semibold">Check-in logs</h1>
                    <p class="text-sm text-muted-foreground">Every attempt a laptop makes, so you can see why attendance is or is not marked.</p>
                </div>
                <div class="flex items-center gap-2">
                    <Button variant="outline" size="sm" @click="refresh"><RefreshCw class="h-4 w-4" /> Refresh</Button>
                    <Button :variant="auto ? 'default' : 'outline'" size="sm" @click="auto = !auto">
                        <RefreshCw class="h-4 w-4" :class="{ 'animate-spin': auto }" /> {{ auto ? 'Live: on' : 'Live: off' }}
                    </Button>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <StatCard label="Checked in (24h)" :value="last24h.success" :icon="CircleCheck" tone="good" />
                <StatCard label="Failed (24h)" :value="last24h.failed" :icon="CircleX" :tone="last24h.failed > 0 ? 'bad' : 'neutral'" />
                <StatCard label="Total calls (24h)" :value="last24h.total" :icon="Activity" />
            </div>

            <div class="flex flex-wrap items-end gap-3">
                <div class="grid gap-1">
                    <Label for="result">Result</Label>
                    <NativeSelect id="result" v-model="filters.result" class="w-56">
                        <option value="">All results</option>
                        <option v-for="(meta, key) in RESULTS" :key="key" :value="key">{{ meta.label }}</option>
                    </NativeSelect>
                </div>
                <Label for="only_errors" class="flex items-center gap-2 pb-2">
                    <input id="only_errors" v-model="filters.only_errors" type="checkbox" class="h-4 w-4 rounded border-input" />
                    Errors only
                </Label>
            </div>

            <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3 font-medium">Time</th>
                            <th class="px-4 py-3 font-medium">Employee / device</th>
                            <th class="px-4 py-3 font-medium">Wi-Fi</th>
                            <th class="px-4 py-3 font-medium">IP</th>
                            <th class="px-4 py-3 font-medium">Result</th>
                            <th class="px-4 py-3 font-medium">Message</th>
                        </tr>
                    </thead>
                    <tbody>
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
                                    :class="toneClass(badge(log.result).tone)"
                                >
                                    {{ badge(log.result).label }}
                                </span>
                                <span class="ml-1 text-xs text-muted-foreground">{{ log.status }}</span>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">{{ log.message ?? '-' }}</td>
                        </tr>
                        <tr v-if="logs.data.length === 0">
                            <td colspan="6" class="px-4 py-10 text-center text-muted-foreground">No check-in attempts logged yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <nav v-if="logs.links.length > 3" class="flex flex-wrap gap-1" aria-label="Pagination">
                <template v-for="link in logs.links" :key="link.label">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        preserve-scroll
                        preserve-state
                        class="rounded-md border px-3 py-1.5 text-sm"
                        :class="link.active ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'"
                    >
                        <span v-html="link.label" />
                    </Link>
                    <span v-else class="rounded-md border px-3 py-1.5 text-sm text-muted-foreground opacity-50" v-html="link.label" />
                </template>
            </nav>
        </div>
    </AppLayout>
</template>
