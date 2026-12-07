<script setup lang="ts">
import AdminContactCard from '@/components/AdminContactCard.vue';
import PublicNavbar from '@/components/PublicNavbar.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { type AdminContact, type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, BookOpen, CheckCircle2, Clock, Laptop, LogIn, ShieldCheck, Terminal, Wifi } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    officeHours: string;
    graceMinutes: number;
    enrollTtlMinutes: number;
    adminContact: AdminContact;
}>();

const page = usePage<SharedData>();
const isAuthenticated = computed(() => Boolean(page.props.auth?.user));

const highlights = computed(() => [
    {
        icon: Terminal,
        title: '1. One-Line Laptop Setup',
        description: `Your admin generates a single-use ${props.enrollTtlMinutes}-minute command. Paste it once in Windows PowerShell—no folder copy or admin rights needed.`,
    },
    {
        icon: Wifi,
        title: '2. Verified Office Wi-Fi',
        description: 'Checks in automatically when your laptop joins the office Wi-Fi (SSID + BSSID) without tracking your GPS location.',
    },
    {
        icon: CheckCircle2,
        title: '3. Effortless Daily Attendance',
        description: 'Marks your first check-in of the day automatically and shows on-time or late minutes right on your dashboard.',
    },
]);
</script>

<template>
    <Head title="Smart Attendance" />

    <div class="flex min-h-svh flex-col bg-background">
        <PublicNavbar />

        <main class="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-10 px-4 py-10 md:px-6 md:py-16">
            <!-- Hero Section -->
            <section
                class="rounded-2xl border border-sidebar-border/70 bg-gradient-to-br from-muted/60 via-background to-muted/30 p-6 dark:border-sidebar-border sm:p-10"
            >
                <div class="max-w-2xl space-y-5">
                    <div class="inline-flex items-center gap-2 rounded-full border bg-background px-3 py-1 text-xs font-medium text-muted-foreground">
                        <ShieldCheck class="h-3.5 w-3.5 text-primary" />
                        Automatic Office Wi-Fi Attendance
                    </div>

                    <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">
                        Office attendance that checks in automatically from your laptop.
                    </h1>

                    <p class="text-base text-muted-foreground">
                        Smart Attendance verifies your office Wi-Fi connection in the background—no daily forms, no manual punch cards, and no GPS
                        tracking.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <Link :href="isAuthenticated ? route('dashboard') : route('login')">
                            <Button size="lg">
                                <LogIn class="h-4 w-4" />
                                {{ isAuthenticated ? 'Open Dashboard' : 'Log in to Portal' }}
                                <ArrowRight class="h-4 w-4" />
                            </Button>
                        </Link>
                        <Link :href="route('docs')">
                            <Button size="lg" variant="outline">
                                <BookOpen class="h-4 w-4" />
                                Read Setup Docs
                            </Button>
                        </Link>
                    </div>
                </div>

                <div class="mt-8 grid gap-3 border-t pt-5 text-xs text-muted-foreground sm:grid-cols-3">
                    <div class="flex items-center gap-2">
                        <Clock class="h-4 w-4 shrink-0 text-primary" />
                        <span><strong class="text-foreground">Office hours:</strong> {{ officeHours }} ({{ graceMinutes }}m grace)</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <Laptop class="h-4 w-4 shrink-0 text-primary" />
                        <span><strong class="text-foreground">Windows 10 / 11</strong> one-time PowerShell setup</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <ShieldCheck class="h-4 w-4 shrink-0 text-primary" />
                        <span><strong class="text-foreground">Privacy-first:</strong> Wi-Fi SSID/BSSID only, no GPS</span>
                    </div>
                </div>
            </section>

            <!-- How It Works -->
            <section class="space-y-4">
                <div>
                    <h2 class="text-xl font-semibold tracking-tight">How it works</h2>
                    <p class="text-sm text-muted-foreground">Three simple steps from onboarding to automatic daily check-in.</p>
                </div>

                <div class="grid gap-4 md:grid-cols-3">
                    <Card v-for="item in highlights" :key="item.title">
                        <CardHeader class="pb-2">
                            <div class="mb-2 flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <component :is="item.icon" class="h-5 w-5" />
                            </div>
                            <CardTitle class="text-base">{{ item.title }}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <CardDescription class="text-sm leading-relaxed">
                                {{ item.description }}
                            </CardDescription>
                        </CardContent>
                    </Card>
                </div>
            </section>

            <!-- Contact Admin -->
            <section class="space-y-3">
                <AdminContactCard :contact="adminContact" />
            </section>
        </main>
    </div>
</template>
