<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    Building,
    Building2,
    ClipboardList,
    HardHat,
    IdCard,
    Package,
    Users,
    Bell,
    CalendarClock,
    CalendarDays,
} from '@lucide/vue';
import { computed } from 'vue';
import DashboardBarChart from '@/components/charts/DashboardBarChart.vue';
import DashboardDonutChart from '@/components/charts/DashboardDonutChart.vue';
import Combobox from '@/components/Combobox.vue';
import DashboardListCard from '@/components/dashboard/DashboardListCard.vue';
import FollowUpItem from '@/components/dashboard/FollowUpItem.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import StatCard from '@/components/StatCard.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate } from '@/lib/utils';
import { dashboard } from '@/routes';
import { index as remindersIndex } from '@/routes/reminders';
import { index as visitReportsIndex } from '@/routes/visit-reports';
import type { FollowUp, FollowUpList, Notifications } from '@/types';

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
    todayFollowups: FollowUpList;
    upcomingFollowups: FollowUpList;
    reminders: Notifications;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

const permissions = computed(() => usePage().props.auth.permissions);

const allFollowUpsHref = computed(() =>
    permissions.value.includes('visit-reports.view')
        ? visitReportsIndex.url({
              query: {
                  upcoming_followup: 1,
                  user_id: usePage().props.auth.user.id,
              },
          })
        : undefined,
);

/** The list arrives soonest first, so each day's follow-ups are together. */
const upcomingDays = computed(() => {
    const days: { date: string; items: FollowUp[] }[] = [];

    for (const followUp of props.upcomingFollowups.items) {
        if (days.at(-1)?.date !== followUp.due_on) {
            days.push({ date: followUp.due_on, items: [] });
        }

        days.at(-1)!.items.push(followUp);
    }

    return days;
});

/** "Sat, 26 Dec", with the year only when it is not this one. */
const dayLabel = (date: string) =>
    new Date(date).toLocaleDateString('en-GB', {
        timeZone: 'UTC',
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        year:
            new Date(date).getUTCFullYear() === new Date().getFullYear()
                ? undefined
                : 'numeric',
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

        <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-3">
            <DashboardListCard
                name="today-follow-ups"
                title="Today's Follow-ups"
                :icon="CalendarDays"
                color="#059669"
                :total="todayFollowups.total"
                empty-text="No follow-ups for today."
            >
                <ul>
                    <FollowUpItem
                        v-for="followUp in todayFollowups.items"
                        :key="followUp.id"
                        :follow-up="followUp"
                    />
                </ul>
            </DashboardListCard>

            <DashboardListCard
                name="upcoming-follow-ups"
                title="Upcoming Follow-ups"
                :icon="CalendarClock"
                color="#d97706"
                :total="upcomingFollowups.total"
                empty-text="No upcoming follow-ups."
                :view-all-href="allFollowUpsHref"
            >
                <section v-for="day in upcomingDays" :key="day.date">
                    <h3
                        class="sticky top-0 z-10 border-b bg-muted px-4 py-1.5 text-xs font-medium text-muted-foreground"
                    >
                        {{ dayLabel(day.date) }}
                    </h3>
                    <ul class="border-b">
                        <FollowUpItem
                            v-for="followUp in day.items"
                            :key="followUp.id"
                            :follow-up="followUp"
                        />
                    </ul>
                </section>
            </DashboardListCard>

            <DashboardListCard
                name="reminders"
                title="Reminders"
                :icon="Bell"
                color="#2563eb"
                :total="reminders.total"
                empty-text="No reminders due."
                :view-all-href="
                    permissions.includes('reminders.view')
                        ? remindersIndex.url()
                        : undefined
                "
            >
                <ul>
                    <li
                        v-for="reminder in reminders.items"
                        :key="reminder.id"
                        class="border-b px-4 py-3 last:border-0"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <component
                                :is="reminder.url ? Link : 'span'"
                                :href="reminder.url ?? undefined"
                                class="min-w-0 text-sm font-medium break-words"
                                :class="{ 'hover:underline': reminder.url }"
                            >
                                {{ reminder.title }}
                            </component>
                            <Badge
                                v-if="new Date(reminder.remind_at) < new Date()"
                                variant="destructive"
                            >
                                Overdue
                            </Badge>
                        </div>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            <template v-if="reminder.subject">
                                {{ reminder.subject }} &bull;
                            </template>
                            {{ formatDate(reminder.remind_at) }}
                        </p>
                    </li>
                </ul>
            </DashboardListCard>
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
