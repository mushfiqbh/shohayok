<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Phone, Plus, Search } from '@lucide/vue';
import { ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import Pill from '@/components/Pill.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';

type RequestItem = {
    id: number;
    patient_name: string;
    blood_group: string;
    units: number;
    division: string;
    district: string;
    upazila: string | null;
    hospital: string;
    contact_phone: string;
    needed_by: string;
    urgency: string;
    status: string;
    notes: string | null;
    requester: string;
    is_mine: boolean;
};

const props = defineProps<{
    requests: {
        data: RequestItem[];
        links: { url: string | null; label: string; active: boolean }[];
        from: number | null;
        to: number | null;
        total: number;
    };
    filters: {
        blood_group: string;
        district: string;
        urgency: string;
        status: string;
    };
    isAdmin: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Blood requests', href: '/blood/requests' }],
    },
});

const groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
const bloodGroup = ref(props.filters.blood_group);
const district = ref(props.filters.district);
const urgency = ref(props.filters.urgency);

function apply(): void {
    router.get(
        '/blood/requests',
        {
            blood_group: bloodGroup.value || undefined,
            district: district.value || undefined,
            urgency: urgency.value || undefined,
            status: props.filters.status || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function setStatus(id: number, status: string): void {
    router.patch(`/blood/requests/${id}`, { status }, { preserveScroll: true });
}
</script>

<template>
    <Head title="Blood requests" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Blood requests"
            :description="
                isAdmin
                    ? 'All requests, including fulfilled and cancelled.'
                    : 'Open requests that need blood now. Matching donors are notified automatically.'
            "
        >
            <Link href="/blood/requests/create">
                <Button><Plus class="size-4" /> Post a request</Button>
            </Link>
        </PageHeader>

        <form class="flex flex-wrap items-end gap-3" @submit.prevent="apply">
            <div class="grid gap-1">
                <label class="text-sm font-medium" for="bg">Blood group</label>
                <select
                    id="bg"
                    v-model="bloodGroup"
                    class="h-9 rounded-md border bg-transparent px-3 text-sm"
                >
                    <option value="">Any</option>
                    <option v-for="g in groups" :key="g" :value="g">
                        {{ g }}
                    </option>
                </select>
            </div>
            <div class="grid gap-1">
                <label class="text-sm font-medium" for="urg">Urgency</label>
                <select
                    id="urg"
                    v-model="urgency"
                    class="h-9 rounded-md border bg-transparent px-3 text-sm"
                >
                    <option value="">Any</option>
                    <option value="urgent">Urgent</option>
                    <option value="normal">Normal</option>
                </select>
            </div>
            <div class="grid gap-1">
                <label class="text-sm font-medium" for="dist">District</label>
                <Input
                    id="dist"
                    v-model="district"
                    placeholder="e.g. Sylhet"
                    class="w-48"
                />
            </div>
            <Button type="submit" variant="outline"
                ><Search class="size-4" /> Filter</Button
            >
        </form>

        <EmptyState
            v-if="requests.data.length === 0"
            title="No requests match these filters"
            image="/images/modules/blood.svg"
        />

        <div v-else class="grid gap-4 lg:grid-cols-2">
            <Card
                v-for="r in requests.data"
                :key="r.id"
                :class="r.urgency === 'urgent' ? 'border-red-300' : ''"
            >
                <CardContent class="grid gap-3 p-5">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <div class="flex items-center gap-2">
                            <span
                                class="rounded-md bg-red-600 px-2.5 py-1 text-sm font-bold text-white"
                                >{{ r.blood_group }}</span
                            >
                            <span class="font-semibold"
                                >{{ r.units }} unit(s) for
                                {{ r.patient_name }}</span
                            >
                        </div>
                        <div class="flex gap-2">
                            <Pill
                                v-if="r.urgency === 'urgent'"
                                label="urgent"
                                tone="red"
                            />
                            <Pill
                                :label="r.status"
                                :tone="r.status === 'open' ? 'green' : 'slate'"
                            />
                        </div>
                    </div>
                    <p class="text-sm">
                        {{ r.hospital }},
                        {{ [r.upazila, r.district].filter(Boolean).join(', ') }}
                    </p>
                    <p class="text-sm text-muted-foreground">
                        Needed by {{ r.needed_by }} · Posted by
                        {{ r.requester }}
                    </p>
                    <p v-if="r.notes" class="text-sm">{{ r.notes }}</p>

                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            :href="`tel:${r.contact_phone}`"
                            class="inline-flex items-center gap-2 rounded-md border px-3 py-2 text-sm font-medium hover:bg-muted"
                        >
                            <Phone class="size-4" /> {{ r.contact_phone }}
                        </a>
                        <template
                            v-if="r.status === 'open' && (r.is_mine || isAdmin)"
                        >
                            <Button
                                variant="outline"
                                size="sm"
                                @click="setStatus(r.id, 'fulfilled')"
                                >Mark fulfilled</Button
                            >
                            <Button
                                variant="ghost"
                                size="sm"
                                @click="setStatus(r.id, 'cancelled')"
                                >Cancel</Button
                            >
                        </template>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Pager
            :links="requests.links"
            :from="requests.from"
            :to="requests.to"
            :total="requests.total"
        />
    </div>
</template>
