<script setup lang="ts">
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataTable from '@/components/DataTable.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { type NetworkRow, type NetworkTypeValue } from '@/types';
import { router } from '@inertiajs/vue3';
import { Pencil, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

defineProps<{ networks: NetworkRow[] }>();

const emit = defineEmits<{ edit: [network: NetworkRow] }>();

const columns = [
    { label: 'Name' },
    { label: 'Type' },
    { label: 'Applies to' },
    { label: 'SSID' },
    { label: 'BSSID' },
    { label: 'Public IP' },
    { label: 'Status' },
    { label: 'Actions', srOnly: true },
];

const typeBadgeClass = (type: NetworkTypeValue) => {
    switch (type) {
        case 'office':
            return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300';
        case 'office_secondary':
            return 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300';
        case 'backup':
            return 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300';
        case 'home':
            return 'bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-200';
    }
};

const pending = ref<NetworkRow | null>(null);

const consequence = computed(() =>
    pending.value?.type === 'home'
        ? 'Laptops will no longer treat this Wi-Fi as a registered Home network.'
        : 'Laptops on this Wi-Fi will no longer be able to check in.',
);

const destroy = () => {
    if (pending.value) router.delete(route('admin.networks.destroy', pending.value.id), { preserveScroll: true });
    pending.value = null;
};
</script>

<template>
    <DataTable :columns="columns" :empty="networks.length === 0">
        <tr v-for="network in networks" :key="network.id" class="border-t">
            <td class="px-4 py-3 font-medium">{{ network.name }}</td>
            <td class="px-4 py-3">
                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium" :class="typeBadgeClass(network.type)">
                    {{ network.type_label }}
                </span>
            </td>
            <td class="px-4 py-3 text-muted-foreground">
                <template v-if="network.type === 'home'">
                    <span v-if="network.employee" class="text-foreground">
                        {{ network.employee }}{{ network.employee_code ? ` (${network.employee_code})` : '' }}
                    </span>
                    <span v-else>All employees</span>
                </template>
                <span v-else>All office staff</span>
            </td>
            <td class="px-4 py-3">{{ network.ssid }}</td>
            <td class="px-4 py-3 font-mono text-xs">{{ network.bssid ?? '-' }}</td>
            <td class="px-4 py-3 font-mono text-xs">{{ network.public_ip ?? '-' }}</td>
            <td class="px-4 py-3"><StatusBadge :ok="network.is_active" ok-text="Active" bad-text="Disabled" /></td>
            <td class="px-4 py-3">
                <div class="flex justify-end gap-1">
                    <Button variant="ghost" size="icon" :aria-label="`Edit ${network.name}`" @click="emit('edit', network)">
                        <Pencil class="h-4 w-4" />
                    </Button>
                    <Button variant="ghost" size="icon" :aria-label="`Remove ${network.name}`" @click="pending = network">
                        <Trash2 class="h-4 w-4 text-red-600" />
                    </Button>
                </div>
            </td>
        </tr>
        <template #empty>No Wi-Fi networks added yet.</template>
    </DataTable>

    <ConfirmDialog
        :open="!!pending"
        :title="`Remove ${pending?.name ?? ''}?`"
        :description="`${consequence} This cannot be undone.`"
        confirm-text="Remove"
        @close="pending = null"
        @confirm="destroy"
    />
</template>
