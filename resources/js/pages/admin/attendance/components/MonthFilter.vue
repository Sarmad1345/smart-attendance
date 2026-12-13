<script setup lang="ts">
import NativeSelect from '@/components/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type AttendanceFilters, type EmployeeOption } from '@/types';
import { router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';

const props = defineProps<{ filters: AttendanceFilters; employees: EmployeeOption[] }>();

const current = reactive({ month: props.filters.month, date: props.filters.date ?? '', user_id: props.filters.user_id });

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
            <Label for="month">Month</Label>
            <Input
                id="month"
                :model-value="current.month"
                type="month"
                class="w-44 cursor-pointer dark:[color-scheme:dark]"
                @update:model-value="pickMonth"
                @click="openPicker"
            />
        </div>
        <div class="grid gap-1">
            <Label for="date">Date</Label>
            <Input
                id="date"
                :model-value="current.date"
                type="date"
                class="w-44 cursor-pointer dark:[color-scheme:dark]"
                @update:model-value="pickDate"
                @click="openPicker"
            />
        </div>
        <Button v-if="current.date" variant="ghost" @click="current.date = ''">All dates</Button>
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
