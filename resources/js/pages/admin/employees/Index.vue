<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type EmployeeRow, type Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { Plus } from 'lucide-vue-next';
import { ref } from 'vue';
import EmployeeTable from './components/EmployeeTable.vue';

const props = defineProps<{
    employees: Paginated<EmployeeRow>;
    search: string;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Employees', href: route('admin.employees.index') }];

const search = ref(props.search);
const runSearch = useDebounceFn(() => {
    router.get(route('admin.employees.index'), search.value ? { search: search.value } : {}, { preserveState: true, replace: true });
}, 300);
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

            <EmployeeTable :employees="employees.data" />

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
