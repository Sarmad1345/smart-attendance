<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type EmployeeOption, type SharedData } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Copy, KeyRound, Plus, Power, Terminal, Trash2 } from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface DeviceRow {
    id: number;
    name: string;
    is_active: boolean;
    employee: string;
    employee_code: string | null;
    last_seen: string | null;
}

defineProps<{
    devices: DeviceRow[];
    employees: EmployeeOption[];
    enrollTtlMinutes: number;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Devices', href: route('admin.devices.index') }];
const page = usePage<SharedData>();

// Add device
const addOpen = ref(false);
const form = useForm<{ user_id: number | null; name: string }>({ user_id: null, name: '' });
const submit = () =>
    form.post(route('admin.devices.store'), {
        preserveScroll: true,
        onSuccess: () => {
            addOpen.value = false;
            form.reset();
        },
    });

// One-time flash dialogs (device token & install command)
const token = ref<string | null>(null);
const tokenCopied = ref(false);
const installCommand = ref<string | null>(null);
const commandCopied = ref(false);

const bindFlashOnce = (getter: () => string | null | undefined, target: typeof token, copiedFlag: typeof tokenCopied) => {
    watch(
        getter,
        (value) => {
            if (value) {
                target.value = value;
                copiedFlag.value = false;
            }
        },
        { immediate: true },
    );
};

bindFlashOnce(() => page.props.flash?.deviceToken, token, tokenCopied);
bindFlashOnce(() => page.props.flash?.installCommand, installCommand, commandCopied);

const copyValue = async (value: string | null, copiedFlag: typeof tokenCopied) => {
    if (!value) return;
    await navigator.clipboard.writeText(value);
    copiedFlag.value = true;
};

const generateInstallCommand = (device: DeviceRow) => router.post(route('admin.devices.enrollment', device.id), {}, { preserveScroll: true });

const toggle = (device: DeviceRow) =>
    router.patch(route('admin.devices.update', device.id), { is_active: !device.is_active }, { preserveScroll: true });

const regenerate = (device: DeviceRow) => {
    if (confirm(`Create a new token for ${device.name}? The current token on that laptop will stop working.`)) {
        router.post(route('admin.devices.regenerate-token', device.id), {}, { preserveScroll: true });
    }
};

const destroy = (device: DeviceRow) => {
    if (confirm(`Remove ${device.name} (${device.employee})? This laptop will no longer check in.`)) {
        router.delete(route('admin.devices.destroy', device.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Devices" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold">Devices</h1>
                    <p class="text-sm text-muted-foreground">Laptops that are allowed to check in. Each one has its own secret token.</p>
                </div>
                <Button :disabled="employees.length === 0" @click="addOpen = true"><Plus class="h-4 w-4" /> Register device</Button>
            </div>

            <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3 font-medium">Device</th>
                            <th class="px-4 py-3 font-medium">Employee</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 font-medium">Last check-in call</th>
                            <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="device in devices" :key="device.id" class="border-t">
                            <td class="px-4 py-3 font-medium">{{ device.name }}</td>
                            <td class="px-4 py-3">
                                {{ device.employee }}
                                <span v-if="device.employee_code" class="text-muted-foreground">({{ device.employee_code }})</span>
                            </td>
                            <td class="px-4 py-3"><StatusBadge :ok="device.is_active" ok-text="Active" bad-text="Disabled" /></td>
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
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        title="New token"
                                        :aria-label="`New token for ${device.name}`"
                                        @click="regenerate(device)"
                                    >
                                        <KeyRound class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="icon" title="Remove" :aria-label="`Remove ${device.name}`" @click="destroy(device)">
                                        <Trash2 class="h-4 w-4 text-red-600" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="devices.length === 0">
                            <td colspan="5" class="px-4 py-10 text-center text-muted-foreground">No devices registered yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Register device -->
        <Dialog v-model:open="addOpen">
            <DialogContent>
                <form class="space-y-6" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>Register device</DialogTitle>
                        <DialogDescription>A secret token is created for this laptop. You will see it once, right after saving.</DialogDescription>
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
                        <Button type="button" variant="secondary" @click="addOpen = false">Cancel</Button>
                        <Button type="submit" :disabled="form.processing">Register</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Token, shown once -->
        <Dialog :open="!!token" @update:open="(open: boolean) => !open && (token = null)">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Device token</DialogTitle>
                    <DialogDescription>
                        Copy this token now and put it in the check-in script on the laptop. It will not be shown again.
                    </DialogDescription>
                </DialogHeader>
                <code class="block break-all rounded-md border bg-muted px-3 py-2 font-mono text-sm">{{ token }}</code>
                <DialogFooter>
                    <Button variant="secondary" @click="copyValue(token, tokenCopied)"
                        ><Copy class="h-4 w-4" /> {{ tokenCopied ? 'Copied' : 'Copy' }}</Button
                    >
                    <Button @click="token = null">Done</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- One-line install command, shown once -->
        <Dialog :open="!!installCommand" @update:open="(open: boolean) => !open && (installCommand = null)">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Install command</DialogTitle>
                    <DialogDescription>
                        Runs on the employee's laptop in Windows PowerShell. Expires in {{ enrollTtlMinutes }} minutes, works once.
                    </DialogDescription>
                </DialogHeader>
                <code class="block break-all rounded-md border bg-muted px-3 py-2 font-mono text-sm">{{ installCommand }}</code>
                <DialogFooter>
                    <Button variant="secondary" @click="copyValue(installCommand, commandCopied)">
                        <Copy class="h-4 w-4" /> {{ commandCopied ? 'Copied' : 'Copy' }}
                    </Button>
                    <Button @click="installCommand = null">Done</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
