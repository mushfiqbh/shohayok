<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Droplet, Phone, Search } from '@lucide/vue';
import { ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import Pill from '@/components/Pill.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';

type Donor = {
    id: number;
    name: string;
    phone: string;
    blood_group: string;
    division: string;
    district: string;
    upazila: string | null;
    is_available: boolean;
    eligible: boolean;
    last_donated_at: string | null;
};

const props = defineProps<{
    donors: {
        data: Donor[];
        links: { url: string | null; label: string; active: boolean }[];
        from: number | null;
        to: number | null;
        total: number;
    };
    filters: { blood_group: string; district: string; available: boolean };
    myDonorId: number | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Blood donors', href: '/blood/donors' }],
    },
});

const groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
const bloodGroup = ref(props.filters.blood_group);
const district = ref(props.filters.district);
const availableOnly = ref(props.filters.available);

function apply(): void {
    router.get(
        '/blood/donors',
        {
            blood_group: bloodGroup.value || undefined,
            district: district.value || undefined,
            available: availableOnly.value ? 1 : undefined,
        },
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <Head title="Blood donors" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Blood donor network"
            description="Find donors by blood group and district. Phone numbers are shared only with signed-in users."
        >
            <Link v-if="myDonorId === null" href="/blood/donor">
                <Button><Droplet class="size-4" /> Register as donor</Button>
            </Link>
            <Link v-else href="/blood/donor">
                <Button variant="outline">Edit my donor profile</Button>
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
                <label class="text-sm font-medium" for="dist">District</label>
                <Input
                    id="dist"
                    v-model="district"
                    placeholder="e.g. Dhaka"
                    class="w-48"
                />
            </div>
            <label class="flex items-center gap-2 pb-2 text-sm">
                <input v-model="availableOnly" type="checkbox" class="size-4" />
                Available only
            </label>
            <Button type="submit" variant="outline"
                ><Search class="size-4" /> Search</Button
            >
        </form>

        <EmptyState
            v-if="donors.data.length === 0"
            title="No donors match this search"
            description="Try another blood group or district, or register yourself as a donor."
            image="/images/modules/blood.svg"
        />

        <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <Card v-for="d in donors.data" :key="d.id">
                <CardContent class="flex flex-col gap-3 p-5">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span
                                class="flex size-12 items-center justify-center rounded-full bg-red-600 text-sm font-bold text-white"
                                >{{ d.blood_group }}</span
                            >
                            <div>
                                <p class="font-semibold">{{ d.name }}</p>
                                <p class="text-xs text-muted-foreground">
                                    {{
                                        [d.upazila, d.district]
                                            .filter(Boolean)
                                            .join(', ')
                                    }}
                                </p>
                            </div>
                        </div>
                        <Pill
                            :label="d.is_available ? 'available' : 'hidden'"
                            :tone="d.is_available ? 'green' : 'slate'"
                        />
                    </div>
                    <p class="text-sm text-muted-foreground">
                        {{
                            d.eligible
                                ? 'Eligible to donate now'
                                : 'Recently donated'
                        }}
                        <span v-if="d.last_donated_at">
                            · last donated {{ d.last_donated_at }}</span
                        >
                    </p>
                    <a
                        :href="`tel:${d.phone}`"
                        class="inline-flex w-fit items-center gap-2 rounded-md border px-3 py-2 text-sm font-medium hover:bg-muted"
                    >
                        <Phone class="size-4" /> {{ d.phone }}
                    </a>
                </CardContent>
            </Card>
        </div>

        <Pager
            :links="donors.links"
            :from="donors.from"
            :to="donors.to"
            :total="donors.total"
        />
    </div>
</template>
