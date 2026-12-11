<script setup lang="ts">
import NativeSelect from '@/components/NativeSelect.vue';
import { computed } from 'vue';

/** Dropdown of times in 15 minute steps. The value is "HH:MM", or "" for the default. */
const model = defineModel<string>({ required: true });
withDefaults(defineProps<{ emptyLabel?: string }>(), { emptyLabel: 'Office default' });

const label = (time: string) => {
    const [hour, minute] = time.split(':').map(Number);
    return `${hour % 12 || 12}:${String(minute).padStart(2, '0')} ${hour < 12 ? 'AM' : 'PM'}`;
};

const steps = Array.from({ length: 96 }, (_, i) => `${String(Math.floor(i / 4)).padStart(2, '0')}:${String((i % 4) * 15).padStart(2, '0')}`);

// A saved time between two steps (e.g. 14:22) must still show as selected.
const options = computed(() => (model.value && !steps.includes(model.value) ? [...steps, model.value].sort() : steps));
</script>

<template>
    <NativeSelect v-model="model">
        <option value="">{{ emptyLabel }}</option>
        <option v-for="time in options" :key="time" :value="time">{{ label(time) }}</option>
    </NativeSelect>
</template>
