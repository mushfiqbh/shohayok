<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Droplet,
    HeartPulse,
    Map,
    Megaphone,
    Siren,
    UserCheck,
} from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pill from '@/components/Pill.vue';
import StatCard from '@/components/StatCard.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

type RecentReport = {
    id: number;
    title: string;
    severity: string;
    status: string;
    district: string;
    created_at: string;
};

defineProps<{
    stats: {
        my_reports: number;
        approved_reports: number;
        my_requests: number;
        open_requests: number;
        donor_registered: boolean;
        volunteer_status: string;
    };
    recentReports: RecentReport[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: '/dashboard' }],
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
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Your dashboard"
            description="Report incidents, find donors and check the status of everything you have submitted."
        >
            <Link href="/reports/create">
                <Button><Megaphone class="size-4" /> Report a disaster</Button>
            </Link>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
                label="My reports"
                :value="stats.my_reports"
                :hint="`${stats.approved_reports} published`"
                :icon="Siren"
                tone="red"
            />
            <StatCard
                label="Open blood requests"
                :value="stats.open_requests"
                hint="Across all districts"
                :icon="HeartPulse"
                tone="amber"
            />
            <StatCard
                label="Donor status"
                :value="
                    stats.donor_registered ? 'Registered' : 'Not registered'
                "
                hint="Help save a life"
                :icon="Droplet"
                tone="green"
            />
            <StatCard
                label="Volunteer application"
                :value="
                    stats.volunteer_status === 'none'
                        ? 'Not applied'
                        : stats.volunteer_status
                "
                :icon="UserCheck"
                tone="blue"
            />
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <Card class="lg:col-span-2">
                <CardHeader>
                    <CardTitle>Quick actions</CardTitle>
                    <CardDescription
                        >The most used pages for you</CardDescription
                    >
                </CardHeader>
                <CardContent class="grid gap-3 sm:grid-cols-2">
                    <Link
                        href="/reports"
                        class="flex items-center gap-3 rounded-lg border p-4 hover:bg-muted"
                    >
                        <Map class="size-5 text-primary" /> <span
                            >View the disaster map</span
                        >
                    </Link>
                    <Link
                        href="/blood/requests/create"
                        class="flex items-center gap-3 rounded-lg border p-4 hover:bg-muted"
                    >
                        <HeartPulse class="size-5 text-primary" /> <span
                            >Post a blood request</span
                        >
                    </Link>
                    <Link
                        href="/blood/donor"
                        class="flex items-center gap-3 rounded-lg border p-4 hover:bg-muted"
                    >
                        <Droplet class="size-5 text-primary" /> <span>{{
                            stats.donor_registered
                                ? 'Update donor profile'
                                : 'Register as a donor'
                        }}</span>
                    </Link>
                    <Link
                        href="/volunteer/apply"
                        class="flex items-center gap-3 rounded-lg border p-4 hover:bg-muted"
                    >
                        <UserCheck class="size-5 text-primary" /> <span
                            >Volunteer application</span
                        >
                    </Link>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Emergency</CardTitle>
                    <CardDescription
                        >Call 999 for immediate danger</CardDescription
                    >
                </CardHeader>
                <CardContent>
                    <p class="text-sm text-muted-foreground">
                        Use this platform to coordinate help. For
                        life-threatening situations, call 999 first.
                    </p>
                    <Link
                        href="/health"
                        class="mt-4 inline-block text-sm font-medium text-primary underline underline-offset-4"
                    >
                        Open first-aid guides
                    </Link>
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardHeader>
                <CardTitle>Your recent reports</CardTitle>
                <CardDescription
                    >Approved reports appear on the public map</CardDescription
                >
            </CardHeader>
            <CardContent>
                <EmptyState
                    v-if="recentReports.length === 0"
                    title="You have not reported anything yet"
                    description="If you see a disaster, report it with the location, details and a photo."
                    image="/images/disaster/flood.svg"
                >
                    <Link href="/reports/create"
                        ><Button>Report now</Button></Link
                    >
                </EmptyState>
                <ul v-else class="divide-y">
                    <li
                        v-for="r in recentReports"
                        :key="r.id"
                        class="flex flex-wrap items-center justify-between gap-3 py-3"
                    >
                        <Link
                            :href="`/reports/${r.id}`"
                            class="font-medium hover:underline"
                            >{{ r.title }}</Link
                        >
                        <div class="flex items-center gap-2">
                            <Pill
                                :label="r.severity"
                                :tone="severityTone[r.severity]"
                            />
                            <Pill
                                :label="r.status"
                                :tone="statusTone[r.status]"
                            />
                            <span class="text-xs text-muted-foreground">{{
                                r.created_at
                            }}</span>
                        </div>
                    </li>
                </ul>
            </CardContent>
        </Card>
    </div>
</template>
