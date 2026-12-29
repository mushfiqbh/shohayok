<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Eye, EyeOff, Search } from '@lucide/vue';
import { ref } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import Pill from '@/components/Pill.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type Donor = {
    id: number;
    name: string;
    phone: string;
    blood_group: string;
    division: string;
    district: string;
    last_donated_at: string | null;
    eligible: boolean;
    is_available: boolean;
};

const props = defineProps<{
    donors: {
        data: Donor[];
        links: { url: string | null; label: string; active: boolean }[];
        from: number | null;
        to: number | null;
        total: number;
    };
    filters: { blood_group: string; district: string; search: string };
    bloodGroups: string[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Donors', href: '/admin/donors' }],
    },
});

const bloodGroup = ref(props.filters.blood_group);
const district = ref(props.filters.district);
const search = ref(props.filters.search);

function apply(): void {
    router.get(
        '/admin/donors',
        {
            blood_group: bloodGroup.value || undefined,
            district: district.value || undefined,
            search: search.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function toggle(id: number): void {
    router.patch(`/admin/donors/${id}/toggle`, {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Donors" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Blood donors"
            description="Every registered donor. Hide a donor from searches if their details are wrong or they ask to be removed."
        />

        <form class="flex flex-wrap items-end gap-3" @submit.prevent="apply">
            <div class="grid gap-1">
                <label class="text-sm font-medium" for="s">Name or phone</label>
                <Input id="s" v-model="search" class="w-56" />
            </div>
            <div class="grid gap-1">
                <label class="text-sm font-medium" for="g">Blood group</label>
                <select
                    id="g"
                    v-model="bloodGroup"
                    class="h-9 rounded-md border bg-transparent px-3 text-sm"
                >
                    <option value="">Any</option>
                    <option v-for="g in bloodGroups" :key="g" :value="g">
                        {{ g }}
                    </option>
                </select>
            </div>
            <div class="grid gap-1">
                <label class="text-sm font-medium" for="d">District</label>
                <Input id="d" v-model="district" class="w-44" />
            </div>
            <Button type="submit" variant="outline"
                ><Search class="size-4" /> Search</Button
            >
        </form>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted/50 text-muted-foreground">
                    <tr>
                        <th class="px-4 py-2 font-medium">Name</th>
                        <th class="px-4 py-2 font-medium">Blood</th>
                        <th class="px-4 py-2 font-medium">Phone</th>
                        <th class="px-4 py-2 font-medium">Location</th>
                        <th class="px-4 py-2 font-medium">Last donation</th>
                        <th class="px-4 py-2 font-medium">Listing</th>
                        <th class="px-4 py-2 font-medium">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="d in donors.data" :key="d.id" class="border-t">
                        <td class="px-4 py-2 font-medium">{{ d.name }}</td>
                        <td class="px-4 py-2">
                            <Pill :label="d.blood_group" tone="red" />
                        </td>
                        <td class="px-4 py-2">{{ d.phone }}</td>
                        <td class="px-4 py-2">
                            {{ d.district }}, {{ d.division }}
                        </td>
                        <td class="px-4 py-2">
                            {{ d.last_donated_at ?? 'Never recorded'
                            }}<span
                                v-if="d.eligible"
                                class="text-xs text-green-700"
                            >
                                · eligible</span
                            >
                        </td>
                        <td class="px-4 py-2">
                            <Pill
                                :label="d.is_available ? 'visible' : 'hidden'"
                                :tone="d.is_available ? 'green' : 'slate'"
                            />
                        </td>
                        <td class="px-4 py-2">
                            <Button
                                variant="ghost"
                                size="sm"
                                @click="toggle(d.id)"
                            >
                                <EyeOff v-if="d.is_available" class="size-4" />
                                <Eye v-else class="size-4" />
                                {{ d.is_available ? 'Hide' : 'Show' }}
                            </Button>
                        </td>
                    </tr>
                    <tr v-if="donors.data.length === 0">
                        <td
                            colspan="7"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            No donors match these filters.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pager
            :links="donors.links"
            :from="donors.from"
            :to="donors.to"
            :total="donors.total"
        />
    </div>
</template>
