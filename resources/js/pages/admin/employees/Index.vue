<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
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
            <PageHeader title="Employees" :description="`${employees.total} total`">
                <div class="flex items-center gap-2">
                    <Input v-model="search" placeholder="Search name, email or code" class="w-64" @input="runSearch" />
                    <Button as-child>
                        <Link :href="route('admin.employees.create')"><Plus class="h-4 w-4" /> Add employee</Link>
                    </Button>
                </div>
            </PageHeader>

            <EmployeeTable :employees="employees.data" />
            <Pagination :links="employees.links" />
        </div>
    </AppLayout>
</template>
