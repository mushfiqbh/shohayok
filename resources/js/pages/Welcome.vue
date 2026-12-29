<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Droplet,
    HeartPulse,
    Hospital,
    Map,
    Package,
    Siren,
    UserCheck,
    ShieldCheck,
    Bell,
    ChartColumn,
} from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    stats: {
        reports: number;
        donors: number;
        volunteers: number;
        hospitals: number;
    };
    demoAccounts: boolean;
}>();

const page = usePage();
const signedIn = computed(() => Boolean(page.props.auth.user));

const modules = [
    {
        title: 'Disaster reporting',
        text: 'Report floods, cyclones, fires or landslides with location, details and a photo.',
        icon: Siren,
        href: '/reports',
        image: '/images/disaster/cyclone.svg',
    },
    {
        title: 'Live disaster map',
        text: 'Approved reports appear as coloured pins by severity: low, medium or high.',
        icon: Map,
        href: '/reports',
        image: null,
    },
    {
        title: 'Blood donor network',
        text: 'Register as a donor, search by blood group and district, and post urgent requests.',
        icon: Droplet,
        href: '/blood/donors',
        image: '/images/modules/blood.svg',
    },
    {
        title: 'Volunteer coordination',
        text: 'Apply with your skills, get approved by an admin, and track assigned tasks.',
        icon: UserCheck,
        href: '/volunteer/apply',
        image: '/images/modules/volunteer.svg',
    },
    {
        title: 'Relief tracker',
        text: 'Offer food, water, medicine and clothing, or post what each area needs.',
        icon: Package,
        href: '/relief',
        image: '/images/modules/relief.svg',
    },
    {
        title: 'First aid & hospitals',
        text: 'Step-by-step first-aid guides and a list of nearby hospitals, sorted by distance.',
        icon: Hospital,
        href: '/health',
        image: '/images/modules/firstaid.svg',
    },
    {
        title: 'Admin approvals',
        text: 'Every report and volunteer is checked before it goes public, to stop fake reports.',
        icon: ShieldCheck,
        href: '/admin/dashboard',
        image: null,
    },
    {
        title: 'Analytics & alerts',
        text: 'Charts by district and severity, plus notifications for new urgent requests.',
        icon: ChartColumn,
        href: '/admin/dashboard',
        image: null,
    },
];
</script>

