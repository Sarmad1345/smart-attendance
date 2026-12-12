<script setup lang="ts">
import { type PaginatorLink } from '@/types';
import { Link } from '@inertiajs/vue3';

defineProps<{ links: PaginatorLink[]; preserveState?: boolean }>();
</script>

<template>
    <nav v-if="links.length > 3" class="flex flex-wrap gap-1" aria-label="Pagination">
        <template v-for="link in links" :key="link.label">
            <Link
                v-if="link.url"
                :href="link.url"
                preserve-scroll
                :preserve-state="preserveState"
                class="rounded-md border px-3 py-1.5 text-sm"
                :class="link.active ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'"
            >
                <span v-html="link.label" />
            </Link>
            <span v-else class="rounded-md border px-3 py-1.5 text-sm text-muted-foreground opacity-50" v-html="link.label" />
        </template>
    </nav>
</template>
