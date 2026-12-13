<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type EmployeeOption, type LeaveRow } from '@/types';
import { Head } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { ref } from 'vue';
import LeaveFormDialog from './components/LeaveFormDialog.vue';
import LeaveTable from './components/LeaveTable.vue';

defineProps<{ leaves: LeaveRow[]; employees: EmployeeOption[] }>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Leave', href: route('admin.leaves.index') }];

const open = ref(false);
const editing = ref<LeaveRow | null>(null);

const openForm = (leave: LeaveRow | null) => {
    editing.value = leave;
    open.value = true;
};
</script>

<template>
    <Head title="Leave" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <PageHeader title="Employee leave" description="Days when one employee is away. They cannot check in and are not counted absent.">
                <Button :disabled="employees.length === 0" @click="openForm(null)"><Plus class="h-4 w-4" /> Add leave</Button>
            </PageHeader>

            <LeaveTable :leaves="leaves" @edit="openForm" />
        </div>

        <LeaveFormDialog v-model:open="open" :leave="editing" :employees="employees" />
    </AppLayout>
</template>
