<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type EmployeeFormData } from '@/types';
import { Link, type InertiaForm } from '@inertiajs/vue3';

const form = defineModel<InertiaForm<EmployeeFormData>>('form', { required: true });

defineProps<{
    submitLabel: string;
    passwordOptional?: boolean;
}>();

defineEmits<{ submit: [] }>();
</script>

<template>
    <form v-if="form" class="max-w-xl space-y-6" @submit.prevent="$emit('submit')">
        <div class="grid gap-2">
            <Label for="name">Full name</Label>
            <Input id="name" v-model="form.name" required autocomplete="off" />
            <InputError :message="form.errors.name" />
        </div>

        <div class="grid gap-2">
            <Label for="email">Email</Label>
            <Input id="email" v-model="form.email" type="email" required autocomplete="off" />
            <InputError :message="form.errors.email" />
        </div>

        <div class="grid gap-2">
            <Label for="employee_code">Employee code <span class="text-muted-foreground">(optional)</span></Label>
            <Input id="employee_code" v-model="form.employee_code" placeholder="EMP-002" autocomplete="off" />
            <InputError :message="form.errors.employee_code" />
        </div>

        <div class="grid gap-2">
            <Label for="password">
                Password
                <span v-if="passwordOptional" class="text-muted-foreground">(leave empty to keep the current one)</span>
            </Label>
            <Input id="password" v-model="form.password" type="password" :required="!passwordOptional" autocomplete="new-password" />
            <InputError :message="form.errors.password" />
        </div>

        <div class="flex items-center gap-3">
            <Button type="submit" :disabled="form.processing">{{ submitLabel }}</Button>
            <Button variant="ghost" as-child>
                <Link :href="route('admin.employees.index')">Cancel</Link>
            </Button>
        </div>
    </form>
</template>
