<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import LocationFields from '@/components/LocationFields.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Post a blood request', href: '/blood/requests/create' },
        ],
    },
});

const page = usePage();
const locations = page.props.locations as Record<string, string[]>;
const bloodGroups = page.props.bloodGroups as string[];
const today = new Date().toISOString().slice(0, 10);
</script>

<template>
    <Head title="Post a blood request" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Post a blood request"
            description="Say who needs blood, where, and when. Donors with the same blood group in this district will be notified."
        />

        <Card class="max-w-3xl">
            <CardHeader>
                <CardTitle>Request details</CardTitle>
            </CardHeader>
            <CardContent>
                <Form
                    action="/blood/requests"
                    method="post"
                    class="grid gap-5"
                    v-slot="{ errors, processing }"
                >
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="patient_name">Patient name</Label>
                            <Input
                                id="patient_name"
                                name="patient_name"
                                required
                            />
                            <InputError :message="errors.patient_name" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="blood_group">Blood group needed</Label>
                            <select
                                id="blood_group"
                                name="blood_group"
                                required
                                class="h-9 rounded-md border bg-transparent px-3 text-sm"
                            >
                                <option value="">Select</option>
                                <option
                                    v-for="g in bloodGroups"
                                    :key="g"
                                    :value="g"
                                >
                                    {{ g }}
                                </option>
                            </select>
                            <InputError :message="errors.blood_group" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="units">Units</Label>
                            <Input
                                id="units"
                                type="number"
                                name="units"
                                min="1"
                                max="10"
                                value="1"
                                required
                            />
                            <InputError :message="errors.units" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="urgency">Urgency</Label>
                            <select
                                id="urgency"
                                name="urgency"
                                required
                                class="h-9 rounded-md border bg-transparent px-3 text-sm"
                            >
                                <option value="urgent">
                                    Urgent (also sends SMS)
                                </option>
                                <option value="normal">Normal</option>
                            </select>
                            <InputError :message="errors.urgency" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="hospital">Hospital</Label>
                            <Input
                                id="hospital"
                                name="hospital"
                                required
                                placeholder="Hospital name"
                            />
                            <InputError :message="errors.hospital" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="needed_by">Needed by</Label>
                            <Input
                                id="needed_by"
                                type="date"
                                name="needed_by"
                                :min="today"
                                required
                            />
                            <InputError :message="errors.needed_by" />
                        </div>
                        <div class="grid gap-2 sm:col-span-2">
                            <Label for="contact_phone">Contact phone</Label>
                            <Input
                                id="contact_phone"
                                name="contact_phone"
                                required
                                placeholder="017XXXXXXXX"
                            />
                            <InputError :message="errors.contact_phone" />
                        </div>
                    </div>

                    <LocationFields :locations="locations" :errors="errors" />

                    <div class="grid gap-2">
                        <Label for="notes">Notes (optional)</Label>
                        <textarea
                            id="notes"
                            name="notes"
                            rows="3"
                            maxlength="1000"
                            class="rounded-md border bg-transparent p-3 text-sm"
                        />
                        <InputError :message="errors.notes" />
                    </div>

                    <Button type="submit" :disabled="processing" class="w-fit"
                        >Post request</Button
                    >
                </Form>
            </CardContent>
        </Card>
    </div>
</template>
