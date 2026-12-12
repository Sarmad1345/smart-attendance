<script setup lang="ts">
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataTable from '@/components/DataTable.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { type DeviceRow } from '@/types';
import { router } from '@inertiajs/vue3';
import { Power, Terminal, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{ devices: DeviceRow[] }>();

const columns = [
    { label: 'Device' },
    { label: 'Employee' },
    { label: 'Status' },
    { label: 'Last check-in call' },
    { label: 'Actions', srOnly: true },
];

const generateInstallCommand = (device: DeviceRow) => router.post(route('admin.devices.enrollment', device.id), {}, { preserveScroll: true });

const toggle = (device: DeviceRow) =>
    router.patch(route('admin.devices.update', device.id), { is_active: !device.is_active }, { preserveScroll: true });

const pending = ref<DeviceRow | null>(null);

const destroy = () => {
    if (pending.value) router.delete(route('admin.devices.destroy', pending.value.id), { preserveScroll: true });
    pending.value = null;
};
</script>

<template>
    <DataTable :columns="columns" :empty="devices.length === 0">
        <tr v-for="device in devices" :key="device.id" class="border-t">
            <td class="px-4 py-3 font-medium">{{ device.name }}</td>
            <td class="px-4 py-3">
                {{ device.employee }}
                <span v-if="device.employee_code" class="text-muted-foreground">({{ device.employee_code }})</span>
            </td>
            <td class="px-4 py-3">
                <StatusBadge :ok="device.is_active" ok-text="Active" bad-text="Disabled" />
                <p v-if="device.error" class="mt-1 max-w-xs text-xs text-red-600 dark:text-red-400">{{ device.error }} ({{ device.error_at }})</p>
            </td>
            <td class="px-4 py-3 text-muted-foreground">{{ device.last_seen ?? 'Never' }}</td>
            <td class="px-4 py-3">
                <div class="flex justify-end gap-1">
                    <Button
                        variant="ghost"
                        size="icon"
                        :title="device.is_active ? 'Disable' : 'Enable'"
                        :aria-label="device.is_active ? `Disable ${device.name}` : `Enable ${device.name}`"
                        @click="toggle(device)"
                    >
                        <Power class="h-4 w-4" />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        title="Install command"
                        :aria-label="`Install command for ${device.name}`"
                        @click="generateInstallCommand(device)"
                    >
                        <Terminal class="h-4 w-4" />
                    </Button>
                    <Button variant="ghost" size="icon" title="Remove" :aria-label="`Remove ${device.name}`" @click="pending = device">
                        <Trash2 class="h-4 w-4 text-red-600" />
                    </Button>
                </div>
            </td>
        </tr>
        <template #empty>No devices registered yet.</template>
    </DataTable>

    <ConfirmDialog
        :open="!!pending"
        :title="`Remove ${pending?.name ?? ''}?`"
        :description="`${pending?.employee ?? ''}'s laptop will no longer check in. This cannot be undone.`"
        confirm-text="Remove"
        @close="pending = null"
        @confirm="destroy"
    />
</template>
