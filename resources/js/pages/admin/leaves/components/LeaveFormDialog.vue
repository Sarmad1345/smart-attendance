<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type EmployeeOption, type LeaveRow } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

const open = defineModel<boolean>('open', { required: true });

// The leave being edited; null means a new one.
const props = defineProps<{ leave: LeaveRow | null; employees: EmployeeOption[]; defaultUserId?: number | null }>();

const form = useForm({ user_id: null as number | null, start_date: '', end_date: '', note: '' });

watch(open, (isOpen) => {
    if (!isOpen) return;
    const leave = props.leave;
    const today = new Date().toLocaleDateString('en-CA');
    form.clearErrors();
    form.user_id = leave?.user_id ?? props.defaultUserId ?? null;
    form.start_date = leave?.start_date ?? today;
    form.end_date = leave?.end_date ?? today;
    form.note = leave?.note ?? '';
});

const save = () => {
    const options = { preserveScroll: true, onSuccess: () => (open.value = false) };
    if (props.leave) form.put(route('admin.leaves.update', props.leave.id), options);
    else form.post(route('admin.leaves.store'), options);
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent>
            <form class="space-y-4" @submit.prevent="save">
                <DialogHeader>
                    <DialogTitle>{{ leave ? 'Edit leave' : 'Add leave' }}</DialogTitle>
                    <DialogDescription>The employee cannot check in on these days and is not counted absent.</DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="l_user">Employee</Label>
                    <NativeSelect id="l_user" v-model="form.user_id" required>
                        <option :value="null" disabled>Select employee</option>
                        <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.name }}</option>
                    </NativeSelect>
                    <InputError :message="form.errors.user_id" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="grid gap-2">
                        <Label for="l_start">From</Label>
                        <Input id="l_start" v-model="form.start_date" type="date" required />
                        <InputError :message="form.errors.start_date" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="l_end">To</Label>
                        <Input id="l_end" v-model="form.end_date" type="date" required />
                        <InputError :message="form.errors.end_date" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="l_note">Note <span class="text-muted-foreground">(optional)</span></Label>
                    <Input id="l_note" v-model="form.note" placeholder="Sick leave" />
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
