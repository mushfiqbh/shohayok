<script setup lang="ts">
import type { Component } from 'vue';
import { Card, CardContent } from '@/components/ui/card';

defineProps<{
    label: string;
    value: number | string;
    hint?: string;
    icon?: Component;
    tone?: 'red' | 'green' | 'amber' | 'blue' | 'slate';
}>();

const tones: Record<string, string> = {
    red: 'bg-red-50 text-red-700 dark:bg-red-950 dark:text-red-300',
    green: 'bg-green-50 text-green-700 dark:bg-green-950 dark:text-green-300',
    amber: 'bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300',
    blue: 'bg-sky-50 text-sky-700 dark:bg-sky-950 dark:text-sky-300',
    slate: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
};
</script>

<template>
    <Card>
        <CardContent class="flex items-center gap-4 p-5">
            <div
                v-if="icon"
                :class="tones[tone ?? 'red']"
                class="flex size-11 shrink-0 items-center justify-center rounded-lg"
            >
                <component :is="icon" class="size-5" />
            </div>
            <div class="min-w-0">
                <p class="text-sm text-muted-foreground">{{ label }}</p>
                <p class="text-2xl font-semibold">{{ value }}</p>
                <p v-if="hint" class="truncate text-xs text-muted-foreground">
                    {{ hint }}
                </p>
            </div>
        </CardContent>
    </Card>
</template>
