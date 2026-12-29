<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { CircleCheck, Clock, CircleAlert } from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import LocationFields from '@/components/LocationFields.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pill from '@/components/Pill.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';

type Profile = {
    skills: string[];
    division: string;
    district: string;
    upazila: string | null;
    availability: string;
    motivation: string | null;
    status: string;
    rejection_reason: string | null;
};

const props = defineProps<{
    profile: Profile | null;
    skills: { value: string; label: string }[];
    availabilities: { value: string; label: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Volunteer application', href: '/volunteer/apply' },
        ],
    },
});

const page = usePage();
const locations = page.props.locations as Record<string, string[]>;

const statusTone: Record<string, 'green' | 'amber' | 'red'> = {
    approved: 'green',
    pending: 'amber',
    rejected: 'red',
};
</script>

<template>
    <Head title="Volunteer application" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Become a volunteer"
            description="Tell us your skills, where you can help and when you are free. An admin reviews every application."
        />

        <Card v-if="profile?.status === 'approved'" class="max-w-2xl">
            <CardContent class="flex items-start gap-4 p-6">
                <CircleCheck class="size-8 shrink-0 text-green-600" />
                <div>
                    <p class="font-semibold">You are an approved volunteer</p>
                    <p class="text-sm text-muted-foreground">
                        Your tasks are on your volunteer dashboard.
                    </p>
                    <a
                        href="/volunteer/dashboard"
                        class="mt-3 inline-block text-sm font-medium text-primary underline underline-offset-4"
                        >Open volunteer dashboard</a
                    >
                </div>
            </CardContent>
        </Card>

        <Card v-else-if="profile?.status === 'pending'" class="max-w-2xl">
            <CardContent class="flex items-start gap-4 p-6">
                <Clock class="size-8 shrink-0 text-amber-600" />
                <div>
                    <p class="font-semibold">Application under review</p>
                    <p class="text-sm text-muted-foreground">
                        You will get a notification when an admin decides. You
                        can see your details below.
                    </p>
                    <Pill class="mt-3" label="pending" tone="amber" />
                </div>
            </CardContent>
        </Card>

        <Card
            v-if="profile?.status === 'rejected'"
            class="max-w-2xl border-red-200"
        >
            <CardContent class="flex items-start gap-4 p-6">
                <CircleAlert class="size-8 shrink-0 text-red-600" />
                <div>
                    <p class="font-semibold">Not approved this time</p>
                    <p class="text-sm">{{ profile.rejection_reason }}</p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        You can update your details and apply again below.
                    </p>
                </div>
            </CardContent>
        </Card>

        <Card v-if="profile?.status !== 'approved'" class="max-w-3xl">
            <CardHeader>
                <CardTitle>Application form</CardTitle>
            </CardHeader>
            <CardContent>
                <Form
                    action="/volunteer/apply"
                    method="post"
                    class="grid gap-6"
                    v-slot="{ errors, processing }"
                >
                    <div class="grid gap-3">
                        <Label>Skills (choose at least one)</Label>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            <label
                                v-for="s in skills"
                                :key="s.value"
                                class="flex items-center gap-2 rounded-md border p-2 text-sm"
                            >
                                <input
                                    type="checkbox"
                                    name="skills[]"
                                    :value="s.value"
                                    :checked="profile?.skills.includes(s.value)"
                                    class="size-4"
                                />
                                {{ s.label }}
                            </label>
                        </div>
                        <InputError :message="errors.skills" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="availability">Availability</Label>
                        <select
                            id="availability"
                            name="availability"
                            required
                            class="h-9 rounded-md border bg-transparent px-3 text-sm"
                        >
                            <option
                                v-for="a in availabilities"
                                :key="a.value"
                                :value="a.value"
                                :selected="profile?.availability === a.value"
                            >
                                {{ a.label }}
                            </option>
                        </select>
                        <InputError :message="errors.availability" />
                    </div>

                    <LocationFields
                        :locations="locations"
                        :division="profile?.division"
                        :district="profile?.district"
                        :upazila="profile?.upazila"
                        :errors="errors"
                    />

                    <div class="grid gap-2">
                        <Label for="motivation"
                            >Why do you want to volunteer? (optional)</Label
                        >
                        <textarea
                            id="motivation"
                            name="motivation"
                            rows="3"
                            maxlength="1000"
                            class="rounded-md border bg-transparent p-3 text-sm"
                            :value="profile?.motivation ?? ''"
                        />
                        <InputError :message="errors.motivation" />
                    </div>

                    <Button type="submit" :disabled="processing" class="w-fit">
                        {{
                            profile
                                ? 'Update and resubmit'
                                : 'Submit application'
                        }}
                    </Button>
                </Form>
            </CardContent>
        </Card>

        <EmptyState
            v-if="!profile"
            title="Volunteers respond to floods, cyclones and fires"
            description="Your application is reviewed by an admin before you can receive tasks."
            image="/images/modules/volunteer.svg"
        />
    </div>
</template>
