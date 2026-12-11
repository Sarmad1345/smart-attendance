<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Check, Copy, X } from 'lucide-vue-next';
import { onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps<{ value: string | null }>();

const state = ref<'idle' | 'copied' | 'failed'>('idle');
let timer: ReturnType<typeof setTimeout> | undefined;

const reset = () => {
    clearTimeout(timer);
    state.value = 'idle';
};

// For browsers that block the Clipboard API (or plain http). The textarea sits next
// to the button so that a dialog's focus trap still lets it be selected.
const copyWithTextarea = (text: string, button: HTMLElement) => {
    const area = document.createElement('textarea');
    area.value = text;
    area.style.position = 'fixed';
    area.style.opacity = '0';
    button.parentElement?.appendChild(area);
    area.select();
    const ok = document.execCommand('copy');
    area.remove();
    return ok;
};

const copy = async (event: MouseEvent) => {
    if (!props.value) return;
    const button = event.currentTarget as HTMLElement;
    clearTimeout(timer);
    try {
        await navigator.clipboard.writeText(props.value);
        state.value = 'copied';
    } catch {
        state.value = copyWithTextarea(props.value, button) ? 'copied' : 'failed';
    }
    timer = setTimeout(reset, 2500);
};

watch(() => props.value, reset);
onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <Button type="button" variant="secondary" :class="{ 'bg-green-600 text-white hover:bg-green-600': state === 'copied' }" @click="copy">
        <Check v-if="state === 'copied'" class="h-4 w-4" />
        <X v-else-if="state === 'failed'" class="h-4 w-4 text-red-600" />
        <Copy v-else class="h-4 w-4" />
        <span aria-live="polite">{{ state === 'copied' ? 'Copied!' : state === 'failed' ? 'Copy failed, select the text' : 'Copy' }}</span>
    </Button>
</template>
