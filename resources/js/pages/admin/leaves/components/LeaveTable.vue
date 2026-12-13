<script setup lang="ts">
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataTable from '@/components/DataTable.vue';
import { Button } from '@/components/ui/button';
import { type LeaveRow } from '@/types';
import { router } from '@inertiajs/vue3';
import { Pencil, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{ leaves: LeaveRow[] }>();

const emit = defineEmits<{ edit: [leave: LeaveRow] }>();

const columns = [{ label: 'Employee' }, { label: 'From' }, { label: 'To' }, { label: 'Days' }, { label: 'Note' }, { label: 'Actions', srOnly: true }];

const pending = ref<LeaveRow | null>(null);

const destroy = () => {
    if (pending.value) router.delete(route('admin.leaves.destroy', pending.value.id), { preserveScroll: true });
    pending.value = null;
};
</script>

<template>
    <DataTable :columns="columns" :empty="leaves.length === 0">
        <tr v-for="leave in leaves" :key="leave.id" class="border-t">
            <td class="px-4 py-3 font-medium">{{ leave.employee }}{{ leave.employee_code ? ` (${leave.employee_code})` : '' }}</td>
            <td class="px-4 py-3">{{ leave.from }}</td>
            <td class="px-4 py-3">{{ leave.to }}</td>
            <td class="px-4 py-3">{{ leave.days }}</td>
            <td class="px-4 py-3 text-muted-foreground">{{ leave.note ?? '-' }}</td>
            <td class="px-4 py-3">
                <div class="flex justify-end gap-1">
                    <Button variant="ghost" size="icon" :aria-label="`Edit leave of ${leave.employee}`" @click="emit('edit', leave)">
                        <Pencil class="h-4 w-4" />
                    </Button>
                    <Button variant="ghost" size="icon" :aria-label="`Remove leave of ${leave.employee}`" @click="pending = leave">
                        <Trash2 class="h-4 w-4 text-red-600" />
                    </Button>
                </div>
            </td>
        </tr>
        <template #empty>No leave added yet.</template>
    </DataTable>

    <ConfirmDialog
        :open="!!pending"
        :title="`Remove leave of ${pending?.employee ?? ''}?`"
        description="The employee can check in on these days again. This cannot be undone."
        confirm-text="Remove"
        @close="pending = null"
        @confirm="destroy"
    />
</template>
