<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { CircleCheck, Clock, ListTodo } from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pill from '@/components/Pill.vue';
import StatCard from '@/components/StatCard.vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

type Task = {
    id: number;
    title: string;
    description: string | null;
    division: string;
    district: string;
    upazila: string | null;
    status: string;
    due_date: string | null;
};

const props = defineProps<{
    tasks: Task[];
    stats: {
        total: number;
        pending: number;
        in_progress: number;
        done: number;
    };
    statuses: { value: string; label: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Volunteer dashboard', href: '/volunteer/dashboard' },
        ],
    },
});

const tone: Record<string, 'slate' | 'blue' | 'green'> = {
    pending: 'slate',
    in_progress: 'blue',
    done: 'green',
};

function updateStatus(taskId: number, status: string): void {
    router.patch(
        `/volunteer/tasks/${taskId}/status`,
        { status },
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Volunteer dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Your assigned tasks"
            description="Update the status as you work. Admins see your progress on their dashboard."
        />

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
                label="Total tasks"
                :value="stats.total"
                :icon="ListTodo"
                tone="slate"
            />
            <StatCard
                label="Pending"
                :value="stats.pending"
                :icon="Clock"
                tone="amber"
            />
            <StatCard
                label="In progress"
                :value="stats.in_progress"
                :icon="Clock"
                tone="blue"
            />
            <StatCard
                label="Done"
                :value="stats.done"
                :icon="CircleCheck"
                tone="green"
            />
        </div>

        <EmptyState
            v-if="tasks.length === 0"
            title="No tasks assigned yet"
            description="When an admin assigns you a task, it appears here and you get a notification."
            image="/images/modules/volunteer.svg"
        />

        <div v-else class="grid gap-4 lg:grid-cols-2">
            <Card v-for="t in tasks" :key="t.id">
                <CardHeader>
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <CardTitle class="text-lg">{{ t.title }}</CardTitle>
                        <Pill
                            :label="t.status.replace('_', ' ')"
                            :tone="tone[t.status]"
                        />
                    </div>
                    <CardDescription>
                        {{
                            [t.upazila, t.district, t.division]
                                .filter(Boolean)
                                .join(', ')
                        }}
                        <span v-if="t.due_date"> · due {{ t.due_date }}</span>
                    </CardDescription>
                </CardHeader>
                <CardContent class="grid gap-4">
                    <p v-if="t.description" class="text-sm">
                        {{ t.description }}
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="s in statuses"
                            :key="s.value"
                            type="button"
                            class="rounded-md border px-3 py-1.5 text-sm"
                            :class="
                                t.status === s.value
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'hover:bg-muted'
                            "
                            @click="updateStatus(t.id, s.value)"
                        >
                            {{ s.label }}
                        </button>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
