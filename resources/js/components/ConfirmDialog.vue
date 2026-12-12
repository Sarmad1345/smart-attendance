<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';

withDefaults(defineProps<{ open: boolean; title: string; description: string; confirmText?: string }>(), { confirmText: 'Delete' });

const emit = defineEmits<{ close: []; confirm: [] }>();
</script>

<template>
    <Dialog :open="open" @update:open="(value: boolean) => !value && emit('close')">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription>{{ description }}</DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button type="button" variant="secondary" @click="emit('close')">Cancel</Button>
                <Button type="button" variant="destructive" @click="emit('confirm')">{{ confirmText }}</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
