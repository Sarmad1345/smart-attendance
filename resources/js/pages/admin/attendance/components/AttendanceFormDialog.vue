<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import TimeSelect from '@/components/TimeSelect.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type AttendanceRow, type EmployeeOption } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

const open = defineModel<boolean>('open', { required: true });

// The row being edited; null means a new manual entry for defaultUserId.
const props = defineProps<{
    record: AttendanceRow | null;
    employees: EmployeeOption[];
    defaultUserId: number | null;
}>();

const form = useForm({ user_id: null as number | null, date: '', check_in: '', check_out: '', note: '' });

watch(open, (isOpen) => {
    if (!isOpen) return;
    const row = props.record;
    form.clearErrors();
    form.user_id = row ? null : props.defaultUserId;
    form.date = row?.day ?? new Date().toLocaleDateString('en-CA');
    form.check_in = row?.check_in_value ?? '';
    form.check_out = row?.check_out_value ?? '';
    form.note = row?.note ?? '';
});

const save = () => {
    const options = { preserveScroll: true, onSuccess: () => (open.value = false) };
    if (props.record) form.put(route('admin.attendance.update', props.record.id), options);
    else form.post(route('admin.attendance.store'), options);
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent>
            <form class="space-y-4" @submit.prevent="save">
                <DialogHeader>
                    <DialogTitle>{{ record ? 'Edit attendance' : 'Add attendance' }}</DialogTitle>
                    <DialogDescription>
                        {{ record ? `${record.employee} · ${record.date}` : 'For when the automatic check-in did not work.' }}
                    </DialogDescription>
                </DialogHeader>

                <template v-if="!record">
                    <div class="grid gap-2">
                        <Label for="a_user">Employee</Label>
                        <NativeSelect id="a_user" v-model="form.user_id" required>
                            <option :value="null" disabled>Select employee</option>
                            <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.name }}</option>
                        </NativeSelect>
                        <InputError :message="form.errors.user_id" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="a_date">Date</Label>
                        <Input id="a_date" v-model="form.date" type="date" required />
                        <InputError :message="form.errors.date" />
                    </div>
                </template>

                <div class="grid grid-cols-2 gap-4">
                    <div class="grid gap-2">
                        <Label for="a_in">Check-in</Label>
                        <TimeSelect id="a_in" v-model="form.check_in" empty-label="Select time" required />
                        <InputError :message="form.errors.check_in" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="a_out">Check-out</Label>
                        <TimeSelect id="a_out" v-model="form.check_out" empty-label="Not recorded" />
                        <InputError :message="form.errors.check_out" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="a_note">Reason <span class="text-muted-foreground">(optional)</span></Label>
                    <Input id="a_note" v-model="form.note" placeholder="Office Wi-Fi was down" />
                    <InputError :message="form.errors.note" />
                </div>

                <DialogFooter>
                    <Button type="button" variant="secondary" @click="open = false">Cancel</Button>
                    <Button type="submit" :disabled="form.processing">Save</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
