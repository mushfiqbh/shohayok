<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    links: { url: string | null; label: string; active: boolean }[];
    from?: number | null;
    to?: number | null;
    total?: number;
}>();
</script>

<template>
    <div
        class="flex flex-wrap items-center justify-between gap-2 text-sm text-muted-foreground"
    >
        <span v-if="total">Showing {{ from }}–{{ to }} of {{ total }}</span>
        <nav v-if="links.length > 3" class="flex flex-wrap gap-1">
            <template v-for="(link, i) in links" :key="i">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    class="rounded-md border px-3 py-1"
                    :class="
                        link.active
                            ? 'border-primary bg-primary text-primary-foreground'
                            : 'hover:bg-muted'
                    "
                    v-html="link.label"
                />
                <span v-else class="px-3 py-1 opacity-50" v-html="link.label" />
            </template>
        </nav>
    </div>
</template>
