<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Link } from '@inertiajs/vue3';
import { Check, Copy, Wifi } from 'lucide-vue-next';

defineProps<{
    enrollTtlMinutes: number;
    sampleEnrollCommand: string;
    copiedKey: string | null;
    copyCommand: (key: string, text: string) => Promise<void> | void;
}>();

const adminDiscoveryCommands = [
    {
        id: 'netsh',
        title: 'Find office Wi-Fi SSID & BSSID',
        description: 'Run on a laptop connected to the office router. Add each router / band (2.4 GHz & 5 GHz).',
        command: 'netsh wlan show interfaces',
    },
    {
        id: 'public-ip',
        title: 'Find office public IP',
        description: 'Paste this into Office Wi-Fi when public-IP checking is enabled.',
        command: 'Invoke-RestMethod https://api.ipify.org',
    },
];
</script>

<template>
    <div class="grid gap-4 md:grid-cols-2">
        <Card>
            <CardHeader>
                <div class="flex items-center gap-3">
                    <span
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-semibold text-primary-foreground"
                    >
                        1
                    </span>
                    <div>
                        <CardTitle class="flex items-center gap-1.5 text-base">
                            Add Office Wi-Fi Networks
                            <Wifi class="h-4 w-4 text-primary" />
                        </CardTitle>
                        <CardDescription>Required once per office router / band</CardDescription>
                    </div>
                </div>
            </CardHeader>
            <CardContent class="space-y-3 text-sm text-muted-foreground">
                <p>
                    Run the commands below on a laptop connected to the Wi-Fi, then choose the type (<strong class="text-foreground"
                        >Primary Office</strong
                    >, <strong class="text-foreground">2nd Office</strong>, <strong class="text-foreground">Backup Wi-Fi</strong>, or
                    <strong class="text-foreground">Home Wi-Fi</strong> assigned to an employee).
                </p>
                <div v-for="cmd in adminDiscoveryCommands" :key="cmd.id" class="space-y-1.5 rounded-lg border bg-muted/40 p-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-foreground">{{ cmd.title }}</span>
                        <Button size="sm" variant="ghost" class="h-7 px-2 text-xs" @click="copyCommand(cmd.id, cmd.command)">
                            <Check v-if="copiedKey === cmd.id" class="h-3 w-3 text-green-600" />
                            <Copy v-else class="h-3 w-3" />
                            {{ copiedKey === cmd.id ? 'Copied' : 'Copy' }}
                        </Button>
                    </div>
                    <code class="block break-all font-mono text-xs text-foreground">{{ cmd.command }}</code>
                    <p class="text-xs">{{ cmd.description }}</p>
                </div>
                <Link :href="route('admin.networks.index')" class="inline-block">
                    <Button size="sm" variant="outline">Open Office Wi-Fi</Button>
                </Link>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <div class="flex items-center gap-3">
                    <span
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-semibold text-primary-foreground"
                    >
                        2
                    </span>
                    <div>
                        <CardTitle class="text-base">Add the Employee</CardTitle>
                        <CardDescription>Create login credentials</CardDescription>
                    </div>
                </div>
            </CardHeader>
            <CardContent class="space-y-3 text-sm text-muted-foreground">
                <p>Only admins can add employees (there is no public sign-up).</p>
                <ol class="list-decimal space-y-1 pl-5">
                    <li>Go to <strong class="text-foreground">Admin → Employees → Add employee</strong>.</li>
                    <li>Enter name, email, optional employee code, and password.</li>
                    <li>Share the login details with the employee so they can check their attendance and view this Setup Docs page.</li>
                </ol>
                <Link :href="route('admin.employees.index')" class="inline-block">
                    <Button size="sm" variant="outline">Open Employees</Button>
                </Link>
            </CardContent>
        </Card>

        <Card class="md:col-span-2">
            <CardHeader>
                <div class="flex items-center gap-3">
                    <span
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-semibold text-primary-foreground"
                    >
                        3
                    </span>
                    <div>
                        <CardTitle class="text-base">Register Laptop &amp; Generate One-Line Install Command</CardTitle>
                        <CardDescription>Single-use link valid for {{ enrollTtlMinutes }} minutes</CardDescription>
                    </div>
                </div>
            </CardHeader>
            <CardContent class="space-y-3 text-sm text-muted-foreground">
                <ol class="list-decimal space-y-1.5 pl-5">
                    <li>
                        Open <strong class="text-foreground">Admin → Devices → Register device</strong>, pick the employee, and enter a laptop name
                        (e.g. <span class="italic">Dell Latitude 5420</span>).
                    </li>
                    <li>
                        Click the <strong class="text-foreground">Install command</strong> (<code class="font-mono text-xs">&gt;_</code>) icon on that
                        laptop's row.
                    </li>
                    <li>Click <strong class="text-foreground">Copy</strong> and send the one-line command to the employee:</li>
                </ol>
                <div class="flex flex-col gap-2 rounded-xl border bg-muted/60 p-3 sm:flex-row sm:items-center sm:justify-between">
                    <code class="break-all font-mono text-xs sm:text-sm">{{ sampleEnrollCommand }}</code>
                    <Button size="sm" variant="secondary" class="shrink-0" @click="copyCommand('admin-sample', sampleEnrollCommand)">
                        <Check v-if="copiedKey === 'admin-sample'" class="h-3.5 w-3.5 text-green-600" />
                        <Copy v-else class="h-3.5 w-3.5" />
                        {{ copiedKey === 'admin-sample' ? 'Copied' : 'Copy example' }}
                    </Button>
                </div>
                <p class="text-xs">
                    When the employee runs it, the server automatically rotates the device token, marks the code consumed, and installs the scheduled
                    task. If a laptop is lost or replaced, click <strong class="text-foreground">Disable</strong> or generate a new
                    <strong class="text-foreground">Install command</strong>.
                </p>
                <div class="flex flex-wrap gap-2 pt-1">
                    <Link :href="route('admin.devices.index')">
                        <Button size="sm">Open Devices</Button>
                    </Link>
                    <Link :href="route('admin.logs.index')">
                        <Button size="sm" variant="outline">Check-in Logs</Button>
                    </Link>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
