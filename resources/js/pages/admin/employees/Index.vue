<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

interface EmployeeRow {
    id: number;
    name: string;
    email: string;
    employee_code: string | null;
    devices_count: number;
    timing: string;
    custom_timing: boolean;
}

const props = defineProps<{
    employees: Paginated<EmployeeRow>;
    search: string;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Employees', href: route('admin.employees.index') }];

const search = ref(props.search);
const runSearch = useDebounceFn(() => {
    router.get(route('admin.employees.index'), search.value ? { search: search.value } : {}, { preserveState: true, replace: true });
}, 300);

const destroy = (employee: EmployeeRow) => {
    if (confirm(`Delete ${employee.name}? Their devices and attendance history will be deleted too.`)) {
        router.delete(route('admin.employees.destroy', employee.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Employees" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold">Employees</h1>
                    <p class="text-sm text-muted-foreground">{{ employees.total }} total</p>
                </div>
                <div class="flex items-center gap-2">
                    <Input v-model="search" placeholder="Search name, email or code" class="w-64" @input="runSearch" />
                    <Button as-child>
                        <Link :href="route('admin.employees.create')"><Plus class="h-4 w-4" /> Add employee</Link>
                    </Button>
                </div>
            </div>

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
                        <tr v-for="employee in employees.data" :key="employee.id" class="border-t">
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
                        <tr v-if="employees.data.length === 0">
                            <td colspan="6" class="px-4 py-10 text-center text-muted-foreground">No employees found.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <nav v-if="employees.links.length > 3" class="flex flex-wrap gap-1" aria-label="Pagination">
                <template v-for="link in employees.links" :key="link.label">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        preserve-scroll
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
