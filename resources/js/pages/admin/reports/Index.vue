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
    title: string;
    description: string;
    severity: string;
    division: string;
    district: string;
    upazila: string | null;
    latitude: number;
    longitude: number;
    image_url: string | null;
    status: string;
    rejection_reason: string | null;
    reporter: string;
    reporter_phone: string | null;
    created_at: string;
    url: string;
};

const props = defineProps<{
    reports: {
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
        breadcrumbs: [{ title: 'Report approvals', href: '/admin/reports' }],
    },
});

const reasons = ref<Record<number, string>>({});
const rejecting = ref<number | null>(null);

const severityTone: Record<string, 'red' | 'amber' | 'green'> = {
    high: 'red',
    medium: 'amber',
    low: 'green',
};
const tabs = [
    { value: 'pending', label: 'Pending' },
    { value: 'approved', label: 'Approved' },
    { value: 'rejected', label: 'Rejected' },
];

function approve(id: number): void {
    router.patch(`/admin/reports/${id}/approve`, {}, { preserveScroll: true });
}

function reject(id: number): void {
    router.patch(
        `/admin/reports/${id}/reject`,
        { rejection_reason: reasons.value[id] ?? '' },
        {
            preserveScroll: true,
            onSuccess: () => (rejecting.value = null),
        },
    );
}
</script>

<template>
    <Head title="Report approvals" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Report approvals"
            description="Check each report before it is published. Reject reports that are fake, duplicated or in the wrong place."
        />

        <div class="flex flex-wrap gap-2">
            <Link
                v-for="t in tabs"
                :key="t.value"
                :href="`/admin/reports?status=${t.value}`"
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
            v-if="reports.data.length === 0"
            title="Nothing in this queue"
            description="All caught up."
            image="/images/disaster/cyclone.svg"
        />

        <Card v-for="r in reports.data" :key="r.id">
            <CardContent class="grid gap-4 p-5 lg:grid-cols-[220px_1fr]">
                <img
                    v-if="r.image_url"
                    :src="r.image_url"
                    :alt="r.title"
                    class="h-40 w-full rounded-lg object-cover"
                />
                <div
                    v-else
                    class="flex h-40 items-center justify-center rounded-lg bg-muted text-sm text-muted-foreground"
                >
                    No photo
                </div>

                <div class="grid gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <Pill
                            :label="r.severity"
                            :tone="severityTone[r.severity]"
                        />
                        <Pill
                            :label="r.status"
                            :tone="
                                r.status === 'approved'
                                    ? 'green'
                                    : r.status === 'rejected'
                                      ? 'red'
                                      : 'amber'
                            "
                        />
                        <span class="text-xs text-muted-foreground">{{
                            r.created_at
                        }}</span>
                    </div>
                    <Link
                        :href="r.url"
                        class="text-lg font-semibold hover:underline"
                        >{{ r.title }}</Link
                    >
                    <p class="text-sm">{{ r.description }}</p>
                    <p class="text-sm text-muted-foreground">
                        {{
                            [r.upazila, r.district, r.division]
                                .filter(Boolean)
                                .join(', ')
                        }}
                        · GPS {{ r.latitude }}, {{ r.longitude }}
                    </p>
                    <p class="text-sm text-muted-foreground">
                        Reporter: {{ r.reporter
                        }}<span v-if="r.reporter_phone">
                            · {{ r.reporter_phone }}</span
                        >
                    </p>
                    <p
                        v-if="r.rejection_reason"
                        class="rounded-md bg-red-50 p-2 text-sm text-red-800"
                    >
                        Reason: {{ r.rejection_reason }}
                    </p>

                    <div v-if="rejecting === r.id" class="grid gap-2">
                        <textarea
                            v-model="reasons[r.id]"
                            rows="2"
                            placeholder="Why is this report rejected? The reporter will see this."
                            class="rounded-md border bg-transparent p-2 text-sm"
                        />
                        <div class="flex gap-2">
                            <Button
                                variant="destructive"
                                size="sm"
                                :disabled="
                                    !reasons[r.id] || reasons[r.id].length < 5
                                "
                                @click="reject(r.id)"
                                >Confirm rejection</Button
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
                            v-if="r.status !== 'approved'"
                            size="sm"
                            @click="approve(r.id)"
                            ><CircleCheck class="size-4" /> Approve</Button
                        >
                        <Button
                            v-if="r.status !== 'rejected'"
                            variant="outline"
                            size="sm"
                            @click="rejecting = r.id"
                            ><CircleX class="size-4" /> Reject</Button
                        >
                    </div>
                </div>
            </CardContent>
        </Card>

        <Pager
            :links="reports.links"
            :from="reports.from"
            :to="reports.to"
            :total="reports.total"
        />
    </div>
</template>
