<script setup lang="ts">
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { CheckCircle2, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

const page = usePage<SharedData>();
const message = ref<string | null>(null);

// Show each new flash message, and hide it after a few seconds.
let timer: ReturnType<typeof setTimeout> | undefined;
watch(
    () => page.props.flash?.success,
    (value) => {
        message.value = value ?? null;
        clearTimeout(timer);
        if (value) timer = setTimeout(() => (message.value = null), 5000);
    },
    { immediate: true },
);
</script>

<template>
    <div
        v-if="message"
        role="status"
        class="mx-4 mt-4 flex items-start gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200"
    >
        <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0" />
        <p class="flex-1">{{ message }}</p>
        <button type="button" class="opacity-70 hover:opacity-100" aria-label="Dismiss" @click="message = null">
            <X class="h-4 w-4" />
        </button>
    </div>
</template>
