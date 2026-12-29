<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type UserRow = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    division: string | null;
    district: string | null;
    role: string;
    status: string;
    last_login_at: string | null;
};

type PaginatedUsers = {
    data: UserRow[];
    links: { url: string | null; label: string; active: boolean }[];
    from: number | null;
    to: number | null;
    total: number;
};

const props = defineProps<{
    users: PaginatedUsers;
    filters: { search: string; role: string; status: string };
    roles: { value: string; label: string }[];
    statuses: string[];
    currentUserId: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Users', href: '/admin/users' }],
    },
});

const search = ref(props.filters.search);
const role = ref(props.filters.role);
const status = ref(props.filters.status);
const errors = ref<Record<string, string>>({});

const selectClass =
    'flex h-9 rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

function applyFilters(): void {
    router.get(
        '/admin/users',
        {
            search: search.value || undefined,
            role: role.value || undefined,
            status: status.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function clearFilters(): void {
    search.value = '';
    role.value = '';
    status.value = '';
    applyFilters();
}

function changeRole(user: UserRow, newRole: string): void {
    if (newRole === user.role) {
        return;
    }

    errors.value = {};
    router.patch(
        `/admin/users/${user.id}/role`,
        { role: newRole },
        {
            preserveScroll: true,
            onError: (formErrors) =>
                (errors.value = formErrors as Record<string, string>),
        },
    );
}

function toggleStatus(user: UserRow): void {
    const next = user.status === 'active' ? 'suspended' : 'active';

    if (
        next === 'suspended' &&
        !window.confirm(
            `Suspend ${user.name}? They will be logged out immediately.`,
        )
    ) {
        return;
    }

    errors.value = {};
    router.patch(
        `/admin/users/${user.id}/status`,
        { status: next },
        {
            preserveScroll: true,
            onError: (formErrors) =>
                (errors.value = formErrors as Record<string, string>),
        },
    );
}

const errorMessage = computed(() => Object.values(errors.value)[0]);
</script>

<template>
    <Head title="Manage users" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <div class="flex flex-wrap items-end gap-3">
            <form
                class="flex flex-wrap items-end gap-3"
                @submit.prevent="applyFilters"
            >
                <div class="grid gap-1">
                    <label for="search" class="text-sm font-medium"
                        >Search</label
                    >
                    <Input
                        id="search"
                        v-model="search"
                        type="search"
                        placeholder="Name, email or phone"
                        class="w-64"
                    />
                </div>

                <div class="grid gap-1">
                    <label for="role" class="text-sm font-medium">Role</label>
                    <select id="role" v-model="role" :class="selectClass">
                        <option value="">All roles</option>
                        <option
                            v-for="r in roles"
                            :key="r.value"
                            :value="r.value"
                        >
                            {{ r.label }}
                        </option>
                    </select>
                </div>

                <div class="grid gap-1">
                    <label for="status" class="text-sm font-medium"
                        >Status</label
                    >
                    <select id="status" v-model="status" :class="selectClass">
                        <option value="">All statuses</option>
                        <option v-for="s in statuses" :key="s" :value="s">
                            {{ s }}
                        </option>
                    </select>
                </div>

                <Button type="submit">Apply</Button>
                <Button type="button" variant="outline" @click="clearFilters"
                    >Clear</Button
                >
            </form>
        </div>

        <InputError :message="errorMessage" />

        <div class="overflow-x-auto rounded-xl border border-sidebar-border/70">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted/50 text-muted-foreground">
                    <tr>
                        <th class="px-4 py-2 font-medium">Name</th>
                        <th class="px-4 py-2 font-medium">Contact</th>
                        <th class="px-4 py-2 font-medium">Location</th>
                        <th class="px-4 py-2 font-medium">Role</th>
                        <th class="px-4 py-2 font-medium">Status</th>
                        <th class="px-4 py-2 font-medium">Last login</th>
                        <th class="px-4 py-2 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="user in users.data"
                        :key="user.id"
                        class="border-t border-sidebar-border/70"
                    >
                        <td class="px-4 py-2">
                            <div class="font-medium">{{ user.name }}</div>
                            <div class="text-xs text-muted-foreground">
                                {{ user.email }}
                            </div>
                        </td>
                        <td class="px-4 py-2">{{ user.phone ?? '—' }}</td>
                        <td class="px-4 py-2">
                            {{
                                [user.district, user.division]
                                    .filter(Boolean)
                                    .join(', ') || '—'
                            }}
                        </td>
                        <td class="px-4 py-2">
                            <select
                                :value="user.role"
                                :class="selectClass"
                                :aria-label="`Role for ${user.name}`"
                                @change="
                                    changeRole(
                                        user,
                                        ($event.target as HTMLSelectElement)
                                            .value,
                                    )
                                "
                            >
                                <option
                                    v-for="r in roles"
                                    :key="r.value"
                                    :value="r.value"
                                >
                                    {{ r.label }}
                                </option>
                            </select>
                        </td>
                        <td class="px-4 py-2">
                            <span
                                :class="
                                    user.status === 'active'
                                        ? 'text-green-600'
                                        : 'text-red-600'
                                "
                                class="font-medium capitalize"
                            >
                                {{ user.status }}
                            </span>
                        </td>
                        <td class="px-4 py-2 text-muted-foreground">
                            {{ user.last_login_at ?? 'Never' }}
                        </td>
                        <td class="px-4 py-2">
                            <Button
                                v-if="user.id !== currentUserId"
                                size="sm"
                                :variant="
                                    user.status === 'active'
                                        ? 'destructive'
                                        : 'outline'
                                "
                                @click="toggleStatus(user)"
                            >
                                {{
                                    user.status === 'active'
                                        ? 'Suspend'
                                        : 'Reactivate'
                                }}
                            </Button>
                            <span v-else class="text-xs text-muted-foreground"
                                >You</span
                            >
                        </td>
                    </tr>
                    <tr v-if="users.data.length === 0">
                        <td
                            colspan="7"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            No users match these filters.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            class="flex flex-wrap items-center justify-between gap-2 text-sm text-muted-foreground"
        >
            <span v-if="users.total"
                >Showing {{ users.from }}–{{ users.to }} of
                {{ users.total }}</span
            >
            <nav class="flex flex-wrap gap-1">
                <template v-for="link in users.links" :key="link.label">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        preserve-scroll
                        class="rounded-md border px-3 py-1"
                        :class="
                            link.active
                                ? 'bg-primary text-primary-foreground'
                                : 'hover:bg-muted'
                        "
                        v-html="link.label"
                    />
                    <span
                        v-else
                        class="px-3 py-1 opacity-50"
                        v-html="link.label"
                    />
                </template>
            </nav>
        </div>
    </div>
</template>
