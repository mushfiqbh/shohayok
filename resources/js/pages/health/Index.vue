<script setup lang="ts">
import { Form, Head, router, usePage } from '@inertiajs/vue3';
import {
    Bone,
    Droplet,
    Flame,
    Hospital,
    LocateFixed,
    Phone,
    Siren,
    Sun,
    Wind,
    Waves,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import LeafletMap, { type MapMarker } from '@/components/LeafletMap.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pill from '@/components/Pill.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';

type Guide = { slug: string; title: string; icon: string; steps: string[] };
type Hospital = {
    id: number;
    name: string;
    type: string;
    phone: string | null;
    district: string;
    address: string;
    lat: number;
    lng: number;
    has_emergency: boolean;
    distance_km: number | null;
};

const props = defineProps<{
    guides: Guide[];
    hospitals: Hospital[];
    filters: { district: string; type: string; emergency: boolean };
    types: { value: string; label: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Health & hospitals', href: '/health' }],
    },
});

const page = usePage();
const isAdmin = computed(
    () => (page.props.auth.user as { role: string }).role === 'admin',
);
const locations = page.props.locations as Record<string, string[]>;

const icons: Record<string, typeof Droplet> = {
    Droplet,
    Flame,
    Wind,
    Bone,
    Waves,
    Sun,
};
const open = ref<string>(props.guides[0]?.slug ?? '');
const district = ref(props.filters.district);
const type = ref(props.filters.type);
const emergencyOnly = ref(props.filters.emergency);
const geoMessage = ref('');

const markers = computed<MapMarker[]>(() =>
    props.hospitals.map((h) => ({
        id: h.id,
        lat: h.lat,
        lng: h.lng,
        title: h.name,
        colour: '#0F766E',
        subtitle: [h.address, h.phone].filter(Boolean).join(' · '),
    })),
);

function search(lat?: number, lng?: number): void {
    router.get(
        '/health',
        {
            district: district.value || undefined,
            type: type.value || undefined,
            emergency: emergencyOnly.value ? 1 : undefined,
            lat,
            lng,
        },
        { preserveState: true, replace: true },
    );
}

function nearMe(): void {
    if (!navigator.geolocation) {
        geoMessage.value = 'Location is not supported by this browser.';

        return;
    }

    navigator.geolocation.getCurrentPosition(
        (pos) =>
            search(
                Number(pos.coords.latitude.toFixed(5)),
                Number(pos.coords.longitude.toFixed(5)),
            ),
        () =>
            (geoMessage.value =
                'Location permission denied. Filter by district instead.'),
    );
}
</script>

