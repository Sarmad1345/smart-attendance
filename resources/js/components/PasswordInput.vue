<script setup lang="ts">
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { Eye, EyeOff } from 'lucide-vue-next';
import { ref, useAttrs } from 'vue';

defineOptions({ inheritAttrs: false });

const model = defineModel<string>();
const attrs = useAttrs();
const visible = ref(false);
const input = ref<InstanceType<typeof Input>>();

defineExpose({ focus: () => (input.value?.$el as HTMLInputElement | undefined)?.focus() });
</script>

<template>
    <div class="relative w-full">
        <Input ref="input" v-bind="attrs" v-model="model" :type="visible ? 'text' : 'password'" :class="cn('pr-10', attrs.class as string)" />
        <button
            type="button"
            tabindex="-1"
            class="absolute inset-y-0 right-0 flex items-center px-3 text-muted-foreground hover:text-foreground"
            :aria-label="visible ? 'Hide password' : 'Show password'"
            :title="visible ? 'Hide password' : 'Show password'"
            :aria-pressed="visible"
            @click="visible = !visible"
        >
            <EyeOff v-if="visible" class="h-4 w-4" />
            <Eye v-else class="h-4 w-4" />
        </button>
    </div>
</template>
