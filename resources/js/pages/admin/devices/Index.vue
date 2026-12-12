<script setup lang="ts">
import CopyButton from '@/components/CopyButton.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type DeviceRow, type EmployeeOption, type SharedData } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import DeviceTable from './components/DeviceTable.vue';
import RegisterDeviceDialog from './components/RegisterDeviceDialog.vue';

defineProps<{
    devices: DeviceRow[];
    employees: EmployeeOption[];
    enrollTtlMinutes: number;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Devices', href: route('admin.devices.index') }];
const page = usePage<SharedData>();

const addOpen = ref(false);

// The one-line install command is shown once, after registering a device or asking for a new one.
const installCommand = ref<string | null>(null);
watch(
    () => page.props.flash?.installCommand,
    (value) => {
        if (value) installCommand.value = value;
    },
    { immediate: true },
);
</script>

<template>
    <Head title="Devices" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <PageHeader title="Devices" description="Laptops that are allowed to check in. Use the install command to set up each one.">
                <Button :disabled="employees.length === 0" @click="addOpen = true"><Plus class="h-4 w-4" /> Register device</Button>
            </PageHeader>

            <DeviceTable :devices="devices" />
        </div>

        <RegisterDeviceDialog v-model:open="addOpen" :employees="employees" />

        <!-- One-line install command, shown once -->
        <Dialog :open="!!installCommand" @update:open="(open: boolean) => !open && (installCommand = null)">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Install command</DialogTitle>
                    <DialogDescription>
                        Runs on the employee's laptop in Windows PowerShell. Expires in {{ enrollTtlMinutes }} minutes, works once.
                    </DialogDescription>
                </DialogHeader>
                <code class="block break-all rounded-md border bg-muted px-3 py-2 font-mono text-sm">{{ installCommand }}</code>
                <DialogFooter>
                    <CopyButton :value="installCommand" />
                    <Button @click="installCommand = null">Done</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
