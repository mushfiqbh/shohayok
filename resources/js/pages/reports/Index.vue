<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Megaphone, MapPin, Search } from '@lucide/vue';
import { ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import LeafletMap, { type MapMarker } from '@/components/LeafletMap.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import Pill from '@/components/Pill.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';

type ReportItem = {
    id: number;
    title: string;
    description: string;
    severity: string;
    district: string;
    image_url: string | null;
    status: string;
    created_at: string;
    user: { name: string } | null;
};

type Paginated = {
    data: ReportItem[];
    links: { url: string | null; label: string; active: boolean }[];
    from: number | null;
    to: number | null;
    total: number;
};

const props = defineProps<{
    reports: Paginated;
    markers: MapMarker[];
    scope: 'public' | 'mine';
    filters: { severity: string; district: string; search: string };
    severities: { value: string; colour: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Disaster map', href: '/reports' }],
    },
});

const severity = ref(props.filters.severity);
const district = ref(props.filters.district);
const search = ref(props.filters.search);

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

function apply(): void {
    router.get(
        '/reports',
        {
            scope: props.scope,
            severity: severity.value || undefined,
            district: district.value || undefined,
            search: search.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <Head title="Disaster map" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Disaster reports & map"
            description="Verified reports are pinned by severity. Pending reports are visible only to their author and admins."
        >
            <Link href="/reports/create">
                <Button><Megaphone class="size-4" /> Report a disaster</Button>
            </Link>
        </PageHeader>

        <div class="flex gap-2 border-b">
            <Link
                href="/reports"
                class="-mb-px border-b-2 px-3 py-2 text-sm font-medium"
                :class="
                    scope === 'public'
                        ? 'border-primary text-primary'
                        : 'border-transparent text-muted-foreground'
                "
            >
                Public map
            </Link>
            <Link
                href="/reports?scope=mine"
                class="-mb-px border-b-2 px-3 py-2 text-sm font-medium"
                :class="
                    scope === 'mine'
                        ? 'border-primary text-primary'
                        : 'border-transparent text-muted-foreground'
                "
            >
                My reports
            </Link>
        </div>

        <div v-if="scope === 'public'" class="grid gap-3">
            <LeafletMap :markers="markers" :zoom="7" height="440px" />
            <div class="flex flex-wrap items-center gap-3 text-sm">
                <span class="text-muted-foreground">Severity:</span>
                <Pill label="Low" tone="green" />
                <Pill label="Medium" tone="amber" />
                <Pill label="High" tone="red" />
                <span class="ml-auto text-muted-foreground"
                    >{{ markers.length }} verified pins</span
                >
            </div>
        </div>

        <form class="flex flex-wrap items-end gap-3" @submit.prevent="apply">
            <div class="grid gap-1">
                <label class="text-sm font-medium" for="search">Search</label>
                <Input
                    id="search"
                    v-model="search"
                    placeholder="Title keyword"
                    class="w-56"
                />
            </div>
            <div class="grid gap-1">
                <label class="text-sm font-medium" for="severity"
                    >Severity</label
                >
                <select
                    id="severity"
                    v-model="severity"
                    class="h-9 rounded-md border bg-transparent px-3 text-sm"
                >
                    <option value="">All</option>
                    <option
                        v-for="s in severities"
                        :key="s.value"
                        :value="s.value"
                    >
                        {{ s.value }}
                    </option>
                </select>
            </div>
            <div class="grid gap-1">
                <label class="text-sm font-medium" for="district"
                    >District</label
                >
                <Input
                    id="district"
                    v-model="district"
                    placeholder="e.g. Sylhet"
                    class="w-44"
                />
            </div>
            <Button type="submit" variant="outline"
                ><Search class="size-4" /> Filter</Button
            >
        </form>

        <EmptyState
            v-if="reports.data.length === 0"
            :title="
                scope === 'mine'
                    ? 'You have no reports yet'
                    : 'No verified reports match these filters'
            "
            description="Reports appear here after an admin approves them."
            image="/images/disaster/landslide.svg"
        />

        <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <Card v-for="r in reports.data" :key="r.id" class="overflow-hidden">
                <img
                    v-if="r.image_url"
                    :src="r.image_url"
                    :alt="r.title"
                    class="h-40 w-full object-cover"
                />
                <div
                    v-else
                    class="flex h-40 items-center justify-center bg-muted text-muted-foreground"
                >
                    <MapPin class="size-8" />
                </div>
                <CardContent class="flex flex-col gap-3 p-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <Pill
                            :label="r.severity"
                            :tone="severityTone[r.severity]"
                        />
                        <Pill
                            v-if="scope === 'mine'"
                            :label="r.status"
                            :tone="statusTone[r.status]"
                        />
                        <span class="text-xs text-muted-foreground"
                            >{{ r.district }} · {{ r.created_at }}</span
                        >
                    </div>
                    <Link
                        :href="`/reports/${r.id}`"
                        class="font-semibold hover:underline"
                        >{{ r.title }}</Link
                    >
                    <p class="line-clamp-2 text-sm text-muted-foreground">
                        {{ r.description }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Reported by {{ r.user?.name }}
                    </p>
                </CardContent>
            </Card>
        </div>

        <Pager
            :links="reports.links"
            :from="reports.from"
            :to="reports.to"
            :total="reports.total"
        />
    </div>
</template>
