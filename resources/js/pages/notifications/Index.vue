<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Bell, CheckCheck } from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import Pill from '@/components/Pill.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

type Item = {
    id: string;
    title: string;
    body: string;
    url: string | null;
    severity: string | null;
    read: boolean;
    created_at: string;
};

defineProps<{
    notifications: {
        data: Item[];
        links: { url: string | null; label: string; active: boolean }[];
        from: number | null;
        to: number | null;
        total: number;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Notifications', href: '/notifications' }],
    },
});

const severityTone: Record<string, 'red' | 'amber' | 'green'> = {
    high: 'red',
    medium: 'amber',
    low: 'green',
};

function open(item: Item): void {
    if (!item.read) {
        router.patch(
            `/notifications/${item.id}/read`,
            {},
            { preserveScroll: true },
        );
    }
}
</script>

<template>
    <Head title="Notifications" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Notifications"
            description="New urgent requests, report reviews and task assignments appear here."
        >
            <Button
                variant="outline"
                @click="router.post('/notifications/read-all')"
                ><CheckCheck class="size-4" /> Mark all as read</Button
            >
        </PageHeader>

        <EmptyState
            v-if="notifications.data.length === 0"
            title="Nothing new"
            description="You are all caught up."
            :image="undefined"
        >
            <Bell class="size-8 text-muted-foreground" />
        </EmptyState>

        <div v-else class="grid gap-3">
            <Card
                v-for="n in notifications.data"
                :key="n.id"
                :class="n.read ? 'opacity-70' : 'border-primary/40'"
            >
                <CardContent
                    class="flex flex-wrap items-start justify-between gap-3 p-4"
                >
                    <div class="grid gap-1">
                        <div class="flex items-center gap-2">
                            <span
                                v-if="!n.read"
                                class="size-2 rounded-full bg-primary"
                                aria-label="unread"
                            />
                            <p class="font-semibold">{{ n.title }}</p>
                            <Pill
                                v-if="n.severity"
                                :label="n.severity"
                                :tone="severityTone[n.severity]"
                            />
                        </div>
                        <p class="text-sm text-muted-foreground">
                            {{ n.body }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ n.created_at }}
                        </p>
                    </div>
                    <Link
                        v-if="n.url"
                        :href="n.url"
                        class="text-sm font-medium text-primary underline underline-offset-4"
                        @click="open(n)"
                    >
                        Open
                    </Link>
                </CardContent>
            </Card>
        </div>

        <Pager
            :links="notifications.links"
            :from="notifications.from"
            :to="notifications.to"
            :total="notifications.total"
        />
    </div>
</template>
