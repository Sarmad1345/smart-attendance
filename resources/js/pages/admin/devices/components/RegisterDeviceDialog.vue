<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type EmployeeOption } from '@/types';
import { useForm } from '@inertiajs/vue3';

const open = defineModel<boolean>('open', { required: true });

defineProps<{ employees: EmployeeOption[] }>();

const form = useForm<{ user_id: number | null; name: string }>({ user_id: null, name: '' });
const submit = () =>
    form.post(route('admin.devices.store'), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            form.reset();
        },
    });
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent>
            <form class="space-y-6" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>Register device</DialogTitle>
                    <DialogDescription>After saving you get a one-line install command to run on this laptop.</DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="user_id">Employee</Label>
                    <NativeSelect id="user_id" v-model="form.user_id" required>
                        <option :value="null" disabled>Select employee</option>
                        <option v-for="e in employees" :key="e.id" :value="e.id">
                            {{ e.name }}{{ e.employee_code ? ` (${e.employee_code})` : '' }}
                        </option>
                    </NativeSelect>
                    <InputError :message="form.errors.user_id" />
                </div>

                <div class="grid gap-2">
                    <Label for="device_name">Device name</Label>
                    <Input id="device_name" v-model="form.name" placeholder="Dell Latitude 5420" required />
                    <InputError :message="form.errors.name" />
                </div>

                <DialogFooter>
                    <Button type="button" variant="secondary" @click="open = false">Cancel</Button>
                    <Button type="submit" :disabled="form.processing">Register</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
