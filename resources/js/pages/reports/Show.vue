<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Trash2 } from '@lucide/vue';
import LeafletMap from '@/components/LeafletMap.vue';
import Pill from '@/components/Pill.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type Report = {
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
    created_at: string;
    user: { name: string } | null;
    reviewer: { name: string } | null;
};

const props = defineProps<{
    report: Report;
    canDelete: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Disaster map', href: '/reports' },
            { title: 'Report', href: '#' },
        ],
    },
});

const severityTone: Record<string, 'red' | 'amber' | 'green'> = {
    high: 'red',
    medium: 'amber',
    low: 'green',
};
const statusTone: Record<string, 'green' | 'amber' | 'red'> = {
    approved: 'green',
    pending: 'amber',
    rejected: 'red',
};

function remove(): void {
    if (window.confirm('Delete this pending report? This cannot be undone.')) {
        router.delete(`/reports/${props.report.id}`);
    }
}
</script>

<template>
    <Head :title="report.title" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <Link
            href="/reports"
            class="inline-flex w-fit items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
        >
            <ArrowLeft class="size-4" /> Back to reports
        </Link>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="grid gap-6 lg:col-span-2">
                <img
                    v-if="report.image_url"
                    :src="report.image_url"
                    :alt="report.title"
                    class="max-h-[420px] w-full rounded-xl object-cover shadow"
                />

                <Card>
                    <CardHeader>
                        <div class="flex flex-wrap items-center gap-2">
                            <Pill
                                :label="report.severity"
                                :tone="severityTone[report.severity]"
                            />
                            <Pill
                                :label="report.status"
                                :tone="statusTone[report.status]"
                            />
                        </div>
                        <CardTitle class="text-2xl">{{
                            report.title
                        }}</CardTitle>
                        <p class="text-sm text-muted-foreground">
                            Reported by {{ report.user?.name }} on
                            {{ report.created_at }}
                        </p>
                    </CardHeader>
                    <CardContent class="grid gap-4">
                        <p class="whitespace-pre-line">
                            {{ report.description }}
                        </p>
                        <p
                            v-if="
                                report.status === 'rejected' &&
                                report.rejection_reason
                            "
                            class="rounded-md bg-red-50 p-3 text-sm text-red-800"
                        >
                            Rejected: {{ report.rejection_reason }}
                        </p>
                        <p
                            v-if="report.reviewer"
                            class="text-xs text-muted-foreground"
                        >
                            Reviewed by {{ report.reviewer.name }}
                        </p>
                    </CardContent>
                </Card>
            </div>

            <div class="grid gap-6 self-start">
                <Card>
                    <CardHeader>
                        <CardTitle>Location</CardTitle>
                    </CardHeader>
                    <CardContent class="grid gap-3">
                        <p class="text-sm">
                            {{
                                [
                                    report.upazila,
                                    report.district,
                                    report.division,
                                ]
                                    .filter(Boolean)
                                    .join(', ')
                            }}
                        </p>
                        <LeafletMap
                            :center="[report.latitude, report.longitude]"
                            :zoom="11"
                            height="260px"
                            :markers="[
                                {
                                    id: report.id,
                                    lat: report.latitude,
                                    lng: report.longitude,
                                    title: report.title,
                                    colour:
                                        report.severity === 'high'
                                            ? '#B91C1C'
                                            : report.severity === 'medium'
                                              ? '#D97706'
                                              : '#15803D',
                                },
                            ]"
                        />
                    </CardContent>
                </Card>

                <Button v-if="canDelete" variant="destructive" @click="remove">
                    <Trash2 class="size-4" /> Delete this pending report
                </Button>
            </div>
        </div>
    </div>
</template>
