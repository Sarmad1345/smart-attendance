<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type HolidayRow } from '@/types';
import { Head } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { ref } from 'vue';
import HolidayFormDialog from './components/HolidayFormDialog.vue';
import HolidayTable from './components/HolidayTable.vue';

defineProps<{ holidays: HolidayRow[] }>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Holidays', href: route('admin.holidays.index') }];

const open = ref(false);
const editing = ref<HolidayRow | null>(null);

const openForm = (holiday: HolidayRow | null) => {
    editing.value = holiday;
    open.value = true;
};
</script>

<template>
    <Head title="Holidays" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <PageHeader title="Holidays" description="Company holidays for everyone. Check-in is closed on these days and nobody is counted absent.">
                <Button @click="openForm(null)"><Plus class="h-4 w-4" /> Add holiday</Button>
            </PageHeader>

            <HolidayTable :holidays="holidays" @edit="openForm" />
        </div>

        <HolidayFormDialog v-model:open="open" :holiday="editing" />
    </AppLayout>
</template>
