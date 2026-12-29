<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { LocateFixed, Upload } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import LeafletMap from '@/components/LeafletMap.vue';
import LocationFields from '@/components/LocationFields.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Report a disaster', href: '/reports/create' }],
    },
});

const page = usePage();
const locations = page.props.locations as Record<string, string[]>;

const lat = ref<number | null>(null);
const lng = ref<number | null>(null);
const preview = ref<string | null>(null);
const geoMessage = ref('');

const severities = [
    {
        value: 'low',
        label: 'Low',
        cls: 'border-green-600 bg-green-50 text-green-800',
    },
    {
        value: 'medium',
        label: 'Medium',
        cls: 'border-amber-600 bg-amber-50 text-amber-800',
    },
    {
        value: 'high',
        label: 'High',
        cls: 'border-red-600 bg-red-50 text-red-800',
    },
];
const severity = ref('medium');

function useMyLocation(): void {
    if (!navigator.geolocation) {
        geoMessage.value =
            'Your browser does not support location. Click the map instead.';

        return;
    }

    navigator.geolocation.getCurrentPosition(
        (pos) => {
            lat.value = Number(pos.coords.latitude.toFixed(6));
            lng.value = Number(pos.coords.longitude.toFixed(6));
            geoMessage.value = 'Location set from your device.';
        },
        () => {
            geoMessage.value =
                'Location permission was denied. Click the map to place the pin.';
        },
    );
}

function onImage(event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0];
    preview.value = file ? URL.createObjectURL(file) : null;
}
</script>

<template>
    <Head title="Report a disaster" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Report a disaster"
            description="Give the location, describe what you see and add a photo if you can. An admin checks each report before it goes public."
        />

        <Form
            action="/reports"
            method="post"
            class="grid gap-6 lg:grid-cols-2"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-6">
                <Card>
                    <CardHeader>
                        <CardTitle>What happened?</CardTitle>
                    </CardHeader>
                    <CardContent class="grid gap-5">
                        <div class="grid gap-2">
                            <Label for="title">Title</Label>
                            <Input
                                id="title"
                                name="title"
                                required
                                maxlength="150"
                                placeholder="e.g. Flash flood in Gowainghat"
                            />
                            <InputError :message="errors.title" />
                        </div>

                        <div class="grid gap-2">
                            <Label>Severity</Label>
                            <div class="grid grid-cols-3 gap-2">
                                <label
                                    v-for="s in severities"
                                    :key="s.value"
                                    class="cursor-pointer rounded-lg border-2 p-3 text-center text-sm font-medium"
                                    :class="
                                        severity === s.value
                                            ? s.cls
                                            : 'border-transparent bg-muted'
                                    "
                                >
                                    <input
                                        v-model="severity"
                                        type="radio"
                                        name="severity"
                                        :value="s.value"
                                        class="sr-only"
                                    />
                                    {{ s.label }}
                                </label>
                            </div>
                            <InputError :message="errors.severity" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="description">Details</Label>
                            <textarea
                                id="description"
                                name="description"
                                required
                                minlength="20"
                                rows="5"
                                maxlength="2000"
                                class="rounded-md border bg-transparent p-3 text-sm"
                                placeholder="What is happening, how many people are affected, what help is needed?"
                            />
                            <InputError :message="errors.description" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="image">Photo (optional)</Label>
                            <label
                                for="image"
                                class="flex cursor-pointer items-center gap-3 rounded-lg border border-dashed p-4 text-sm text-muted-foreground hover:bg-muted"
                            >
                                <Upload class="size-5" />
                                <span>JPG, PNG or WebP, up to 4 MB</span>
                            </label>
                            <input
                                id="image"
                                name="image"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="sr-only"
                                @change="onImage"
                            />
                            <img
                                v-if="preview"
                                :src="preview"
                                alt="Preview"
                                class="mt-2 h-40 w-full rounded-lg object-cover"
                            />
                            <InputError :message="errors.image" />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Where?</CardTitle>
                    </CardHeader>
                    <CardContent class="grid gap-5">
                        <LocationFields
                            :locations="locations"
                            :errors="errors"
                        />
                    </CardContent>
                </Card>
            </div>

            <div class="grid gap-6 self-start">
                <Card>
                    <CardHeader>
                        <CardTitle>Pin the exact spot</CardTitle>
                    </CardHeader>
                    <CardContent class="grid gap-3">
                        <div class="flex flex-wrap items-center gap-3">
                            <Button
                                type="button"
                                variant="outline"
                                @click="useMyLocation"
                            >
                                <LocateFixed class="size-4" /> Use my location
                            </Button>
                            <span class="text-xs text-muted-foreground">{{
                                geoMessage ||
                                'Or click the map to place the pin.'
                            }}</span>
                        </div>
                        <LeafletMap
                            picker
                            :pick-lat="lat"
                            :pick-lng="lng"
                            height="360px"
                            :zoom="7"
                            @update:pick-lat="lat = $event"
                            @update:pick-lng="lng = $event"
                        />
                        <input
                            type="hidden"
                            name="latitude"
                            :value="lat ?? ''"
                        />
                        <input
                            type="hidden"
                            name="longitude"
                            :value="lng ?? ''"
                        />
                        <p class="text-xs text-muted-foreground">
                            Selected:
                            {{
                                lat !== null && lng !== null
                                    ? `${lat}, ${lng}`
                                    : 'no point selected yet'
                            }}
                        </p>
                        <InputError
                            :message="errors.latitude ?? errors.longitude"
                        />
                    </CardContent>
                </Card>

                <Button type="submit" size="lg" :disabled="processing">
                    {{ processing ? 'Submitting…' : 'Submit report' }}
                </Button>
            </div>
        </Form>
    </div>
</template>
