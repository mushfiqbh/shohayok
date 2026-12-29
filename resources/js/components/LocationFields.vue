<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const props = defineProps<{
    locations: Record<string, string[]>;
    division?: string | null;
    district?: string | null;
    upazila?: string | null;
    errors?: Record<string, string | undefined>;
}>();

const selectClass =
    'flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:opacity-50';

const selectedDivision = ref(props.division ?? '');
const selectedDistrict = ref(props.district ?? '');

const divisionNames = computed(() => Object.keys(props.locations));
const districtNames = computed(
    () => props.locations[selectedDivision.value] ?? [],
);

// Clear the district when the division changes and the old district no longer fits.
watch(selectedDivision, () => {
    if (!districtNames.value.includes(selectedDistrict.value)) {
        selectedDistrict.value = '';
    }
});
</script>

<template>
    <div class="grid gap-6 sm:grid-cols-2">
        <div class="grid gap-2">
            <Label for="division">Division</Label>
            <select
                id="division"
                name="division"
                v-model="selectedDivision"
                required
                :class="selectClass"
            >
                <option value="" disabled>Select a division</option>
                <option v-for="name in divisionNames" :key="name" :value="name">
                    {{ name }}
                </option>
            </select>
            <InputError :message="errors?.division" />
        </div>

        <div class="grid gap-2">
            <Label for="district">District</Label>
            <select
                id="district"
                name="district"
                v-model="selectedDistrict"
                required
                :disabled="!selectedDivision"
                :class="selectClass"
            >
                <option value="" disabled>Select a district</option>
                <option v-for="name in districtNames" :key="name" :value="name">
                    {{ name }}
                </option>
            </select>
            <InputError :message="errors?.district" />
        </div>

        <div class="grid gap-2 sm:col-span-2">
            <Label for="upazila"
                >Upazila / Thana
                <span class="text-muted-foreground">(optional)</span></Label
            >
            <Input
                id="upazila"
                type="text"
                name="upazila"
                maxlength="100"
                :default-value="upazila ?? ''"
                placeholder="e.g. Dhanmondi"
            />
            <InputError :message="errors?.upazila" />
        </div>
    </div>
</template>
