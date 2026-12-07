<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

interface Props {
    className?: HTMLAttributes['class'];
}

defineProps<Props>();
</script>

<template>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" :class="className" v-bind="$attrs">
        <!-- Smart Attendance mark: Wi-Fi signal + verified check-in -->
        <path
            d="M4.5 9.5a11.5 11.5 0 0 1 15 0"
            stroke="currentColor"
            stroke-width="2.1"
            stroke-linecap="round"
        />
        <path
            d="M7.75 13a7 7 0 0 1 8.5 0"
            stroke="currentColor"
            stroke-width="2.1"
            stroke-linecap="round"
        />
        <path
            d="M9.5 17.5 11.5 19.5 15.5 15.5"
            stroke="currentColor"
            stroke-width="2.2"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
    </svg>
</template>
