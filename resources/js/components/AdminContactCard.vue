<script setup lang="ts">
import { type AdminContact } from '@/types';
import { Mail, MessageCircle, Phone, UserCheck } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    contact: AdminContact;
    compact?: boolean;
}>();

const mailtoHref = computed(() => {
    if (!props.contact.email) return null;
    const subject = encodeURIComponent('Smart Attendance – Account / Laptop Setup');
    return `mailto:${props.contact.email}?subject=${subject}`;
});

const whatsappHref = computed(() => {
    if (!props.contact.whatsapp) return null;
    const digits = props.contact.whatsapp.replace(/\D/g, '');
    return digits ? `https://wa.me/${digits}` : null;
});

const hasDirectChannel = computed(() => Boolean(props.contact.email || props.contact.phone || whatsappHref.value));
</script>

<template>
    <div
        class="rounded-xl border border-sidebar-border/70 bg-muted/40 dark:border-sidebar-border"
        :class="compact ? 'p-3.5 text-xs' : 'p-4 text-sm'"
    >
        <div class="flex items-start gap-2.5">
            <UserCheck class="mt-0.5 h-4 w-4 shrink-0 text-primary" />
            <div class="min-w-0 flex-1 space-y-1.5">
                <p class="font-medium text-foreground">
                    Need an account or install command? Contact {{ contact.name ?? 'your Admin' }}
                </p>

                <p v-if="contact.note" class="text-muted-foreground">{{ contact.note }}</p>

                <div v-if="hasDirectChannel" class="flex flex-wrap items-center gap-x-4 gap-y-1.5 pt-0.5">
                    <a
                        v-if="mailtoHref"
                        :href="mailtoHref"
                        class="inline-flex items-center gap-1.5 font-medium text-foreground underline underline-offset-4 hover:text-primary"
                    >
                        <Mail class="h-3.5 w-3.5 text-muted-foreground" />
                        {{ contact.email }}
                    </a>
                    <a
                        v-if="contact.phone"
                        :href="`tel:${contact.phone}`"
                        class="inline-flex items-center gap-1.5 font-medium text-foreground underline underline-offset-4 hover:text-primary"
                    >
                        <Phone class="h-3.5 w-3.5 text-muted-foreground" />
                        {{ contact.phone }}
                    </a>
                    <a
                        v-if="whatsappHref"
                        :href="whatsappHref"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 font-medium text-foreground underline underline-offset-4 hover:text-primary"
                    >
                        <MessageCircle class="h-3.5 w-3.5 text-muted-foreground" />
                        WhatsApp
                    </a>
                </div>
                <p v-else class="text-muted-foreground">
                    Ask your office or IT administrator to create your account and send your laptop setup command.
                </p>
            </div>
        </div>
    </div>
</template>
