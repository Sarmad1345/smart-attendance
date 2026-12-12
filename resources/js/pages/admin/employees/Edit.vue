<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type EmployeeFormData } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import EmployeeForm from './components/EmployeeForm.vue';

const props = defineProps<{
    employee: {
        id: number;
        name: string;
        email: string;
        employee_code: string | null;
        shift_start: string | null;
        shift_end: string | null;
        works_saturday: boolean;
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Employees', href: route('admin.employees.index') },
    { title: props.employee.name, href: route('admin.employees.edit', props.employee.id) },
];

const form = useForm<EmployeeFormData>({
    name: props.employee.name,
    email: props.employee.email,
    employee_code: props.employee.employee_code ?? '',
    shift_start: props.employee.shift_start ?? '',
    shift_end: props.employee.shift_end ?? '',
    works_saturday: props.employee.works_saturday,
    password: '',
});

const submit = () => form.put(route('admin.employees.update', props.employee.id));
</script>

<template>
    <Head :title="`Edit ${employee.name}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-4">
            <Heading :title="`Edit ${employee.name}`" />
            <EmployeeForm v-model:form="form" submit-label="Save changes" password-optional @submit="submit" />
        </div>
    </AppLayout>
</template>