<template>
    <Head title="Health & hospitals" />

    <div class="flex flex-1 flex-col gap-8 p-4">
        <PageHeader
            title="Emergency health info"
            description="Basic first-aid steps and hospitals near you. This is general guidance, not a replacement for medical care."
        >
            <Pill label="Emergency: 999" tone="red" />
        </PageHeader>

        <section class="grid gap-4 lg:grid-cols-2">
            <h2 class="text-lg font-semibold lg:col-span-2">
                First-aid guides
            </h2>
            <Card v-for="g in guides" :key="g.slug">
                <CardHeader class="pb-2">
                    <button
                        type="button"
                        class="flex w-full items-center justify-between text-left"
                        @click="open = open === g.slug ? '' : g.slug"
                    >
                        <CardTitle class="flex items-center gap-2 text-base">
                            <component
                                :is="icons[g.icon] ?? Siren"
                                class="size-5 text-primary"
                            />
                            {{ g.title }}
                        </CardTitle>
                        <span class="text-sm text-muted-foreground">{{
                            open === g.slug ? 'Hide' : 'Show steps'
                        }}</span>
                    </button>
                </CardHeader>
                <CardContent v-if="open === g.slug">
                    <ol class="list-decimal space-y-2 pl-5 text-sm">
                        <li v-for="(step, i) in g.steps" :key="i">
                            {{ step }}
                        </li>
                    </ol>
                </CardContent>
            </Card>
        </section>

        <section class="grid gap-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="flex items-center gap-2 text-lg font-semibold">
                    <Hospital class="size-5 text-primary" /> Hospitals & clinics
                </h2>
                <div class="flex flex-wrap items-center gap-2">
                    <Button variant="outline" size="sm" @click="nearMe"
                        ><LocateFixed class="size-4" /> Sort by my
                        location</Button
                    >
                    <span
                        v-if="geoMessage"
                        class="text-xs text-muted-foreground"
                        >{{ geoMessage }}</span
                    >
                </div>
            </div>

            <form
                class="flex flex-wrap items-end gap-3"
                @submit.prevent="search()"
            >
                <div class="grid gap-1">
                    <label class="text-sm font-medium" for="hd">District</label>
                    <Input
                        id="hd"
                        v-model="district"
                        placeholder="e.g. Khulna"
                        class="w-48"
                    />
                </div>
                <div class="grid gap-1">
                    <label class="text-sm font-medium" for="ht">Type</label>
                    <select
                        id="ht"
                        v-model="type"
                        class="h-9 rounded-md border bg-transparent px-3 text-sm"
                    >
                        <option value="">All</option>
                        <option
                            v-for="t in types"
                            :key="t.value"
                            :value="t.value"
                        >
                            {{ t.label }}
                        </option>
                    </select>
                </div>
                <label class="flex items-center gap-2 pb-2 text-sm">
                    <input
                        v-model="emergencyOnly"
                        type="checkbox"
                        class="size-4"
                    />
                    Emergency care only
                </label>
                <Button type="submit" variant="outline">Apply filters</Button>
            </form>

            <LeafletMap :markers="markers" :zoom="7" height="380px" />

            <div class="grid gap-3 md:grid-cols-2">
                <Card v-for="h in hospitals" :key="h.id">
                    <CardContent class="grid gap-2 p-5">
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <p class="font-semibold">{{ h.name }}</p>
                            <div class="flex gap-2">
                                <Pill
                                    v-if="h.has_emergency"
                                    label="emergency"
                                    tone="red"
                                />
                                <Pill :label="h.type" tone="blue" />
                            </div>
                        </div>
                        <p class="text-sm text-muted-foreground">
                            {{ h.address }} · {{ h.district }}
                        </p>
                        <p
                            v-if="h.distance_km !== null"
                            class="text-sm font-medium"
                        >
                            {{ h.distance_km }} km away
                        </p>
                        <a
                            v-if="h.phone"
                            :href="`tel:${h.phone}`"
                            class="inline-flex w-fit items-center gap-2 rounded-md border px-3 py-1.5 text-sm hover:bg-muted"
                        >
                            <Phone class="size-4" /> {{ h.phone }}
                        </a>
                    </CardContent>
                </Card>
            </div>

            <Card v-if="isAdmin">
                <CardHeader>
                    <CardTitle>Add a hospital or clinic (admin)</CardTitle>
                </CardHeader>
                <CardContent>
                    <Form
                        action="/admin/hospitals"
                        method="post"
                        class="grid gap-4 sm:grid-cols-2"
                        v-slot="{ errors, processing }"
                    >
                        <Input name="name" placeholder="Name" required />
                        <select
                            name="type"
                            class="h-9 rounded-md border bg-transparent px-3 text-sm"
                        >
                            <option value="hospital">Hospital</option>
                            <option value="clinic">Clinic</option>
                        </select>
                        <select
                            name="division"
                            required
                            class="h-9 rounded-md border bg-transparent px-3 text-sm"
                        >
                            <option
                                v-for="(_, d) in locations"
                                :key="d"
                                :value="d"
                            >
                                {{ d }}
                            </option>
                        </select>
                        <Input
                            name="district"
                            placeholder="District"
                            required
                        />
                        <Input name="address" placeholder="Address" required />
                        <Input name="phone" placeholder="Phone (optional)" />
                        <Input
                            name="latitude"
                            type="number"
                            step="0.0000001"
                            placeholder="Latitude"
                            required
                        />
                        <Input
                            name="longitude"
                            type="number"
                            step="0.0000001"
                            placeholder="Longitude"
                            required
                        />
                        <label class="flex items-center gap-2 text-sm"
                            ><input
                                type="checkbox"
                                name="has_emergency"
                                value="1"
                                class="size-4"
                            />
                            Has emergency care</label
                        >
                        <div class="sm:col-span-2">
                            <p
                                v-if="Object.keys(errors).length"
                                class="mb-2 text-sm text-red-600"
                            >
                                {{ Object.values(errors)[0] }}
                            </p>
                            <Button type="submit" :disabled="processing"
                                >Add hospital</Button
                            >
                        </div>
                    </Form>
                </CardContent>
            </Card>
        </section>
    </div>
</template>
