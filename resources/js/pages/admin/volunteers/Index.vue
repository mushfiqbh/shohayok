<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { CircleCheck, CircleX } from '@lucide/vue';
import { ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import Pill from '@/components/Pill.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

type Item = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    role: string;
    skills: string[];
    division: string;
    district: string;
    upazila: string | null;
    availability: string;
    motivation: string | null;
    status: string;
    rejection_reason: string | null;
    applied: string;
};

const props = defineProps<{
    profiles: {
        data: Item[];
        links: { url: string | null; label: string; active: boolean }[];
        from: number | null;
        to: number | null;
        total: number;
    };
    status: string;
    counts: { pending: number; approved: number; rejected: number };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Volunteer approvals', href: '/admin/volunteers' },
        ],
    },
});

const reasons = ref<Record<number, string>>({});
const rejecting = ref<number | null>(null);
const tabs = [
    { value: 'pending', label: 'Pending' },
    { value: 'approved', label: 'Approved' },
    { value: 'rejected', label: 'Rejected' },
];

function approve(id: number): void {
    router.patch(
        `/admin/volunteers/${id}/approve`,
        {},
        { preserveScroll: true },
    );
}

function reject(id: number): void {
    router.patch(
        `/admin/volunteers/${id}/reject`,
        { rejection_reason: reasons.value[id] ?? '' },
        {
            preserveScroll: true,
            onSuccess: () => (rejecting.value = null),
        },
    );
}
</script>

<template>
    <Head title="Volunteer approvals" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Volunteer approvals"
            description="Approving a user makes them a volunteer. They can then receive tasks from the task board."
        />

        <div class="flex flex-wrap gap-2">
            <Link
                v-for="t in tabs"
                :key="t.value"
                :href="`/admin/volunteers?status=${t.value}`"
                class="rounded-full border px-4 py-1.5 text-sm"
                :class="
                    status === t.value
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'hover:bg-muted'
                "
            >
                {{ t.label }} ({{ counts[t.value as keyof typeof counts] }})
            </Link>
        </div>

        <EmptyState
            v-if="profiles.data.length === 0"
            title="No applications in this queue"
            image="/images/modules/volunteer.svg"
        />

        <div v-else class="grid gap-4 lg:grid-cols-2">
            <Card v-for="p in profiles.data" :key="p.id">
                <CardContent class="grid gap-3 p-5">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <div>
                            <p class="font-semibold">{{ p.name }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ p.email
                                }}<span v-if="p.phone"> · {{ p.phone }}</span>
                            </p>
                        </div>
                        <Pill
                            :label="p.status"
                            :tone="
                                p.status === 'approved'
                                    ? 'green'
                                    : p.status === 'rejected'
                                      ? 'red'
                                      : 'amber'
                            "
                        />
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Pill
                            v-for="s in p.skills"
                            :key="s"
                            :label="s.replace('_', ' ')"
                            tone="blue"
                        />
                    </div>
                    <p class="text-sm">
                        {{ p.availability }} ·
                        {{
                            [p.upazila, p.district, p.division]
                                .filter(Boolean)
                                .join(', ')
                        }}
                    </p>
                    <p
                        v-if="p.motivation"
                        class="text-sm text-muted-foreground"
                    >
                        “{{ p.motivation }}”
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Applied {{ p.applied }} · current role: {{ p.role }}
                    </p>
                    <p
                        v-if="p.rejection_reason"
                        class="rounded-md bg-red-50 p-2 text-sm text-red-800"
                    >
                        Reason: {{ p.rejection_reason }}
                    </p>

                    <div v-if="rejecting === p.id" class="grid gap-2">
                        <textarea
                            v-model="reasons[p.id]"
                            rows="2"
                            placeholder="Reason shown to the applicant (min 5 characters)"
                            class="rounded-md border bg-transparent p-2 text-sm"
                        />
                        <div class="flex gap-2">
                            <Button
                                variant="destructive"
                                size="sm"
                                :disabled="
                                    !reasons[p.id] || reasons[p.id].length < 5
                                "
                                @click="reject(p.id)"
                                >Confirm</Button
                            >
                            <Button
                                variant="ghost"
                                size="sm"
                                @click="rejecting = null"
                                >Cancel</Button
                            >
                        </div>
                    </div>
                    <div v-else class="flex flex-wrap gap-2">
                        <Button
                            v-if="p.status !== 'approved'"
                            size="sm"
                            @click="approve(p.id)"
                            ><CircleCheck class="size-4" /> Approve</Button
                        >
                        <Button
                            v-if="p.status !== 'rejected'"
                            variant="outline"
                            size="sm"
                            @click="rejecting = p.id"
                            ><CircleX class="size-4" /> Reject</Button
                        >
                    </div>
                </CardContent>
            </Card>
        </div>

        <Pager
            :links="profiles.links"
            :from="profiles.from"
            :to="profiles.to"
            :total="profiles.total"
        />
    </div>
</template>
