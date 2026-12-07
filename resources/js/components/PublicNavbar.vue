<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import { Button } from '@/components/ui/button';
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { BookOpen, Home, LayoutGrid, LogIn } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage<SharedData>();
const isAuthenticated = computed(() => Boolean(page.props.auth?.user));
const isHomePage = computed(() => page.url === '/');
const isDocsPage = computed(() => page.url.startsWith('/docs'));
const isLoginPage = computed(() => page.url.startsWith('/login'));
</script>

<template>
    <header class="sticky top-0 z-20 border-b border-sidebar-border/70 bg-background/95 backdrop-blur dark:border-sidebar-border">
        <div class="mx-auto flex h-14 max-w-5xl items-center justify-between px-4 md:px-6">
            <Link :href="route('home')" class="flex items-center gap-2 font-medium">
                <AppLogo />
            </Link>

            <nav class="flex items-center gap-1.5 sm:gap-2">
                <Link :href="route('home')">
                    <Button size="sm" :variant="isHomePage ? 'secondary' : 'ghost'">
                        <Home class="h-4 w-4" />
                        <span class="hidden sm:inline">Home</span>
                    </Button>
                </Link>
                <Link :href="route('docs')">
                    <Button size="sm" :variant="isDocsPage ? 'secondary' : 'ghost'">
                        <BookOpen class="h-4 w-4" />
                        Docs
                    </Button>
                </Link>
                <Link v-if="isAuthenticated" :href="route('dashboard')">
                    <Button size="sm">
                        <LayoutGrid class="h-4 w-4" />
                        Dashboard
                    </Button>
                </Link>
                <Link v-else-if="!isLoginPage" :href="route('login')">
                    <Button size="sm">
                        <LogIn class="h-4 w-4" />
                        Log in
                    </Button>
                </Link>
            </nav>
        </div>
    </header>
</template>