<template>
    <Head title="Disaster relief network" />

    <div class="min-h-screen bg-background text-foreground">
        <header
            class="sticky top-0 z-20 border-b bg-background/90 backdrop-blur"
        >
            <div
                class="mx-auto flex max-w-6xl items-center justify-between px-6 py-3"
            >
                <Link href="/" class="flex items-center gap-2 font-semibold">
                    <span
                        class="flex size-8 items-center justify-center rounded-md bg-primary text-primary-foreground"
                    >
                        <Droplet class="size-4" />
                    </span>
                    Sahayak BD
                </Link>
                <nav class="flex items-center gap-2 text-sm">
                    <Link
                        href="/reports"
                        class="hidden rounded-md px-3 py-2 hover:bg-muted sm:inline"
                        >Map</Link
                    >
                    <Link
                        href="/health"
                        class="hidden rounded-md px-3 py-2 hover:bg-muted sm:inline"
                        >Health</Link
                    >
                    <Link
                        v-if="signedIn"
                        href="/dashboard"
                        class="rounded-md bg-primary px-4 py-2 font-medium text-primary-foreground"
                        >Dashboard</Link
                    >
                    <template v-else>
                        <Link
                            href="/login"
                            class="rounded-md px-3 py-2 hover:bg-muted"
                            >Log in</Link
                        >
                        <Link
                            href="/register"
                            class="rounded-md bg-primary px-4 py-2 font-medium text-primary-foreground"
                            >Join</Link
                        >
                    </template>
                </nav>
            </div>
        </header>

        <section
            class="bg-gradient-to-b from-red-50 to-background dark:from-red-950/30"
        >
            <div
                class="mx-auto grid max-w-6xl items-center gap-10 px-6 py-14 lg:grid-cols-2"
            >
                <div>
                    <p class="text-sm font-medium text-primary">
                        দুর্যোগে দ্রুত সহায়তা · Disaster relief network for Bangladesh
                    </p>
                    <h1
                        class="mt-3 text-4xl font-bold tracking-tight sm:text-5xl"
                    >
                        Sahayak BD
                    </h1>
                    <p class="mt-4 text-lg text-muted-foreground">
                        One place to report disasters, find blood donors,
                        coordinate volunteers, track relief and reach the
                        nearest hospital, with admin approval on every public
                        report.
                    </p>
                    <div class="mt-7 flex flex-wrap gap-3">
                        <Link
                            href="/reports"
                            class="inline-flex items-center gap-2 rounded-md bg-primary px-5 py-3 font-medium text-primary-foreground"
                        >
                            <Map class="size-4" /> View disaster map
                        </Link>
                        <Link
                            :href="signedIn ? '/reports/create' : '/register'"
                            class="inline-flex items-center gap-2 rounded-md border px-5 py-3 font-medium hover:bg-muted"
                        >
                            <Siren class="size-4" /> Report an emergency
                        </Link>
                    </div>
                    <div class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-4">
                        <div class="rounded-xl bg-card p-4 shadow-sm">
                            <p class="text-2xl font-bold">
                                {{ props.stats.reports }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                Verified reports
                            </p>
                        </div>
                        <div class="rounded-xl bg-card p-4 shadow-sm">
                            <p class="text-2xl font-bold">
                                {{ props.stats.donors }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                Blood donors
                            </p>
                        </div>
                        <div class="rounded-xl bg-card p-4 shadow-sm">
                            <p class="text-2xl font-bold">
                                {{ props.stats.volunteers }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                Active volunteers
                            </p>
                        </div>
                        <div class="rounded-xl bg-card p-4 shadow-sm">
                            <p class="text-2xl font-bold">
                                {{ props.stats.hospitals }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                Hospitals listed
                            </p>
                        </div>
                    </div>
                </div>
                <img
                    src="/images/hero.svg"
                    alt="People helping during a disaster response"
                    class="w-full rounded-2xl shadow-lg"
                />
            </div>
        </section>

        <section class="mx-auto max-w-6xl px-6 py-14">
            <h2 class="text-2xl font-semibold">What the platform does</h2>
            <p class="mt-1 text-muted-foreground">
                Eight connected modules, one role-based dashboard for each kind
                of user.
            </p>
            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    v-for="m in modules"
                    :key="m.title"
                    :href="m.href"
                    class="group flex flex-col overflow-hidden rounded-xl border bg-card shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                >
                    <img
                        v-if="m.image"
                        :src="m.image"
                        :alt="m.title"
                        class="h-32 w-full object-cover"
                    />
                    <div
                        v-else
                        class="flex h-32 items-center justify-center bg-red-50 dark:bg-red-950/40"
                    >
                        <component :is="m.icon" class="size-12 text-primary" />
                    </div>
                    <div class="flex flex-1 flex-col gap-2 p-5">
                        <h3
                            class="flex items-center gap-2 font-semibold group-hover:text-primary"
                        >
                            <component :is="m.icon" class="size-4" />
                            {{ m.title }}
                        </h3>
                        <p class="text-sm text-muted-foreground">
                            {{ m.text }}
                        </p>
                    </div>
                </Link>
            </div>
        </section>

        <section class="border-t bg-muted/40">
            <div class="mx-auto grid max-w-6xl gap-8 px-6 py-12 md:grid-cols-3">
                <div>
                    <Siren class="size-6 text-primary" />
                    <h3 class="mt-3 font-semibold">Emergency numbers</h3>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Call <strong>999</strong> for police, fire service and
                        ambulance in an immediate emergency. Use this platform
                        to coordinate, not to replace emergency services.
                    </p>
                </div>
                <div>
                    <Bell class="size-6 text-primary" />
                    <h3 class="mt-3 font-semibold">Alerts</h3>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Donors in the same district and blood group are notified
                        when an urgent request is posted. Volunteers are
                        notified when a task is assigned.
                    </p>
                </div>
                <div>
                    <HeartPulse class="size-6 text-primary" />
                    <h3 class="mt-3 font-semibold">Safety first</h3>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Reports are reviewed by an admin before they appear on
                        the public map. Personal phone numbers are only visible
                        to signed-in users.
                    </p>
                </div>
            </div>
        </section>

        <footer class="border-t">
            <div
                class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-6 py-6 text-sm text-muted-foreground"
            >
                <span>Sahayak BD · Semester project</span>
                <span v-if="props.demoAccounts">
                    Demo logins: user@sahayak.test · volunteer@sahayak.test ·
                    admin@sahayak.test (password: password)
                </span>
            </div>
        </footer>
    </div>
</template>
