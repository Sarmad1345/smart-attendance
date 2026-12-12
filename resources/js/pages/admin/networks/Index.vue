<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type EmployeeOption, type NetworkRow, type NetworkTypeOption } from '@/types';
import { Head } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { ref } from 'vue';
import NetworkFormDialog from './components/NetworkFormDialog.vue';
import NetworkTable from './components/NetworkTable.vue';

defineProps<{
    networks: NetworkRow[];
    employees: EmployeeOption[];
    networkTypes: NetworkTypeOption[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Office Wi-Fi', href: route('admin.networks.index') }];

const open = ref(false);
const editing = ref<NetworkRow | null>(null);

const openForm = (network: NetworkRow | null) => {
    editing.value = network;
    open.value = true;
};
</script>

<template>
    <Head title="Office Wi-Fi" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <PageHeader
                title="Wi-Fi Networks"
                description="Check-in works on Primary Office, 2nd Office, and Backup Wi-Fi. Home Wi-Fi rows are ignored by the laptop agent so check-in skips automatically at home."
            >
                <Button @click="openForm(null)"><Plus class="h-4 w-4" /> Add Wi-Fi</Button>
            </PageHeader>

            <NetworkTable :networks="networks" @edit="openForm" />
        </div>

        <NetworkFormDialog v-model:open="open" :network="editing" :employees="employees" :network-types="networkTypes" />
    </AppLayout>
</template>
