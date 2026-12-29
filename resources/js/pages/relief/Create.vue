<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import LocationFields from '@/components/LocationFields.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const props = defineProps<{
    type: 'offer' | 'need';
    categories: { value: string; label: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Relief tracker', href: '/relief' }],
    },
});

const page = usePage();
const locations = page.props.locations as Record<string, string[]>;
const isOffer = computed(() => props.type === 'offer');
const action = computed(() =>
    isOffer.value ? '/relief/offers' : '/relief/needs',
);
</script>

<template>
    <Head :title="isOffer ? 'Offer relief' : 'Post a relief need'" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            :title="isOffer ? 'Offer relief' : 'Post a relief need'"
            :description="
                isOffer
                    ? 'Tell people what you can give and where it can be collected.'
                    : 'Tell donors what your area needs and how urgent it is.'
            "
        />

        <Card class="max-w-3xl">
            <CardHeader>
                <CardTitle>{{
                    isOffer ? 'What are you giving?' : 'What is needed?'
                }}</CardTitle>
            </CardHeader>
            <CardContent>
                <Form
                    :action="action"
                    method="post"
                    class="grid gap-5"
                    v-slot="{ errors, processing }"
                >
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="category">Category</Label>
                            <select
                                id="category"
                                name="category"
                                required
                                class="h-9 rounded-md border bg-transparent px-3 text-sm"
                            >
                                <option
                                    v-for="c in categories"
                                    :key="c.value"
                                    :value="c.value"
                                >
                                    {{ c.label }}
                                </option>
                            </select>
                            <InputError :message="errors.category" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="quantity">Quantity</Label>
                            <Input
                                id="quantity"
                                name="quantity"
                                required
                                placeholder="e.g. 200 packs"
                            />
                            <InputError :message="errors.quantity" />
                        </div>
                        <div class="grid gap-2 sm:col-span-2">
                            <Label for="title">Item description</Label>
                            <Input
                                id="title"
                                name="title"
                                required
                                maxlength="150"
                                placeholder="e.g. Dry food packs for a family of 4"
                            />
                            <InputError :message="errors.title" />
                        </div>
                        <div v-if="!isOffer" class="grid gap-2">
                            <Label for="urgency">Urgency</Label>
                            <select
                                id="urgency"
                                name="urgency"
                                class="h-9 rounded-md border bg-transparent px-3 text-sm"
                            >
                                <option value="urgent">Urgent</option>
                                <option value="normal">Normal</option>
                            </select>
                            <InputError :message="errors.urgency" />
                        </div>
                        <div class="grid gap-2">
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
                    </div>

                    <Button
                        type="submit"
                        :disabled="processing"
                        class="w-fit"
                        >{{ isOffer ? 'Post offer' : 'Post need' }}</Button
                    >
                </Form>
            </CardContent>
        </Card>
    </div>
</template>
