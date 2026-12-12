<script setup lang="ts">
interface Column {
    label: string;
    class?: string;
    // Visible to screen readers only, e.g. the actions column.
    srOnly?: boolean;
}

defineProps<{ columns: Column[]; empty: boolean }>();
</script>

<template>
    <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
        <table class="w-full text-sm">
            <thead class="bg-muted/50 text-left text-muted-foreground">
                <tr>
                    <th v-for="column in columns" :key="column.label" class="px-4 py-3" :class="column.srOnly ? '' : ['font-medium', column.class]">
                        <span v-if="column.srOnly" class="sr-only">{{ column.label }}</span>
                        <template v-else>{{ column.label }}</template>
                    </th>
                </tr>
            </thead>
            <tbody>
                <slot />
                <tr v-if="empty">
                    <td :colspan="columns.length" class="px-4 py-10 text-center text-muted-foreground"><slot name="empty" /></td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
