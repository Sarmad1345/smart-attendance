<script setup lang="ts">
withDefaults(defineProps<{ title: string; description?: string; align?: 'start' | 'center' | 'end' }>(), { align: 'center' });

const alignClass = { start: 'items-start', center: 'items-center', end: 'items-end' };
</script>

<template>
    <div class="flex flex-wrap justify-between gap-3" :class="alignClass[align]">
        <div>
            <h1 class="text-xl font-semibold">{{ title }}</h1>
            <p v-if="description" class="text-sm text-muted-foreground">{{ description }}</p>
        </div>
        <slot />
    </div>
</template>
