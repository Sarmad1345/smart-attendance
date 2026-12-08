<script setup lang="ts">
import AdminContactCard from '@/components/AdminContactCard.vue';
import PublicNavbar from '@/components/PublicNavbar.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type AdminContact, type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { Activity, AlertCircle, BookOpen, Check, CheckCircle2, Clock, Copy, Laptop, LogIn, MapPin, ShieldCheck, Terminal } from 'lucide-vue-next';
import { computed, defineAsyncComponent, ref } from 'vue';

const AdminDocsSection = defineAsyncComponent(() => import('@/components/AdminDocsSection.vue'));

interface DeviceItem {
    id: number;
    name: string;
    is_active: boolean;
    last_seen: string | null;
}

const props = defineProps<{
    appUrl: string;
    officeHours: string;
    graceMinutes: number;
    enrollTtlMinutes: number;
    isAuthenticated: boolean;
    isAdmin: boolean;
    devices: DeviceItem[];
    adminContact: AdminContact;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Setup Docs', href: route('docs') }];
const activeTab = ref<'employee' | 'admin'>(props.isAdmin ? 'admin' : 'employee');

const copiedKey = ref<string | null>(null);
const copyCommand = async (key: string, text: string) => {
    await navigator.clipboard.writeText(text);
    copiedKey.value = key;
    setTimeout(() => {
        if (copiedKey.value === key) copiedKey.value = null;
    }, 2000);
};

// Interactive public command preview & connection check
const testCode = ref('YOUR_CODE');
const effectiveBaseUrl = computed(() => {
    if (typeof window !== 'undefined' && window.location?.origin) {
        return window.location.origin;
    }
    return props.appUrl;
});
const sampleEnrollCommand = computed(() => {
    const cleanCode = testCode.value.trim() || 'YOUR_CODE';
    return `irm ${effectiveBaseUrl.value}/enroll/${cleanCode} | iex`;
});

const pingState = ref<'idle' | 'testing' | 'ok' | 'error'>('idle');
const pingMessage = ref('');
const testServerConnection = async () => {
    pingState.value = 'testing';
    pingMessage.value = '';
    const started = performance.now();
    try {
        const res = await fetch('/up', { cache: 'no-store' });
        const elapsed = Math.round(performance.now() - started);
        if (res.ok) {
            pingState.value = 'ok';
            pingMessage.value = `Server reachable (HTTP ${res.status} · ${elapsed} ms)`;
        } else {
            pingState.value = 'error';
            pingMessage.value = `Server responded with HTTP ${res.status}.`;
        }
    } catch {
        pingState.value = 'error';
        pingMessage.value = 'Could not reach server. Check your internet or office Wi-Fi connection.';
    }
};

const locationState = ref<'idle' | 'checking' | 'ok' | 'denied' | 'prompt'>('idle');
const locationMessage = ref('');
const checkLocationPermission = async () => {
    locationState.value = 'checking';
    locationMessage.value = '';

    if (typeof navigator === 'undefined' || !navigator.geolocation) {
        locationState.value = 'denied';
        locationMessage.value = 'Browser geolocation is not supported here. Make sure Windows Location is turned ON in Settings.';
        return;
    }

    try {
        if (navigator.permissions?.query) {
            const status = await navigator.permissions.query({ name: 'geolocation' });
            if (status.state === 'granted') {
                locationState.value = 'ok';
                locationMessage.value =
                    'Browser location permission is already ON. Also ensure Windows Settings → Privacy & security → Location → "Let desktop apps access your location" is ON.';
                return;
            }
        }
    } catch {
        // Fall through to direct getCurrentPosition prompt.
    }

    navigator.geolocation.getCurrentPosition(
        () => {
            locationState.value = 'ok';
            locationMessage.value =
                'Location permission is ON! Also confirm Windows "Let desktop apps access your location" is enabled for the background agent.';
        },
        (err) => {
            locationState.value = 'denied';
            if (err.code === err.PERMISSION_DENIED) {
                locationMessage.value =
                    'Location permission is blocked or turned off. Allow location in your browser/Windows Settings so the laptop agent can read your office Wi-Fi SSID & BSSID.';
            } else {
                locationMessage.value =
                    'Location check could not complete. Verify Windows Location Services is turned ON in Settings → Privacy & security → Location.';
            }
        },
        { timeout: 8000 },
    );
};

const openWindowsLocationSettings = () => {
    window.location.href = 'ms-settings:privacy-location';
};

const utilityCommands = [
    {
        id: 'log',
        title: 'View recent check-in logs',
        description: 'Shows the last 20 lines saved by the background agent on your laptop.',
        command: 'Get-Content $env:LOCALAPPDATA\\SmartAttendance\\checkin.log -Tail 20',
    },
    {
        id: 'run-now',
        title: 'Run a check-in right now',
        description: 'Triggers the scheduled task immediately without waiting for Wi-Fi reconnect.',
        command: "Start-ScheduledTask -TaskName 'SmartAttendance Check-in'",
    },
    {
        id: 'task-status',
        title: 'Verify the scheduled task exists',
        description: 'Confirms SmartAttendance Check-in is registered in Windows Task Scheduler.',
        command: "Get-ScheduledTask -TaskName 'SmartAttendance Check-in'",
    },
    {
        id: 'uninstall',
        title: 'Uninstall the agent',
        description: 'Removes the scheduled task and deletes the local config folder.',
        command:
            'Unregister-ScheduledTask -TaskName \'SmartAttendance Check-in\' -Confirm:$false; Remove-Item "$env:LOCALAPPDATA\\SmartAttendance" -Recurse -Force',
    },
];

const troubleshootingItems = [
    {
        symptom: 'This install link is invalid or has expired',
        cause: `Each command works once and expires after ${props.enrollTtlMinutes} minutes.`,
        fix: 'Ask your admin to generate a fresh Install command from Admin → Devices.',
    },
    {
        symptom: 'Windows blocked Wi-Fi details',
        cause: 'Windows Location permission for desktop apps is turned off.',
        fix: 'Open Settings → Privacy & security → Location and enable "Let desktop apps access your location".',
    },
    {
        symptom: 'Not an office network (403)',
        cause: 'You are on home/mobile Wi-Fi, or this office router BSSID/IP is not added yet.',
        fix: 'Connect to the office Wi-Fi. If you are in the office, ask your admin to check Office Wi-Fi settings.',
    },
    {
        symptom: 'This device is disabled / Device token rejected',
        cause: 'Your device was disabled or a new token/install command was generated.',
        fix: 'Ask your admin to enable your device or send a new Install command.',
    },
];
</script>

<template>
    <Head title="Setup Docs" />

    <component :is="isAuthenticated ? AppLayout : 'div'" v-bind="isAuthenticated ? { breadcrumbs } : {}" class="min-h-screen bg-background">
        <!-- Public navbar when viewed without logging in -->
        <PublicNavbar v-if="!isAuthenticated" />

        <div class="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
            <!-- Hero Header -->
            <div
                class="rounded-2xl border border-sidebar-border/70 bg-gradient-to-br from-muted/60 via-background to-muted/30 p-6 dark:border-sidebar-border"
            >
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div class="space-y-2">
                        <div
                            class="inline-flex items-center gap-2 rounded-full border bg-background px-3 py-1 text-xs font-medium text-muted-foreground"
                        >
                            <BookOpen class="h-3.5 w-3.5 text-primary" />
                            Smart Attendance Setup Guide
                        </div>
                        <h1 class="text-2xl font-semibold tracking-tight">Automatic Laptop Check-In Guide</h1>
                        <p class="max-w-2xl text-sm text-muted-foreground">
                            Follow these steps once on your Windows laptop. After setup, your attendance marks automatically whenever you connect to
                            the office Wi-Fi.
                        </p>
                    </div>

                    <div v-if="isAdmin" class="inline-flex shrink-0 self-start rounded-lg border bg-muted p-1 sm:self-center">
                        <button
                            type="button"
                            class="rounded-md px-3 py-1.5 text-sm font-medium transition-colors"
                            :class="
                                activeTab === 'employee' ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="activeTab = 'employee'"
                        >
                            Employee Setup
                        </button>
                        <button
                            type="button"
                            class="rounded-md px-3 py-1.5 text-sm font-medium transition-colors"
                            :class="activeTab === 'admin' ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'"
                            @click="activeTab = 'admin'"
                        >
                            Admin Guide
                        </button>
                    </div>
                </div>

                <!-- Quick Summary Strip -->
                <div class="mt-5 grid gap-3 border-t pt-4 text-xs text-muted-foreground sm:grid-cols-3">
                    <div class="flex items-center gap-2">
                        <ShieldCheck class="h-4 w-4 shrink-0 text-primary" />
                        <span><strong class="text-foreground">Admin registers</strong> your account &amp; laptop</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <Terminal class="h-4 w-4 shrink-0 text-primary" />
                        <span><strong class="text-foreground">One PowerShell line</strong> installs everything</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <Clock class="h-4 w-4 shrink-0 text-primary" />
                        <span><strong class="text-foreground">Office hours:</strong> {{ officeHours }} ({{ graceMinutes }}m grace)</span>
                    </div>
                </div>
            </div>

            <!-- Contact Admin Banner (always visible for public & signed-in users) -->
            <AdminContactCard :contact="adminContact" />

            <!-- Quick Connection & Location Check -->
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <CardTitle class="flex items-center gap-2 text-base">
                                <Activity class="h-4 w-4 text-primary" />
                                Quick Connection &amp; Location Check
                            </CardTitle>
                            <CardDescription>Verify server connectivity and Location permission before running PowerShell.</CardDescription>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <Button size="sm" variant="outline" :disabled="pingState === 'testing'" @click="testServerConnection">
                                {{ pingState === 'testing' ? 'Testing...' : 'Test Server Connection' }}
                            </Button>
                            <Button size="sm" variant="outline" :disabled="locationState === 'checking'" @click="checkLocationPermission">
                                <MapPin class="h-3.5 w-3.5" />
                                {{ locationState === 'checking' ? 'Checking...' : 'Check Location Permission' }}
                            </Button>
                        </div>
                    </div>
                </CardHeader>
                <CardContent v-if="pingMessage || locationMessage" class="space-y-2.5 pt-0">
                    <div
                        v-if="pingMessage"
                        class="flex items-center gap-2 rounded-lg border px-3 py-2 text-xs font-medium"
                        :class="
                            pingState === 'ok'
                                ? 'border-green-200 bg-green-50 text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200'
                                : 'border-red-200 bg-red-50 text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200'
                        "
                    >
                        <CheckCircle2 v-if="pingState === 'ok'" class="h-4 w-4 shrink-0" />
                        <AlertCircle v-else class="h-4 w-4 shrink-0" />
                        <span>{{ pingMessage }}</span>
                    </div>

                    <div
                        v-if="locationMessage"
                        class="flex flex-col justify-between gap-2 rounded-lg border px-3 py-2 text-xs font-medium sm:flex-row sm:items-center"
                        :class="
                            locationState === 'ok'
                                ? 'border-green-200 bg-green-50 text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200'
                                : 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100'
                        "
                    >
                        <div class="flex items-start gap-2">
                            <CheckCircle2 v-if="locationState === 'ok'" class="mt-0.5 h-4 w-4 shrink-0" />
                            <AlertCircle v-else class="mt-0.5 h-4 w-4 shrink-0" />
                            <span>{{ locationMessage }}</span>
                        </div>
                        <Button
                            v-if="locationState !== 'ok'"
                            size="sm"
                            variant="secondary"
                            class="shrink-0 self-start sm:self-center"
                            @click="openWindowsLocationSettings"
                        >
                            Open Windows Location Settings
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <!-- EMPLOYEE SETUP TAB -->
            <template v-if="!isAdmin || activeTab === 'employee'">
                <!-- Your Registered Laptop Status -->
                <Card>
                    <CardHeader class="pb-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <CardTitle class="flex items-center gap-2 text-base">
                                    <Laptop class="h-4 w-4 text-primary" />
                                    Your Registered Laptops
                                </CardTitle>
                                <CardDescription>Your admin must register a laptop before your install command will work.</CardDescription>
                            </div>
                            <Link v-if="isAdmin" :href="route('admin.devices.index')">
                                <Button size="sm" variant="outline">Manage Devices</Button>
                            </Link>
                            <Link v-else-if="!isAuthenticated" :href="route('login')">
                                <Button size="sm" variant="outline">Log in to check your devices</Button>
                            </Link>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div
                            v-if="!isAuthenticated"
                            class="flex items-start gap-2.5 rounded-lg border border-dashed bg-muted/40 px-4 py-3 text-sm text-muted-foreground"
                        >
                            <LogIn class="mt-0.5 h-4 w-4 shrink-0 text-primary" />
                            <span>
                                <Link :href="route('login')" class="font-medium text-foreground underline">Log in</Link> with your employee account to
                                check whether your laptop is already registered and active.
                            </span>
                        </div>
                        <div v-else-if="devices.length > 0" class="divide-y rounded-lg border">
                            <div
                                v-for="device in devices"
                                :key="device.id"
                                class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 text-sm"
                            >
                                <div>
                                    <span class="font-medium">{{ device.name }}</span>
                                    <span class="ml-2 text-xs text-muted-foreground">Last seen: {{ device.last_seen ?? 'Never' }}</span>
                                </div>
                                <StatusBadge :ok="device.is_active" ok-text="Active" bad-text="Disabled" />
                            </div>
                        </div>
                        <div
                            v-else
                            class="flex items-start gap-2.5 rounded-lg border border-dashed bg-muted/40 px-4 py-3 text-sm text-muted-foreground"
                        >
                            <AlertCircle class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" />
                            <span
                                >No laptop is linked to your account yet. Contact your admin above to register your laptop and send your one-line
                                install command.</span
                            >
                        </div>
                    </CardContent>
                </Card>

                <!-- Step-by-step A-to-Z -->
                <div class="grid gap-4 md:grid-cols-2">
                    <!-- Step 1 -->
                    <Card>
                        <CardHeader>
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-semibold text-primary-foreground"
                                >
                                    1
                                </span>
                                <div>
                                    <CardTitle class="text-base">Confirm Account &amp; Laptop Registration</CardTitle>
                                    <CardDescription>Done by your Admin</CardDescription>
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent class="space-y-2 text-sm text-muted-foreground">
                            <p>Accounts and laptops are added only by an administrator — there is no self-registration.</p>
                            <ul class="list-disc space-y-1 pl-5">
                                <li>
                                    Ask your admin to create your account and register your laptop under
                                    <strong class="text-foreground">Admin → Devices</strong>.
                                </li>
                                <li>
                                    Request your one-line <strong class="text-foreground">Install command</strong> (valid for
                                    {{ enrollTtlMinutes }} minutes).
                                </li>
                                <li>No Windows Administrator rights are needed on your laptop.</li>
                            </ul>
                        </CardContent>
                    </Card>

                    <!-- Step 2 -->
                    <Card>
                        <CardHeader>
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-semibold text-primary-foreground"
                                >
                                    2
                                </span>
                                <div>
                                    <CardTitle class="flex items-center gap-1.5 text-base">
                                        Enable Windows Location Access
                                        <MapPin class="h-4 w-4 text-primary" />
                                    </CardTitle>
                                    <CardDescription>Required on Windows 10 &amp; 11</CardDescription>
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent class="space-y-2.5 text-sm text-muted-foreground">
                            <p>
                                <strong class="text-foreground">Why do we need Location?</strong> Smart Attendance does
                                <strong class="text-foreground">not</strong> track GPS or where you live. Windows 11 blocks reading your office Wi-Fi
                                name (SSID) and router address (BSSID) unless Location access is enabled.
                            </p>
                            <div class="rounded-lg border bg-muted/50 px-3 py-2 text-xs font-medium text-foreground">
                                Windows Settings → Privacy &amp; security → Location → Turn ON "Location services" &amp; "Let desktop apps access your
                                location"
                            </div>
                            <p class="text-xs">
                                Note: When you run the one-line installer in PowerShell, it checks this automatically and offers to open Windows
                                Location Settings if it is turned off.
                            </p>
                        </CardContent>
                    </Card>

                    <!-- Step 3 -->
                    <Card class="md:col-span-2">
                        <CardHeader>
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-semibold text-primary-foreground"
                                >
                                    3
                                </span>
                                <div>
                                    <CardTitle class="text-base">Run Your One-Line Command in Windows PowerShell</CardTitle>
                                    <CardDescription>
                                        Enter your personal enrollment code below to build &amp; copy the command (expires in
                                        {{ enrollTtlMinutes }} minutes, single-use)
                                    </CardDescription>
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent class="space-y-4 text-sm">
                            <ol class="list-decimal space-y-1.5 pl-5 text-muted-foreground">
                                <li>Sign in to <strong class="text-foreground">your own Windows user account</strong> on the laptop.</li>
                                <li>
                                    Press <kbd class="rounded border bg-muted px-1.5 py-0.5 font-mono text-xs text-foreground">Win + X</kbd> and open
                                    <strong class="text-foreground">Terminal</strong> or <strong class="text-foreground">Windows PowerShell</strong>.
                                </li>
                                <li>
                                    Paste the command from your admin (or type your code below to preview) and press
                                    <strong class="text-foreground">Enter</strong>:
                                </li>
                            </ol>

                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <label for="enroll-code-preview" class="shrink-0 text-xs font-medium text-muted-foreground">Enrollment code:</label>
                                <Input
                                    id="enroll-code-preview"
                                    v-model="testCode"
                                    class="max-w-xs font-mono text-xs uppercase"
                                    placeholder="YOUR_CODE"
                                />
                            </div>

                            <div class="flex flex-col gap-2 rounded-xl border bg-muted/60 p-3 sm:flex-row sm:items-center sm:justify-between">
                                <code class="break-all font-mono text-xs sm:text-sm">{{ sampleEnrollCommand }}</code>
                                <Button size="sm" variant="secondary" class="shrink-0" @click="copyCommand('sample-enroll', sampleEnrollCommand)">
                                    <Check v-if="copiedKey === 'sample-enroll'" class="h-3.5 w-3.5 text-green-600" />
                                    <Copy v-else class="h-3.5 w-3.5" />
                                    {{ copiedKey === 'sample-enroll' ? 'Copied' : 'Copy' }}
                                </Button>
                            </div>

                            <div class="grid gap-3 text-xs text-muted-foreground sm:grid-cols-2">
                                <div class="rounded-lg border bg-background p-3">
                                    <p class="font-medium text-foreground">What this command installs automatically</p>
                                    <ul class="mt-1.5 list-disc space-y-1 pl-4">
                                        <li>
                                            Saves <code class="font-mono">checkin.ps1</code> and your private
                                            <code class="font-mono">config.json</code> in
                                            <code class="font-mono">%LOCALAPPDATA%\SmartAttendance</code>.
                                        </li>
                                        <li>Locks folder permissions so only your Windows user can read your token.</li>
                                        <li>Creates the <strong class="text-foreground">SmartAttendance Check-in</strong> Task Scheduler job.</li>
                                    </ul>
                                </div>
                                <div class="rounded-lg border bg-background p-3">
                                    <p class="font-medium text-foreground">Expected result after running</p>
                                    <ul class="mt-1.5 list-disc space-y-1 pl-4">
                                        <li>
                                            In the office on office Wi-Fi: ends with
                                            <strong class="text-green-600 dark:text-green-400">Checked in.</strong>
                                        </li>
                                        <li>
                                            Outside the office: ends with <strong class="text-foreground">Not an office network</strong> (setup is
                                            still complete!).
                                        </li>
                                        <li>Re-running a new command safely replaces any older token on that laptop.</li>
                                    </ul>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Step 4 -->
                    <Card class="md:col-span-2">
                        <CardHeader>
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-semibold text-primary-foreground"
                                >
                                    4
                                </span>
                                <div>
                                    <CardTitle class="flex items-center gap-1.5 text-base">
                                        After Setup — Daily Automatic Check-In
                                        <CheckCircle2 class="h-4 w-4 text-green-600" />
                                    </CardTitle>
                                    <CardDescription>Nothing to run manually each morning</CardDescription>
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent class="grid gap-4 text-sm text-muted-foreground sm:grid-cols-3">
                            <div class="rounded-lg border p-3">
                                <p class="font-medium text-foreground">When it runs</p>
                                <p class="mt-1 text-xs">
                                    Runs automatically <strong class="text-foreground">10–15 seconds</strong> after connecting to office Wi-Fi, and
                                    <strong class="text-foreground">30 seconds</strong> after signing in to Windows. Registered Home Wi-Fi is skipped
                                    locally.
                                </p>
                            </div>
                            <div class="rounded-lg border p-3">
                                <p class="font-medium text-foreground">Once per day</p>
                                <p class="mt-1 text-xs">
                                    Only your first office check-in of the day is recorded. On slow Wi-Fi, it retries automatically every 10 seconds
                                    (up to 6 times).
                                </p>
                            </div>
                            <div class="rounded-lg border p-3">
                                <p class="font-medium text-foreground">Checking your status</p>
                                <p class="mt-1 text-xs">
                                    Open
                                    <Link :href="isAuthenticated ? route('dashboard') : route('login')" class="font-medium text-foreground underline"
                                        >Dashboard</Link
                                    >
                                    anytime to verify today's check-in time and monthly attendance history.
                                </p>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Useful PowerShell Commands -->
                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Useful PowerShell Commands</CardTitle>
                        <CardDescription
                            >Copy and paste any of these into Windows PowerShell whenever you want to inspect or remove the agent.</CardDescription
                        >
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div
                            v-for="item in utilityCommands"
                            :key="item.id"
                            class="flex flex-col justify-between gap-3 rounded-xl border p-3.5 sm:flex-row sm:items-center"
                        >
                            <div class="min-w-0 space-y-1">
                                <p class="text-sm font-medium">{{ item.title }}</p>
                                <p class="text-xs text-muted-foreground">{{ item.description }}</p>
                                <code class="block break-all rounded bg-muted px-2.5 py-1.5 font-mono text-xs">{{ item.command }}</code>
                            </div>
                            <Button
                                size="sm"
                                variant="outline"
                                class="shrink-0 self-start sm:self-center"
                                @click="copyCommand(item.id, item.command)"
                            >
                                <Check v-if="copiedKey === item.id" class="h-3.5 w-3.5 text-green-600" />
                                <Copy v-else class="h-3.5 w-3.5" />
                                {{ copiedKey === item.id ? 'Copied' : 'Copy' }}
                            </Button>
                        </div>
                    </CardContent>
                </Card>

                <!-- Troubleshooting -->
                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Troubleshooting</CardTitle>
                        <CardDescription>Common messages and how to fix them quickly.</CardDescription>
                    </CardHeader>
                    <CardContent class="grid gap-3 sm:grid-cols-2">
                        <div v-for="item in troubleshootingItems" :key="item.symptom" class="rounded-xl border p-4 text-sm">
                            <p class="font-medium text-foreground">{{ item.symptom }}</p>
                            <p class="mt-1 text-xs text-muted-foreground">{{ item.cause }}</p>
                            <p class="mt-2 text-xs font-medium text-primary">Fix: {{ item.fix }}</p>
                        </div>
                    </CardContent>
                </Card>
            </template>

            <!-- ADMIN GUIDE TAB (logged-in admins only) -->
            <AdminDocsSection
                v-else-if="isAdmin"
                :enroll-ttl-minutes="enrollTtlMinutes"
                :sample-enroll-command="sampleEnrollCommand"
                :copied-key="copiedKey"
                :copy-command="copyCommand"
            />
        </div>
    </component>
</template>
