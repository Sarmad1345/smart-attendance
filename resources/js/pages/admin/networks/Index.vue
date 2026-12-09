<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type EmployeeOption } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { ref, watch } from 'vue';

type NetworkTypeValue = 'office' | 'office_secondary' | 'backup' | 'home';

interface Network {
    id: number;
    name: string;
    type: NetworkTypeValue;
    type_label: string;
    user_id: number | null;
    employee: string | null;
    employee_code: string | null;
    ssid: string;
    bssid: string | null;
    public_ip: string | null;
    is_active: boolean;
}

interface NetworkTypeOption {
    value: NetworkTypeValue;
    label: string;
}

defineProps<{
    networks: Network[];
    employees: EmployeeOption[];
    networkTypes: NetworkTypeOption[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Office Wi-Fi', href: route('admin.networks.index') }];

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

const open = ref(false);
const editing = ref<Network | null>(null);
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

const openCreate = () => {
    editing.value = null;
    form.reset();
    form.clearErrors();
    open.value = true;
};

const openEdit = (network: Network) => {
    editing.value = network;
    form.clearErrors();
    form.name = network.name;
    form.type = network.type;
    form.user_id = network.user_id;
    form.ssid = network.ssid;
    form.bssid = network.bssid ?? '';
    form.public_ip = network.public_ip ?? '';
    form.is_active = network.is_active;
    open.value = true;
};

const submit = () => {
    const options = { preserveScroll: true, onSuccess: () => (open.value = false) };
    if (editing.value) {
        form.put(route('admin.networks.update', editing.value.id), options);
    } else {
        form.post(route('admin.networks.store'), options);
    }
};

const destroy = (network: Network) => {
    const msg =
        network.type === 'home'
            ? `Remove ${network.name}? Laptops will no longer treat this Wi-Fi as a registered Home network.`
            : `Remove ${network.name}? Laptops on this Wi-Fi will no longer be able to check in.`;
    if (confirm(msg)) {
        router.delete(route('admin.networks.destroy', network.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Office Wi-Fi" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold">Wi-Fi Networks</h1>
                    <p class="text-sm text-muted-foreground">
                        Check-in works on Primary Office, 2nd Office, and Backup Wi-Fi. Home Wi-Fi rows are ignored by the laptop agent so check-in
                        skips automatically at home.
                    </p>
                </div>
                <Button @click="openCreate"><Plus class="h-4 w-4" /> Add Wi-Fi</Button>
            </div>

            <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3 font-medium">Name</th>
                            <th class="px-4 py-3 font-medium">Type</th>
                            <th class="px-4 py-3 font-medium">Applies to</th>
                            <th class="px-4 py-3 font-medium">SSID</th>
                            <th class="px-4 py-3 font-medium">BSSID</th>
                            <th class="px-4 py-3 font-medium">Public IP</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="network in networks" :key="network.id" class="border-t">
                            <td class="px-4 py-3 font-medium">{{ network.name }}</td>
                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="typeBadgeClass(network.type)"
                                >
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
                                    <Button variant="ghost" size="icon" :aria-label="`Edit ${network.name}`" @click="openEdit(network)">
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="icon" :aria-label="`Remove ${network.name}`" @click="destroy(network)">
                                        <Trash2 class="h-4 w-4 text-red-600" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="networks.length === 0">
                            <td colspan="8" class="px-4 py-10 text-center text-muted-foreground">No Wi-Fi networks added yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Dialog v-model:open="open">
            <DialogContent>
                <form class="space-y-4" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>{{ editing ? 'Edit Wi-Fi' : 'Add Wi-Fi' }}</DialogTitle>
                        <DialogDescription>
                            On a laptop connected to this Wi-Fi, run <code class="font-mono">netsh wlan show interfaces</code> to see the SSID and
                            BSSID.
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
                        <Input
                            id="name"
                            v-model="form.name"
                            :placeholder="form.type === 'home' ? 'Ali Home Wi-Fi 5G' : 'Office - 2nd floor'"
                            required
                        />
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
    </AppLayout>
</template>
