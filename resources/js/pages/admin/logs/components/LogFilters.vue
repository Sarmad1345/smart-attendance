<script setup lang="ts">
import NativeSelect from '@/components/NativeSelect.vue';
import { Label } from '@/components/ui/label';
import { RESULTS } from '@/lib/checkInResults';
import { type LogFiltersData } from '@/types';
import { router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';

const props = defineProps<{ filters: LogFiltersData }>();

const current = reactive({ result: props.filters.result ?? '', only_errors: props.filters.only_errors });

watch(current, () => {
    const query: Record<string, string> = {};
    if (current.result) query.result = current.result;
    if (current.only_errors) query.only_errors = '1';
    router.get(route('admin.logs.index'), query, { preserveState: true, preserveScroll: true, replace: true });
});
</script>

<template>
    <div class="flex flex-wrap items-end gap-3">
        <div class="grid gap-1">
            <Label for="result">Result</Label>
            <NativeSelect id="result" v-model="current.result" class="w-56">
                <option value="">All results</option>
                <option v-for="(meta, key) in RESULTS" :key="key" :value="key">{{ meta.label }}</option>
            </NativeSelect>
        </div>
        <Label for="only_errors" class="flex items-center gap-2 pb-2">
            <input id="only_errors" v-model="current.only_errors" type="checkbox" class="h-4 w-4 rounded border-input" />
            Errors only
        </Label>
    </div>
</template>
