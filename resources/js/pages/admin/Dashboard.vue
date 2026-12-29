<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Activity,
    Droplet,
    HeartPulse,
    ListTodo,
    ShieldCheck,
    Siren,
    UserCheck,
    Users,
} from '@lucide/vue';
import ChartPanel from '@/components/ChartPanel.vue';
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

type Stats = {
    users: number;
    reports: number;
    pending_reports: number;
    volunteers: number;
    pending_volunteers: number;
    donors: number;
    open_requests: number;
    open_tasks: number;
};

const props = defineProps<{
    stats: Stats;
    severity: Record<string, number>;
    districts: { district: string; total: number }[];
    timeline: { labels: string[]; values: number[] };
    bloodGroups: Record<string, number>;
    volunteerAvailability: Record<string, number>;
    recentReports: {
        id: number;
        title: string;
        severity: string;
        status: string;
        district: string;
        reporter: string;
        created_at: string;
    }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Admin dashboard', href: '/admin/dashboard' }],
    },
});

const severityOrder = ['low', 'medium', 'high'];
const severityLabels = severityOrder.map(
    (s) => s.charAt(0).toUpperCase() + s.slice(1),
);
const severityValues = severityOrder.map((s) => props.severity[s] ?? 0);

const bloodOrder = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
const availabilityLabels = Object.keys(props.volunteerAvailability).map((k) =>
    k.replace('_', ' '),
);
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
    <Head title="Admin dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Admin overview"
            description="Live counts and analytics across all modules."
        >
            <Link
                href="/admin/reports"
                class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
            >
                Review {{ stats.pending_reports }} pending report(s)
            </Link>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
                label="Users"
                :value="stats.users"
                :icon="Users"
                tone="slate"
            />
            <StatCard
                label="Disaster reports"
                :value="stats.reports"
                :hint="`${stats.pending_reports} awaiting approval`"
                :icon="Siren"
                tone="red"
            />
            <StatCard
                label="Active volunteers"
                :value="stats.volunteers"
                :hint="`${stats.pending_volunteers} applications pending`"
                :icon="UserCheck"
                tone="green"
            />
            <StatCard
                label="Blood donors"
                :value="stats.donors"
                :hint="`${stats.open_requests} open requests`"
                :icon="Droplet"
                tone="red"
            />
        </div>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-2">
            <StatCard
                label="Open tasks"
                :value="stats.open_tasks"
                :icon="ListTodo"
                tone="blue"
            />
            <StatCard
                label="Open blood requests"
                :value="stats.open_requests"
                :icon="HeartPulse"
                tone="amber"
            />
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle>Reports in the last 14 days</CardTitle>
                    <CardDescription
                        >All submitted reports, any status</CardDescription
                    >
                </CardHeader>
                <CardContent>
                    <ChartPanel
                        type="line"
                        :labels="timeline.labels"
                        :datasets="[
                            { label: 'Reports', data: timeline.values },
                        ]"
                        height="240px"
                    />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Severity mix</CardTitle>
                    <CardDescription
                        >Share of reports by severity</CardDescription
                    >
                </CardHeader>
                <CardContent>
                    <ChartPanel
                        type="doughnut"
                        :labels="severityLabels"
                        :datasets="[
                            {
                                label: 'Reports',
                                data: severityValues,
                                colors: ['#15803D', '#D97706', '#B91C1C'],
                            },
                        ]"
                        height="240px"
                    />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Approved reports by district</CardTitle>
                    <CardDescription
                        >Top 10 areas on the public map</CardDescription
                    >
                </CardHeader>
                <CardContent>
                    <ChartPanel
                        type="bar"
                        :labels="districts.map((d) => d.district)"
                        :datasets="[
                            {
                                label: 'Reports',
                                data: districts.map((d) => d.total),
                            },
                        ]"
                        height="260px"
                    />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Donors by blood group</CardTitle>
                    <CardDescription>Registered donor counts</CardDescription>
                </CardHeader>
                <CardContent>
                    <ChartPanel
                        type="bar"
                        :labels="bloodOrder"
                        :datasets="[
                            {
                                label: 'Donors',
                                data: bloodOrder.map(
                                    (g) => bloodGroups[g] ?? 0,
                                ),
                            },
                        ]"
                        height="260px"
                    />
                </CardContent>
            </Card>

            <Card v-if="availabilityLabels.length" class="lg:col-span-2">
                <CardHeader>
                    <CardTitle>Approved volunteers by availability</CardTitle>
                </CardHeader>
                <CardContent>
                    <ChartPanel
                        type="bar"
                        :labels="availabilityLabels"
                        :datasets="[
                            {
                                label: 'Volunteers',
                                data: Object.values(volunteerAvailability),
                            },
                        ]"
                        height="220px"
                    />
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardHeader>
                <CardTitle class="flex items-center gap-2"
                    ><Activity class="size-5" /> Latest reports</CardTitle
                >
            </CardHeader>
            <CardContent>
                <ul class="divide-y">
                    <li
                        v-for="r in recentReports"
                        :key="r.id"
                        class="flex flex-wrap items-center justify-between gap-3 py-3"
                    >
                        <div>
                            <Link
                                :href="`/reports/${r.id}`"
                                class="font-medium hover:underline"
                                >{{ r.title }}</Link
                            >
                            <p class="text-xs text-muted-foreground">
                                {{ r.reporter }} · {{ r.district }} ·
                                {{ r.created_at }}
                            </p>
                        </div>
                        <div class="flex gap-2">
                            <Pill
                                :label="r.severity"
                                :tone="severityTone[r.severity]"
                            />
                            <Pill
                                :label="r.status"
                                :tone="statusTone[r.status]"
                            />
                        </div>
                    </li>
                </ul>
            </CardContent>
        </Card>

        <div class="flex flex-wrap gap-3 text-sm">
            <Link
                href="/admin/volunteers"
                class="inline-flex items-center gap-2 rounded-md border px-3 py-2 hover:bg-muted"
                ><UserCheck class="size-4" /> Volunteer approvals</Link
            >
            <Link
                href="/admin/tasks"
                class="inline-flex items-center gap-2 rounded-md border px-3 py-2 hover:bg-muted"
                ><ListTodo class="size-4" /> Tasks</Link
            >
            <Link
                href="/admin/users"
                class="inline-flex items-center gap-2 rounded-md border px-3 py-2 hover:bg-muted"
                ><Users class="size-4" /> Users</Link
            >
            <Link
                href="/admin/donors"
                class="inline-flex items-center gap-2 rounded-md border px-3 py-2 hover:bg-muted"
                ><Droplet class="size-4" /> Donors</Link
            >
            <Link
                href="/admin/reports"
                class="inline-flex items-center gap-2 rounded-md border px-3 py-2 hover:bg-muted"
                ><ShieldCheck class="size-4" /> Report approvals</Link
            >
        </div>
    </div>
</template>
