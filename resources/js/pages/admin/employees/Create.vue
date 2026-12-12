<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type EmployeeFormData } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import EmployeeForm from './components/EmployeeForm.vue';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Employees', href: route('admin.employees.index') },
    { title: 'Add employee', href: route('admin.employees.create') },
];

const form = useForm<EmployeeFormData>({
    name: '',
    email: '',
    employee_code: '',
    shift_start: '',
    shift_end: '',
    works_saturday: true,
    password: '',
});

const submit = () => form.post(route('admin.employees.store'));
</script>

<template>
    <Head title="Add employee" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-4">
            <Heading title="Add employee" description="The employee can log in with this email and password to see their attendance." />
            <EmployeeForm v-model:form="form" submit-label="Add employee" @submit="submit" />
        </div>
    </AppLayout>
</template>
