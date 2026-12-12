<script setup lang="ts">
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataTable from '@/components/DataTable.vue';
import { Button } from '@/components/ui/button';
import { type EmployeeRow } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { Pencil, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{ employees: EmployeeRow[] }>();

const columns = [
    { label: 'Name' },
    { label: 'Email' },
    { label: 'Code' },
    { label: 'Office timing' },
    { label: 'Devices' },
    { label: 'Actions', srOnly: true },
];

const pending = ref<EmployeeRow | null>(null);

const destroy = () => {
    if (pending.value) router.delete(route('admin.employees.destroy', pending.value.id), { preserveScroll: true });
    pending.value = null;
};
</script>

<template>
    <DataTable :columns="columns" :empty="employees.length === 0">
        <tr v-for="employee in employees" :key="employee.id" class="border-t">
            <td class="px-4 py-3 font-medium">{{ employee.name }}</td>
            <td class="px-4 py-3 text-muted-foreground">{{ employee.email }}</td>
            <td class="px-4 py-3">{{ employee.employee_code ?? '-' }}</td>
            <td class="whitespace-nowrap px-4 py-3" :class="{ 'text-muted-foreground': !employee.custom_timing }">
                {{ employee.timing }}
            </td>
            <td class="px-4 py-3 tabular-nums">{{ employee.devices_count }}</td>
            <td class="px-4 py-3">
                <div class="flex justify-end gap-1">
                    <Button variant="ghost" size="icon" as-child>
                        <Link :href="route('admin.employees.edit', employee.id)" :aria-label="`Edit ${employee.name}`">
                            <Pencil class="h-4 w-4" />
                        </Link>
                    </Button>
                    <Button variant="ghost" size="icon" :aria-label="`Delete ${employee.name}`" @click="pending = employee">
                        <Trash2 class="h-4 w-4 text-red-600" />
                    </Button>
                </div>
            </td>
        </tr>
        <template #empty>No employees found.</template>
    </DataTable>

    <ConfirmDialog
        :open="!!pending"
        :title="`Delete ${pending?.name ?? ''}?`"
        description="Their devices and attendance history will be deleted too. This cannot be undone."
        @close="pending = null"
        @confirm="destroy"
    />
</template>
