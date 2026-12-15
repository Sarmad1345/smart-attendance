<script setup lang="ts">
import type { Component } from 'vue';

defineProps<{
    label: string;
    value: string | number;
    icon: Component;
    tone?: 'neutral' | 'good' | 'warn' | 'bad';
    clickable?: boolean;
    active?: boolean;
}>();
</script>

<template>
    <div
        class="rounded-xl border border-sidebar-border/70 p-5 transition-colors dark:border-sidebar-border"
        :class="{
            'cursor-pointer hover:bg-muted/40': clickable,
            'ring-2 ring-primary': active,
        }"
    >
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
