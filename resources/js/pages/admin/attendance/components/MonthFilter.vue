<script setup lang="ts">
import NativeSelect from '@/components/NativeSelect.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type AttendanceFilters, type EmployeeOption } from '@/types';
import { router } from '@inertiajs/vue3';
import { reactive, ref, watch } from 'vue';

const props = defineProps<{ filters: AttendanceFilters; employees: EmployeeOption[] }>();

const current = reactive({ month: props.filters.month, date: props.filters.date ?? '', user_id: props.filters.user_id });
const mode = ref<'month' | 'day'>(props.filters.date ? 'day' : 'month');

const setMode = (next: 'month' | 'day') => {
    mode.value = next;
    if (next === 'month') {
        current.date = '';
        return;
    }
    if (!current.date) {
        const today = new Date().toLocaleDateString('en-CA');
        current.date = today.startsWith(current.month) ? today : `${current.month}-01`;
    }
};

const pickMonth = (value: string | number) => {
    current.month = String(value);
    current.date = '';
};

const pickDate = (value: string | number) => {
    current.date = String(value);
    if (current.date) current.month = current.date.slice(0, 7);
};

const openPicker = (event: Event) => (event.target as HTMLInputElement).showPicker?.();

watch(current, () => {
    const query: Record<string, string | number> = { month: current.month };
    if (current.date) query.date = current.date;
    if (current.user_id) query.user_id = current.user_id;
    router.get(route('admin.attendance.index'), query, { preserveState: true, preserveScroll: true, replace: true });
});
</script>

<template>
    <div class="flex flex-wrap items-end gap-3">
        <div class="grid gap-1">
            <div class="flex items-center justify-between gap-2">
                <Label :for="mode === 'month' ? 'month' : 'date'">{{ mode === 'month' ? 'Month' : 'Date' }}</Label>
                <div class="inline-flex rounded-md border bg-muted p-0.5 text-xs">
                    <button
                        type="button"
                        class="rounded px-2 py-0.5 transition-colors"
                        :class="mode === 'month' ? 'bg-background font-medium text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'"
                        @click="setMode('month')"
                    >
                        Month
                    </button>
                    <button
                        type="button"
                        class="rounded px-2 py-0.5 transition-colors"
                        :class="mode === 'day' ? 'bg-background font-medium text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'"
                        @click="setMode('day')"
                    >
                        Day
                    </button>
                </div>
            </div>
            <Input
                v-if="mode === 'month'"
                id="month"
                :model-value="current.month"
                type="month"
                class="w-44 cursor-pointer dark:[color-scheme:dark]"
                @update:model-value="pickMonth"
                @click="openPicker"
            />
            <Input
                v-else
                id="date"
                :model-value="current.date"
                type="date"
                class="w-44 cursor-pointer dark:[color-scheme:dark]"
                @update:model-value="pickDate"
                @click="openPicker"
            />
        </div>
        <div class="grid gap-1">
            <Label for="employee">Employee</Label>
            <NativeSelect id="employee" v-model="current.user_id" class="w-56">
                <option :value="null">All employees</option>
                <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.name }}</option>
            </NativeSelect>
        </div>
        <slot />
    </div>
</template>
