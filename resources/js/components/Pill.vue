<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    label: string;
    tone?: 'green' | 'amber' | 'red' | 'blue' | 'slate';
}>();

const classes = computed(() => {
    const map: Record<string, string> = {
        green: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
        amber: 'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-200',
        red: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200',
        blue: 'bg-sky-100 text-sky-800 dark:bg-sky-900 dark:text-sky-200',
        slate: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200',
    };

    return map[props.tone ?? 'slate'];
});
</script>

<template>
    <span
        :class="classes"
        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium capitalize"
    >
        {{ label }}
    </span>
</template>
