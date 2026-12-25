<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import {
    Building,
    Building2,
    ClipboardList,
    HardHat,
    IdCard,
    Package,
    Users,
    Bell,
    CalendarDays,
    Phone,
} from '@lucide/vue';
import { computed } from 'vue';
import DashboardBarChart from '@/components/charts/DashboardBarChart.vue';
import DashboardDonutChart from '@/components/charts/DashboardDonutChart.vue';
import Combobox from '@/components/Combobox.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import StatCard from '@/components/StatCard.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate } from '@/lib/utils';
import { dashboard } from '@/routes';
import { show as showVisitReport } from '@/routes/visit-reports';

const props = defineProps<{
    filters: { user_id?: number | string; from?: string; to?: string };
    filterUsers: { id: number; name: string }[] | null;
    counts: {
        contacts: number | null;
        enquiries: number | null;
        projects: number | null;
        products: number | null;
        builders: number | null;
        branches: number | null;
        users: number | null;
    };
    enquiriesByStatus: { status: string; count: number }[] | null;
    enquiriesByMonth: { month: string; count: number }[] | null;
    contactsByType: { type: string; count: number }[] | null;
    todayFollowups: any[];
    upcomingFollowups: any[];
    reminders: any[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

const filters = useForm({
    user_id: props.filters.user_id ? String(props.filters.user_id) : undefined,
    from: props.filters.from ?? '',
    to: props.filters.to ?? '',
});
const userOptions = computed(() =>
    (props.filterUsers ?? []).map((user) => ({
        value: String(user.id),
        label: user.name,
    })),
);
const applyFilters = () =>
    filters
        .transform((data) => ({
            user_id: data.user_id || undefined,
            from: data.from || undefined,
            to: data.to || undefined,
        }))
        .get(dashboard.url(), { preserveScroll: true });
const clearFilters = () => {
    filters.user_id = undefined;
    filters.from = '';
    filters.to = '';
    applyFilters();
};

const statCards = computed(() =>
    (
        [
            {
                key: 'contacts',
                label: 'Contacts',
                icon: IdCard,
                color: '#2563eb',
            },
            {
                key: 'enquiries',
                label: 'Enquiries',
                icon: ClipboardList,
                color: '#d97706',
            },
            {
                key: 'projects',
                label: 'Projects',
                icon: Building,
                color: '#7c3aed',
            },
            {
                key: 'products',
                label: 'Products',
                icon: Package,
                color: '#059669',
            },
            {
                key: 'builders',
                label: 'Builders',
                icon: HardHat,
                color: '#ea580c',
            },
            {
                key: 'branches',
                label: 'Branches',
                icon: Building2,
                color: '#0891b2',
            },
            { key: 'users', label: 'Users', icon: Users, color: '#db2777' },
        ] as const
    ).filter((card) => props.counts[card.key] !== null),
);

const statusColors: Record<string, string> = {
    new: '#3b82f6',
    in_progress: '#f59e0b',
    converted: '#10b981',
    lost: '#ef4444',
};

const donutData = computed(
    () =>
        props.enquiriesByStatus?.map((item) => ({
            label: item.status.replace('_', ' '),
            value: item.count,
            color: statusColors[item.status] ?? '#94a3b8',
        })) ?? [],
);

const monthlyData = computed(
    () =>
        props.enquiriesByMonth?.map((item) => ({
            label: item.month,
            value: item.count,
        })) ?? [],
);

const contactsByTypeData = computed(
    () =>
        props.contactsByType?.map((item) => ({
            label: item.type,
            value: item.count,
        })) ?? [],
);
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-col gap-6">
        <Heading
            title="Dashboard"
            description="An overview of your CRM activity"
        />

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <CalendarDays class="h-5 w-5 text-emerald-600" />
                        Today's Follow-ups
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <ul class="space-y-3">
                        <li
                            v-for="visit in todayFollowups"
                            :key="visit.id"
                            class="flex flex-col gap-1 border-b pb-2 last:border-0 last:pb-0"
                        >
                            <Link
                                :href="showVisitReport(visit.id)"
                                class="font-medium hover:underline"
                            >
                                {{ visit.objective }}
                            </Link>
                            <span
                                class="flex items-center gap-2 text-sm text-muted-foreground"
                            >
                                <span
                                    v-if="
                                        visit.next_meeting_date ===
                                        new Date().toISOString().split('T')[0]
                                    "
                                    ><CalendarDays class="inline h-3 w-3" />
                                    Meet</span
                                >
                                <span v-else
                                    ><Phone class="inline h-3 w-3" /> Call</span
                                >
                            </span>
                        </li>
                        <li
                            v-if="!todayFollowups.length"
                            class="text-sm text-muted-foreground italic"
                        >
                            No follow-ups for today.
                        </li>
                    </ul>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <CalendarDays class="h-5 w-5 text-amber-600" />
                        Upcoming Follow-ups
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <ul class="space-y-3">
                        <li
                            v-for="visit in upcomingFollowups"
                            :key="visit.id"
                            class="flex flex-col gap-1 border-b pb-2 last:border-0 last:pb-0"
                        >
                            <Link
                                :href="showVisitReport(visit.id)"
                                class="font-medium hover:underline"
                            >
                                {{ visit.objective }}
                            </Link>
                            <span
                                class="flex items-center gap-2 text-sm text-muted-foreground"
                            >
                                <span v-if="visit.next_meeting_date"
                                    ><CalendarDays class="inline h-3 w-3" />
                                    Meet on
                                    {{
                                        formatDate(visit.next_meeting_date)
                                    }}</span
                                >
                                <span v-else-if="visit.next_call_date"
                                    ><Phone class="inline h-3 w-3" /> Call on
                                    {{ formatDate(visit.next_call_date) }}</span
                                >
                            </span>
                        </li>
                        <li
                            v-if="!upcomingFollowups.length"
                            class="text-sm text-muted-foreground italic"
                        >
                            No upcoming follow-ups.
                        </li>
                    </ul>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Bell class="h-5 w-5 text-blue-600" />
                        Reminders / Notifications
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <ul class="space-y-3">
                        <li
                            v-for="reminder in reminders"
                            :key="reminder.id"
                            class="flex flex-col gap-1 border-b pb-2 last:border-0 last:pb-0"
                        >
                            <Link
                                :href="reminder.url"
                                class="font-medium hover:underline"
                            >
                                {{ reminder.title }}
                            </Link>
                            <span class="text-sm text-muted-foreground">
                                {{ reminder.subject }} &bull;
                                {{ formatDate(reminder.remind_at) }}
                            </span>
                        </li>
                        <li
                            v-if="!reminders.length"
                            class="text-sm text-muted-foreground italic"
                        >
                            No upcoming reminders.
                        </li>
                    </ul>
                </CardContent>
            </Card>
        </div>

        <form
            v-if="filterUsers"
            aria-label="Activity filters"
            class="flex flex-wrap items-center gap-x-3 gap-y-2"
            @submit.prevent="applyFilters"
        >
            <div class="flex w-full min-w-0 items-center gap-2 sm:w-44">
                <Label for="dashboard-user" class="sr-only">User</Label>
                <Combobox
                    id="dashboard-user"
                    v-model="filters.user_id"
                    class="min-w-0 flex-1"
                    :options="userOptions"
                    placeholder="All users"
                />
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Label
                    for="dashboard-from"
                    class="text-xs text-muted-foreground"
                    >From</Label
                >
                <Input
                    id="dashboard-from"
                    v-model="filters.from"
                    type="date"
                    class="w-auto"
                />
            </div>
            <div class="flex items-center gap-2">
                <Label for="dashboard-to" class="text-xs text-muted-foreground"
                    >To</Label
                >
                <Input
                    id="dashboard-to"
                    v-model="filters.to"
                    type="date"
                    class="w-auto"
                    :min="filters.from || undefined"
                />
            </div>
            <div class="flex items-center gap-1">
                <Button type="submit" size="sm" :disabled="filters.processing"
                    >Apply</Button
                >
                <Button
                    v-if="filters.user_id || filters.from || filters.to"
                    type="button"
                    variant="ghost"
                    size="sm"
                    :disabled="filters.processing"
                    @click="clearFilters"
                    >Clear</Button
                >
            </div>
            <div v-if="filters.hasErrors" class="basis-full space-y-1">
                <InputError :message="filters.errors.user_id" />
                <InputError :message="filters.errors.from" />
                <InputError :message="filters.errors.to" />
            </div>
        </form>

        <div
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 xl:grid-cols-6"
        >
            <StatCard
                v-for="card in statCards"
                :key="card.key"
                :label="card.label"
                :value="counts[card.key]!"
                :icon="card.icon"
                :color="card.color"
            />
        </div>

        <div
            v-if="enquiriesByStatus || enquiriesByMonth"
            class="grid grid-cols-1 gap-4 lg:grid-cols-2"
        >
            <Card v-if="enquiriesByStatus">
                <CardHeader>
                    <CardTitle>Enquiries by status</CardTitle>
                </CardHeader>
                <CardContent>
                    <DashboardDonutChart :data="donutData" />
                </CardContent>
            </Card>

            <Card v-if="enquiriesByMonth">
                <CardHeader>
                    <CardTitle>Enquiries per month</CardTitle>
                </CardHeader>
                <CardContent>
                    <DashboardBarChart :data="monthlyData" color="#2563eb" />
                </CardContent>
            </Card>
        </div>

        <Card v-if="contactsByType">
            <CardHeader>
                <CardTitle>Contacts by type</CardTitle>
            </CardHeader>
            <CardContent>
                <DashboardBarChart :data="contactsByTypeData" color="#7c3aed" />
            </CardContent>
        </Card>
    </div>
</template>
