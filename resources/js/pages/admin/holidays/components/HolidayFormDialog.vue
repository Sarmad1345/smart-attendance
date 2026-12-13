<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type HolidayRow } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

const open = defineModel<boolean>('open', { required: true });

// The holiday being edited; null means a new one.
const props = defineProps<{ holiday: HolidayRow | null }>();

const form = useForm({ date: '', name: '' });

watch(open, (isOpen) => {
    if (!isOpen) return;
    form.clearErrors();
    form.date = props.holiday?.day ?? '';
    form.name = props.holiday?.name ?? '';
});

const save = () => {
    const options = { preserveScroll: true, onSuccess: () => (open.value = false) };
    if (props.holiday) form.put(route('admin.holidays.update', props.holiday.id), options);
    else form.post(route('admin.holidays.store'), options);
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent>
            <form class="space-y-4" @submit.prevent="save">
                <DialogHeader>
                    <DialogTitle>{{ holiday ? 'Edit holiday' : 'Add holiday' }}</DialogTitle>
                    <DialogDescription>Nobody can check in on this day. It is not counted as absent.</DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="h_date">Date</Label>
                    <Input id="h_date" v-model="form.date" type="date" required />
                    <InputError :message="form.errors.date" />
                </div>

                <div class="grid gap-2">
                    <Label for="h_name">Name</Label>
                    <Input id="h_name" v-model="form.name" placeholder="Eid ul Fitr" required />
                    <InputError :message="form.errors.name" />
                </div>

                <DialogFooter>
                    <Button type="button" variant="secondary" @click="open = false">Cancel</Button>
                    <Button type="submit" :disabled="form.processing">Save</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
