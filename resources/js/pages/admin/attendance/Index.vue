<script setup lang="ts">
import AttendanceBadge from '@/components/AttendanceBadge.vue';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import TimeSelect from '@/components/TimeSelect.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type EmployeeOption } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus } from 'lucide-vue-next';
import { reactive, ref, watch } from 'vue';

interface RecordRow {
    id: number;
    date: string;
    employee: string;
    employee_code: string | null;
    check_in: string;
    late_minutes: number;
    check_out: string | null;
    in_office: boolean;
    early_minutes: number;
    manual: boolean;
    note: string | null;
    day: string;
    check_in_value: string;
    check_out_value: string;
}

const props = defineProps<{
    filters: { month: string; user_id: number | null };
    monthName: string;
    officeHours: string;
    employees: EmployeeOption[];
    summary: { id: number; name: string; employee_code: string | null; present_days: number; late_days: number }[];
    records: RecordRow[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Attendance', href: route('admin.attendance.index') }];

const filters = reactive({ month: props.filters.month, user_id: props.filters.user_id });

watch(filters, () => {
    const query: Record<string, string | number> = { month: filters.month };
    if (filters.user_id) query.user_id = filters.user_id;
    router.get(route('admin.attendance.index'), query, { preserveState: true, preserveScroll: true, replace: true });
});

// Manual add / edit
const open = ref(false);
const editing = ref<RecordRow | null>(null);
const form = useForm({ user_id: null as number | null, date: '', check_in: '', check_out: '', note: '' });

const show = (row: RecordRow | null) => {
    editing.value = row;
    form.clearErrors();
    form.user_id = row ? null : filters.user_id;
    form.date = row?.day ?? new Date().toLocaleDateString('en-CA');
    form.check_in = row?.check_in_value ?? '';
    form.check_out = row?.check_out_value ?? '';
    form.note = row?.note ?? '';
    open.value = true;
};

const save = () => {
    const options = { preserveScroll: true, onSuccess: () => (open.value = false) };
    if (editing.value) form.put(route('admin.attendance.update', editing.value.id), options);
    else form.post(route('admin.attendance.store'), options);
};
</script>

<template>
    <Head title="Attendance" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="text-xl font-semibold">Attendance report</h1>
                    <p class="text-sm text-muted-foreground">{{ monthName }} · Office hours {{ officeHours }}</p>
                </div>
                <div class="flex flex-wrap items-end gap-3">
                    <div class="grid gap-1">
                        <Label for="month">Month</Label>
                        <Input id="month" v-model="filters.month" type="month" class="w-44" />
                    </div>
                    <div class="grid gap-1">
                        <Label for="employee">Employee</Label>
                        <NativeSelect id="employee" v-model="filters.user_id" class="w-56">
                            <option :value="null">All employees</option>
                            <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.name }}</option>
                        </NativeSelect>
                    </div>
                    <Button :disabled="employees.length === 0" @click="show(null)"><Plus class="h-4 w-4" /> Add attendance</Button>
                </div>
            </div>

            <section class="space-y-2">
                <h2 class="text-sm font-medium text-muted-foreground">Present days per employee</h2>
                <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-left text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3 font-medium">Employee</th>
                                <th class="px-4 py-3 font-medium">Code</th>
                                <th class="px-4 py-3 text-right font-medium">Present days</th>
                                <th class="px-4 py-3 text-right font-medium">Late days</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in summary" :key="row.id" class="border-t">
                                <td class="px-4 py-3 font-medium">{{ row.name }}</td>
                                <td class="px-4 py-3 text-muted-foreground">{{ row.employee_code ?? '-' }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ row.present_days }}</td>
                                <td class="px-4 py-3 text-right tabular-nums" :class="{ 'text-amber-600 dark:text-amber-400': row.late_days > 0 }">
                                    {{ row.late_days }}
                                </td>
                            </tr>
                            <tr v-if="summary.length === 0">
                                <td colspan="4" class="px-4 py-8 text-center text-muted-foreground">No employees.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="space-y-2">
                <h2 class="text-sm font-medium text-muted-foreground">Daily check-ins</h2>
                <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-left text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3 font-medium">Date</th>
                                <th class="px-4 py-3 font-medium">Employee</th>
                                <th class="px-4 py-3 font-medium">Check-in</th>
                                <th class="px-4 py-3 font-medium">Check-out</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                                <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in records" :key="row.id" class="border-t">
                                <td class="px-4 py-3">{{ row.date }}</td>
                                <td class="px-4 py-3">
                                    {{ row.employee }}
                                    <span v-if="row.employee_code" class="text-muted-foreground">({{ row.employee_code }})</span>
                                </td>
                                <td class="px-4 py-3 tabular-nums">{{ row.check_in }}</td>
                                <td class="px-4 py-3 tabular-nums">
                                    <span v-if="row.in_office" class="text-green-600 dark:text-green-400">In office</span>
                                    <template v-else>{{ row.check_out ?? '-' }}</template>
                                    <span v-if="row.early_minutes > 0" class="ml-1 text-xs text-amber-600 dark:text-amber-400">
                                        {{ row.early_minutes }} min early
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <AttendanceBadge present :late-minutes="row.late_minutes" />
                                    <span v-if="row.manual" class="ml-2 text-xs text-muted-foreground" :title="row.note ?? ''">Manual</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        title="Edit"
                                        :aria-label="`Edit ${row.employee} ${row.date}`"
                                        @click="show(row)"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                </td>
                            </tr>
                            <tr v-if="records.length === 0">
                                <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">No check-ins in {{ monthName }}.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <Dialog v-model:open="open">
            <DialogContent>
                <form class="space-y-4" @submit.prevent="save">
                    <DialogHeader>
                        <DialogTitle>{{ editing ? 'Edit attendance' : 'Add attendance' }}</DialogTitle>
                        <DialogDescription>
                            {{ editing ? `${editing.employee} · ${editing.date}` : 'For when the automatic check-in did not work.' }}
                        </DialogDescription>
                    </DialogHeader>

                    <template v-if="!editing">
                        <div class="grid gap-2">
                            <Label for="a_user">Employee</Label>
                            <NativeSelect id="a_user" v-model="form.user_id" required>
                                <option :value="null" disabled>Select employee</option>
                                <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.name }}</option>
                            </NativeSelect>
                            <InputError :message="form.errors.user_id" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="a_date">Date</Label>
                            <Input id="a_date" v-model="form.date" type="date" required />
                            <InputError :message="form.errors.date" />
                        </div>
                    </template>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="grid gap-2">
                            <Label for="a_in">Check-in</Label>
                            <TimeSelect id="a_in" v-model="form.check_in" empty-label="Select time" required />
                            <InputError :message="form.errors.check_in" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="a_out">Check-out</Label>
                            <TimeSelect id="a_out" v-model="form.check_out" empty-label="Not recorded" />
                            <InputError :message="form.errors.check_out" />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="a_note">Reason <span class="text-muted-foreground">(optional)</span></Label>
                        <Input id="a_note" v-model="form.note" placeholder="Office Wi-Fi was down" />
                        <InputError :message="form.errors.note" />
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="secondary" @click="open = false">Cancel</Button>
                        <Button type="submit" :disabled="form.processing">Save</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
