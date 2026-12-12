<script setup lang="ts">
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataTable from '@/components/DataTable.vue';
import { Button } from '@/components/ui/button';
import { type HolidayRow } from '@/types';
import { router } from '@inertiajs/vue3';
import { Pencil, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{ holidays: HolidayRow[] }>();

const emit = defineEmits<{ edit: [holiday: HolidayRow] }>();

const columns = [{ label: 'Date' }, { label: 'Holiday' }, { label: 'Actions', srOnly: true }];

const pending = ref<HolidayRow | null>(null);

const destroy = () => {
    if (pending.value) router.delete(route('admin.holidays.destroy', pending.value.id), { preserveScroll: true });
    pending.value = null;
};
</script>

<template>
    <DataTable :columns="columns" :empty="holidays.length === 0">
        <tr v-for="holiday in holidays" :key="holiday.id" class="border-t">
            <td class="px-4 py-3">{{ holiday.date }}</td>
            <td class="px-4 py-3 font-medium">{{ holiday.name }}</td>
            <td class="px-4 py-3">
                <div class="flex justify-end gap-1">
                    <Button variant="ghost" size="icon" :aria-label="`Edit ${holiday.name}`" @click="emit('edit', holiday)">
                        <Pencil class="h-4 w-4" />
                    </Button>
                    <Button variant="ghost" size="icon" :aria-label="`Remove ${holiday.name}`" @click="pending = holiday">
                        <Trash2 class="h-4 w-4 text-red-600" />
                    </Button>
                </div>
            </td>
        </tr>
        <template #empty>No holidays added yet.</template>
    </DataTable>

    <ConfirmDialog
        :open="!!pending"
        :title="`Remove ${pending?.name ?? ''}?`"
        description="Check-in will work again on this day. This cannot be undone."
        confirm-text="Remove"
        @close="pending = null"
        @confirm="destroy"
    />
</template>
