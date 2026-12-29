<script setup lang="ts">
defineProps<{
    title: string;
    description?: string;
    image?: string;
}>();
</script>

<template>
    <div
        class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed p-8 text-center"
    >
        <img v-if="image" :src="image" alt="" class="h-28 w-auto opacity-90" />
        <p class="font-medium">{{ title }}</p>
        <p v-if="description" class="max-w-md text-sm text-muted-foreground">
            {{ description }}
        </p>
        <slot />
    </div>
</template>
