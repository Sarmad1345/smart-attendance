<script setup lang="ts">
import type { Component } from 'vue';

defineProps<{
    label: string;
    value: string | number;
    icon: Component;
    tone?: 'neutral' | 'good' | 'warn' | 'bad';
}>();
</script>

<template>
    <div class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border">
        <div class="flex items-center justify-between text-sm text-muted-foreground">
            <span>{{ label }}</span>
            <component :is="icon" class="h-4 w-4" />
        </div>
        <p
            class="mt-2 text-3xl font-semibold tabular-nums"
            :class="{
                'text-green-600 dark:text-green-400': tone === 'good',
                'text-amber-600 dark:text-amber-400': tone === 'warn',
                'text-red-600 dark:text-red-400': tone === 'bad',
            }"
        >
            {{ value }}
        </p>
    </div>
</template>
