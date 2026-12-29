<script setup lang="ts">
import { Form, Head, router, usePage } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import LocationFields from '@/components/LocationFields.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type DonorForm = {
    name: string;
    phone: string;
    blood_group: string;
    division: string;
    district: string;
    upazila: string | null;
    last_donated_at: string | null;
    is_available: boolean;
} | null;

const props = defineProps<{ donor: DonorForm }>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Donor profile', href: '/blood/donor' }],
    },
});

const page = usePage();
const locations = page.props.locations as Record<string, string[]>;
const bloodGroups = page.props.bloodGroups as string[];
const user = computed(
    () =>
        page.props.auth.user as {
            name: string;
            phone?: string | null;
            blood_group?: string | null;
            division?: string | null;
            district?: string | null;
            upazila?: string | null;
        },
);

const defaults = computed(
    () =>
        props.donor ?? {
            name: user.value.name,
            phone: user.value.phone ?? '',
            blood_group: user.value.blood_group ?? '',
            division: user.value.division ?? '',
            district: user.value.district ?? '',
            upazila: user.value.upazila ?? '',
            last_donated_at: null,
            is_available: true,
        },
);

function leave(): void {
    if (window.confirm('Remove yourself from the donor list?')) {
        router.delete('/blood/donor');
    }
}
</script>

<template>
    <Head title="Donor profile" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            :title="donor ? 'Your donor profile' : 'Register as a blood donor'"
            description="Donors are contacted when a request for their blood group is posted in their district. Donate at most once every 90 days."
        />

        <div class="grid gap-6 lg:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle>Donor details</CardTitle>
                </CardHeader>
                <CardContent>
                    <Form
                        action="/blood/donor"
                        method="put"
                        class="grid gap-5"
                        v-slot="{ errors, processing }"
                    >
                        <div class="grid gap-2">
                            <Label for="name">Full name</Label>
                            <Input
                                id="name"
                                name="name"
                                required
                                :default-value="defaults.name"
                            />
                            <InputError :message="errors.name" />
                        </div>

                        <div class="grid gap-2 sm:grid-cols-2 sm:gap-4">
                            <div class="grid gap-2">
                                <Label for="phone">Mobile number</Label>
                                <Input
                                    id="phone"
                                    name="phone"
                                    required
                                    :default-value="defaults.phone"
                                    placeholder="017XXXXXXXX"
                                />
                                <InputError :message="errors.phone" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="blood_group">Blood group</Label>
                                <select
                                    id="blood_group"
                                    name="blood_group"
                                    required
                                    class="h-9 rounded-md border bg-transparent px-3 text-sm"
                                >
                                    <option value="" disabled>Select</option>
                                    <option
                                        v-for="g in bloodGroups"
                                        :key="g"
                                        :value="g"
                                        :selected="defaults.blood_group === g"
                                    >
                                        {{ g }}
                                    </option>
                                </select>
                                <InputError :message="errors.blood_group" />
                            </div>
                        </div>

                        <LocationFields
                            :locations="locations"
                            :division="defaults.division"
                            :district="defaults.district"
                            :upazila="defaults.upazila"
                            :errors="errors"
                        />

                        <div class="grid gap-2">
                            <Label for="last_donated_at"
                                >Last donation date (optional)</Label
                            >
                            <Input
                                id="last_donated_at"
                                type="date"
                                name="last_donated_at"
                                :default-value="defaults.last_donated_at ?? ''"
                            />
                            <InputError :message="errors.last_donated_at" />
                        </div>

                        <label class="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                name="is_available"
                                value="1"
                                :checked="defaults.is_available"
                                class="size-4"
                            />
                            Show me in donor searches
                        </label>

                        <div class="flex flex-wrap items-center gap-3">
                            <Button type="submit" :disabled="processing">{{
                                donor ? 'Save changes' : 'Register'
                            }}</Button>
                            <Button
                                v-if="donor"
                                type="button"
                                variant="destructive"
                                @click="leave"
                            >
                                <Trash2 class="size-4" /> Leave donor list
                            </Button>
                        </div>
                    </Form>
                </CardContent>
            </Card>

            <Card class="self-start">
                <CardHeader>
                    <CardTitle>Before you donate</CardTitle>
                </CardHeader>
                <CardContent class="grid gap-3 text-sm text-muted-foreground">
                    <p>
                        Men can donate about every 3 months and women about
                        every 4 months. Check with the blood bank or doctor if
                        you are unsure.
                    </p>
                    <p>
                        Eat a meal, drink water, and bring a photo ID. Do not
                        donate if you are unwell, pregnant, or have recently had
                        a fever.
                    </p>
                    <p>
                        Your phone number is shown to signed-in users who search
                        donors. Turn off "Show me in donor searches" to hide
                        your profile.
                    </p>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
