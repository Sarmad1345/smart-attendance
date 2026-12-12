<script setup lang="ts">
import NativeSelect from '@/components/NativeSelect.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type AttendanceFilters, type EmployeeOption } from '@/types';
import { router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';

const props = defineProps<{ filters: AttendanceFilters; employees: EmployeeOption[] }>();

const current = reactive({ month: props.filters.month, user_id: props.filters.user_id });

watch(current, () => {
    const query: Record<string, string | number> = { month: current.month };
    if (current.user_id) query.user_id = current.user_id;
    router.get(route('admin.attendance.index'), query, { preserveState: true, preserveScroll: true, replace: true });
});
</script>

<template>
    <div class="flex flex-wrap items-end gap-3">
        <div class="grid gap-1">
            <Label for="month">Month</Label>
            <Input id="month" v-model="current.month" type="month" class="w-44" />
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
