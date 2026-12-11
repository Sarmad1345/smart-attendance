<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { type EmployeeRow } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { Pencil, Trash2 } from 'lucide-vue-next';

defineProps<{ employees: EmployeeRow[] }>();

const destroy = (employee: EmployeeRow) => {
    if (confirm(`Delete ${employee.name}? Their devices and attendance history will be deleted too.`)) {
        router.delete(route('admin.employees.destroy', employee.id), { preserveScroll: true });
    }
};
</script>

<template>
    <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
        <table class="w-full text-sm">
            <thead class="bg-muted/50 text-left text-muted-foreground">
                <tr>
                    <th class="px-4 py-3 font-medium">Name</th>
                    <th class="px-4 py-3 font-medium">Email</th>
                    <th class="px-4 py-3 font-medium">Code</th>
                    <th class="px-4 py-3 font-medium">Office timing</th>
                    <th class="px-4 py-3 font-medium">Devices</th>
                    <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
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
                            <Button variant="ghost" size="icon" :aria-label="`Delete ${employee.name}`" @click="destroy(employee)">
                                <Trash2 class="h-4 w-4 text-red-600" />
                            </Button>
                        </div>
                    </td>
                </tr>
                <tr v-if="employees.length === 0">
                    <td colspan="6" class="px-4 py-10 text-center text-muted-foreground">No employees found.</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
