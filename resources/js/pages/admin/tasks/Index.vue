<script setup lang="ts">
import { Form, Head, router, usePage } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import LocationFields from '@/components/LocationFields.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import Pill from '@/components/Pill.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Task = {
    id: number;
    title: string;
    description: string | null;
    division: string;
    district: string;
    upazila: string | null;
    status: string;
    volunteer_id: number | null;
    volunteer: string | null;
    due_date: string | null;
};

const props = defineProps<{
    tasks: {
        data: Task[];
        links: { url: string | null; label: string; active: boolean }[];
        from: number | null;
        to: number | null;
        total: number;
    };
    volunteers: { id: number; name: string; district: string }[];
    statuses: { value: string; label: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Tasks & assignments', href: '/admin/tasks' }],
    },
});

const page = usePage();
const locations = page.props.locations as Record<string, string[]>;
const today = new Date().toISOString().slice(0, 10);
const assignee = ref<Record<number, number | string>>({});

const tone: Record<string, 'slate' | 'blue' | 'green'> = {
    pending: 'slate',
    in_progress: 'blue',
    done: 'green',
};

function assign(task: Task): void {
    const volunteerId = assignee.value[task.id];

    if (!volunteerId) {
        return;
    }

    router.patch(
        `/admin/tasks/${task.id}/assign`,
        { volunteer_id: volunteerId },
        { preserveScroll: true },
    );
}

function remove(task: Task): void {
    if (window.confirm(`Delete task “${task.title}”?`)) {
        router.delete(`/admin/tasks/${task.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Tasks & assignments" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Tasks & assignments"
            description="Create a task for an area and assign it to an approved volunteer. The volunteer is notified."
        />

        <Card class="max-w-4xl">
            <CardHeader>
                <CardTitle>New task</CardTitle>
            </CardHeader>
            <CardContent>
                <Form
                    action="/admin/tasks"
                    method="post"
                    class="grid gap-4"
                    v-slot="{ errors, processing }"
                >
                    <div class="grid gap-2">
                        <Label for="title">Title</Label>
                        <Input
                            id="title"
                            name="title"
                            required
                            maxlength="150"
                            placeholder="e.g. Distribute water packets"
                        />
                        <InputError :message="errors.title" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="description">Description</Label>
                        <textarea
                            id="description"
                            name="description"
                            rows="2"
                            maxlength="1000"
                            class="rounded-md border bg-transparent p-3 text-sm"
                        />
                    </div>
                    <LocationFields :locations="locations" :errors="errors" />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="volunteer_id"
                                >Assign to (optional)</Label
                            >
                            <select
                                id="volunteer_id"
                                name="volunteer_id"
                                class="h-9 rounded-md border bg-transparent px-3 text-sm"
                            >
                                <option value="">Unassigned</option>
                                <option
                                    v-for="v in volunteers"
                                    :key="v.id"
                                    :value="v.id"
                                >
                                    {{ v.name }} ({{ v.district }})
                                </option>
                            </select>
                            <InputError :message="errors.volunteer_id" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="due_date">Due date (optional)</Label>
                            <Input
                                id="due_date"
                                type="date"
                                name="due_date"
                                :min="today"
                            />
                            <InputError :message="errors.due_date" />
                        </div>
                    </div>
                    <Button type="submit" :disabled="processing" class="w-fit"
                        >Create task</Button
                    >
                </Form>
            </CardContent>
        </Card>

        <div class="grid gap-3">
            <Card v-for="t in tasks.data" :key="t.id">
                <CardContent
                    class="flex flex-wrap items-center justify-between gap-3 p-4"
                >
                    <div class="grid gap-1">
                        <p class="font-semibold">{{ t.title }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{
                                [t.upazila, t.district]
                                    .filter(Boolean)
                                    .join(', ')
                            }}<span v-if="t.due_date">
                                · due {{ t.due_date }}</span
                            >
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <Pill
                            :label="t.status.replace('_', ' ')"
                            :tone="tone[t.status]"
                        />
                        <span class="text-sm text-muted-foreground">{{
                            t.volunteer ?? 'Unassigned'
                        }}</span>
                        <select
                            v-model="assignee[t.id]"
                            class="h-9 rounded-md border bg-transparent px-2 text-sm"
                        >
                            <option value="">Choose volunteer</option>
                            <option
                                v-for="v in volunteers"
                                :key="v.id"
                                :value="v.id"
                            >
                                {{ v.name }}
                            </option>
                        </select>
                        <Button
                            size="sm"
                            variant="outline"
                            :disabled="!assignee[t.id]"
                            @click="assign(t)"
                            >Assign</Button
                        >
                        <Button size="sm" variant="ghost" @click="remove(t)"
                            ><Trash2 class="size-4"
                        /></Button>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Pager
            :links="tasks.links"
            :from="tasks.from"
            :to="tasks.to"
            :total="tasks.total"
        />
    </div>
</template>
