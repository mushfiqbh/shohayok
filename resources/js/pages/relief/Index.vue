<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Package, Plus, Search } from '@lucide/vue';
import { ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pill from '@/components/Pill.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';

type Offer = {
    id: number;
    category: string;
    title: string;
    quantity: string;
    district: string;
    upazila: string | null;
    contact_phone: string;
    notes: string | null;
    provider: string;
    is_mine: boolean;
};

type Need = {
    id: number;
    category: string;
    title: string;
    quantity: string;
    district: string;
    upazila: string | null;
    urgency: string;
    contact_phone: string;
    notes: string | null;
    requester: string;
    is_mine: boolean;
};

type Match = {
    need_id: number;
    need_title: string;
    district: string;
    offers: { id: number; title: string; quantity: string }[];
};

const props = defineProps<{
    offers: Offer[];
    needs: Need[];
    matches: Match[];
    filters: { category: string; district: string };
    categories: { value: string; label: string }[];
    isAdmin: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Relief tracker', href: '/relief' }],
    },
});

const tab = ref<'offers' | 'needs' | 'matches'>('offers');
const category = ref(props.filters.category);
const district = ref(props.filters.district);

const categoryIcon: Record<string, string> = {
    food: '🍚',
    water: '💧',
    medicine: '💊',
    clothing: '👕',
};

function apply(): void {
    router.get(
        '/relief',
        {
            category: category.value || undefined,
            district: district.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <Head title="Relief tracker" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Relief tracker"
            description="Who is giving food, water, medicine and clothing, and where help is needed. Matching offers are suggested for each need."
        >
            <Link href="/relief/create?type=offer"
                ><Button variant="outline"
                    ><Plus class="size-4" /> Offer relief</Button
                ></Link
            >
            <Link href="/relief/create?type=need"
                ><Button><Package class="size-4" /> Post a need</Button></Link
            >
        </PageHeader>

        <form class="flex flex-wrap items-end gap-3" @submit.prevent="apply">
            <div class="grid gap-1">
                <label class="text-sm font-medium" for="cat">Category</label>
                <select
                    id="cat"
                    v-model="category"
                    class="h-9 rounded-md border bg-transparent px-3 text-sm"
                >
                    <option value="">All</option>
                    <option
                        v-for="c in categories"
                        :key="c.value"
                        :value="c.value"
                    >
                        {{ c.label }}
                    </option>
                </select>
            </div>
            <div class="grid gap-1">
                <label class="text-sm font-medium" for="rd">District</label>
                <Input
                    id="rd"
                    v-model="district"
                    placeholder="e.g. Sylhet"
                    class="w-48"
                />
            </div>
            <Button type="submit" variant="outline"
                ><Search class="size-4" /> Filter</Button
            >
        </form>

        <div class="flex gap-2 border-b">
            <button
                v-for="t in ['offers', 'needs', 'matches'] as const"
                :key="t"
                type="button"
                class="-mb-px border-b-2 px-3 py-2 text-sm font-medium capitalize"
                :class="
                    tab === t
                        ? 'border-primary text-primary'
                        : 'border-transparent text-muted-foreground'
                "
                @click="tab = t"
            >
                {{ t }} ({{
                    t === 'offers'
                        ? offers.length
                        : t === 'needs'
                          ? needs.length
                          : matches.length
                }})
            </button>
        </div>

        <template v-if="tab === 'offers'">
            <EmptyState
                v-if="offers.length === 0"
                title="No relief offers match these filters"
                image="/images/modules/relief.svg"
            />
            <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <Card v-for="o in offers" :key="o.id">
                    <CardContent class="grid gap-2 p-5">
                        <div class="flex items-center justify-between">
                            <span class="text-2xl" aria-hidden="true">{{
                                categoryIcon[o.category]
                            }}</span>
                            <Pill :label="o.category" tone="blue" />
                        </div>
                        <p class="font-semibold">{{ o.title }}</p>
                        <p class="text-sm">
                            {{ o.quantity }} ·
                            {{
                                [o.upazila, o.district]
                                    .filter(Boolean)
                                    .join(', ')
                            }}
                        </p>
                        <p v-if="o.notes" class="text-sm text-muted-foreground">
                            {{ o.notes }}
                        </p>
                        <div
                            class="mt-2 flex flex-wrap items-center gap-2 text-sm"
                        >
                            <a
                                :href="`tel:${o.contact_phone}`"
                                class="rounded-md border px-3 py-1.5 hover:bg-muted"
                                >Call {{ o.contact_phone }}</a
                            >
                            <Button
                                v-if="o.is_mine || isAdmin"
                                variant="ghost"
                                size="sm"
                                @click="
                                    router.patch(`/relief/offers/${o.id}/close`)
                                "
                                >Close offer</Button
                            >
                        </div>
                    </CardContent>
                </Card>
            </div>
        </template>

        <template v-if="tab === 'needs'">
            <EmptyState
                v-if="needs.length === 0"
                title="No open needs match these filters"
                image="/images/modules/relief.svg"
            />
            <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <Card
                    v-for="n in needs"
                    :key="n.id"
                    :class="n.urgency === 'urgent' ? 'border-red-300' : ''"
                >
                    <CardContent class="grid gap-2 p-5">
                        <div class="flex items-center justify-between">
                            <span class="text-2xl" aria-hidden="true">{{
                                categoryIcon[n.category]
                            }}</span>
                            <div class="flex gap-2">
                                <Pill
                                    v-if="n.urgency === 'urgent'"
                                    label="urgent"
                                    tone="red"
                                />
                                <Pill :label="n.category" tone="blue" />
                            </div>
                        </div>
                        <p class="font-semibold">{{ n.title }}</p>
                        <p class="text-sm">
                            Needs {{ n.quantity }} ·
                            {{
                                [n.upazila, n.district]
                                    .filter(Boolean)
                                    .join(', ')
                            }}
                        </p>
                        <p v-if="n.notes" class="text-sm text-muted-foreground">
                            {{ n.notes }}
                        </p>
                        <div
                            class="mt-2 flex flex-wrap items-center gap-2 text-sm"
                        >
                            <a
                                :href="`tel:${n.contact_phone}`"
                                class="rounded-md border px-3 py-1.5 hover:bg-muted"
                                >Call {{ n.contact_phone }}</a
                            >
                            <Button
                                v-if="n.is_mine || isAdmin"
                                variant="outline"
                                size="sm"
                                @click="
                                    router.patch(`/relief/needs/${n.id}/fulfil`)
                                "
                                >Mark fulfilled</Button
                            >
                        </div>
                    </CardContent>
                </Card>
            </div>
        </template>

        <template v-if="tab === 'matches'">
            <EmptyState
                v-if="matches.length === 0"
                title="No matches yet"
                description="A match appears when an open need and an available offer share the same category and district."
                image="/images/modules/relief.svg"
            />
            <div v-else class="grid gap-3">
                <Card v-for="m in matches" :key="m.need_id">
                    <CardContent class="grid gap-2 p-5">
                        <p class="font-semibold">
                            Need: {{ m.need_title }}
                            <span
                                class="text-sm font-normal text-muted-foreground"
                                >({{ m.district }})</span
                            >
                        </p>
                        <ul class="list-disc pl-5 text-sm">
                            <li v-for="o in m.offers" :key="o.id">
                                Offer: {{ o.title }} · {{ o.quantity }}
                            </li>
                        </ul>
                    </CardContent>
                </Card>
            </div>
        </template>
    </div>
</template>
