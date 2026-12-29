<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

defineProps<{
    className?: HTMLAttributes['class'];
}>();
</script>

<template>
    <!-- Sahayak BD mark: a blood drop with a relief cross -->
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 40 40"
        :class="className"
        v-bind="$attrs"
    >
        <path
            fill="currentColor"
            d="M20 2C20 2 7 17 7 26a13 13 0 0 0 26 0C33 17 20 2 20 2Z"
        />
        <rect x="17.5" y="16" width="5" height="16" rx="1" fill="#fff" />
        <rect x="12" y="21.5" width="16" height="5" rx="1" fill="#fff" />
    </svg>
</template>
