<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type EmployeeOption, type NetworkRow, type NetworkTypeOption, type NetworkTypeValue } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

const open = defineModel<boolean>('open', { required: true });

// The network being edited; null means a new one.
const props = defineProps<{
    network: NetworkRow | null;
    employees: EmployeeOption[];
    networkTypes: NetworkTypeOption[];
}>();

const form = useForm<{
    name: string;
    type: NetworkTypeValue;
    user_id: number | null;
    ssid: string;
    bssid: string;
    public_ip: string;
    is_active: boolean;
}>({
    name: '',
    type: 'office',
    user_id: null,
    ssid: '',
    bssid: '',
    public_ip: '',
    is_active: true,
});

watch(
    () => form.type,
    (type) => {
        if (type === 'home') {
            form.public_ip = '';
        } else {
            form.user_id = null;
        }
    },
);

watch(open, (isOpen) => {
    if (!isOpen) return;
    form.clearErrors();
    const network = props.network;
    if (!network) {
        form.reset();
        return;
    }
    form.name = network.name;
    form.type = network.type;
    form.user_id = network.user_id;
    form.ssid = network.ssid;
    form.bssid = network.bssid ?? '';
    form.public_ip = network.public_ip ?? '';
    form.is_active = network.is_active;
});

const submit = () => {
    const options = { preserveScroll: true, onSuccess: () => (open.value = false) };
    if (props.network) {
        form.put(route('admin.networks.update', props.network.id), options);
    } else {
        form.post(route('admin.networks.store'), options);
    }
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent>
            <form class="space-y-4" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{ network ? 'Edit Wi-Fi' : 'Add Wi-Fi' }}</DialogTitle>
                    <DialogDescription>
                        On a laptop connected to this Wi-Fi, run <code class="font-mono">netsh wlan show interfaces</code> to see the SSID and BSSID.
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="type">Network type</Label>
                    <NativeSelect id="type" v-model="form.type" required>
                        <option v-for="option in networkTypes" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </NativeSelect>
                    <InputError :message="form.errors.type" />
                </div>

                <div v-if="form.type === 'home'" class="grid gap-2">
                    <Label for="user_id">Employee</Label>
                    <NativeSelect id="user_id" v-model="form.user_id">
                        <option :value="null">All employees (global ignore)</option>
                        <option v-for="e in employees" :key="e.id" :value="e.id">
                            {{ e.name }}{{ e.employee_code ? ` (${e.employee_code})` : '' }}
                        </option>
                    </NativeSelect>
                    <p class="text-xs text-muted-foreground">
                        You can add multiple Home Wi-Fi rows for the same employee (e.g. home router, 5G band, hotspot). Attendance is skipped on
                        these networks.
                    </p>
                    <InputError :message="form.errors.user_id" />
                </div>

                <div class="grid gap-2">
                    <Label for="name">Name</Label>
                    <Input id="name" v-model="form.name" :placeholder="form.type === 'home' ? 'Ali Home Wi-Fi 5G' : 'Office - 2nd floor'" required />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="ssid">SSID (Wi-Fi name)</Label>
                    <Input id="ssid" v-model="form.ssid" required />
                    <InputError :message="form.errors.ssid" />
                </div>

                <div class="grid gap-2">
                    <Label for="bssid">BSSID (router MAC)</Label>
                    <Input id="bssid" v-model="form.bssid" placeholder="a4:00:e2:27:23:04" class="font-mono" required />
                    <InputError :message="form.errors.bssid" />
                </div>

                <div v-if="form.type !== 'home'" class="grid gap-2">
                    <Label for="public_ip">Public IP <span class="text-muted-foreground">(optional)</span></Label>
                    <Input id="public_ip" v-model="form.public_ip" placeholder="151.123.149.22" class="font-mono" />
                    <InputError :message="form.errors.public_ip" />
                </div>

                <Label for="is_active" class="flex items-center gap-2">
                    <Checkbox id="is_active" v-model:checked="form.is_active" />
                    Active
                </Label>

                <DialogFooter>
                    <Button type="button" variant="secondary" @click="open = false">Cancel</Button>
                    <Button type="submit" :disabled="form.processing">Save</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
