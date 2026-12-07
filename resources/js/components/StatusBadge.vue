<script setup lang="ts">
defineProps<{ ok: boolean; okText?: string; badText?: string }>();
</script>

<template>
    <span
        class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
        :class="
            ok ? 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300'
        "
    >
        {{ ok ? (okText ?? 'Present') : (badText ?? 'Absent') }}
    </span>
</template>
