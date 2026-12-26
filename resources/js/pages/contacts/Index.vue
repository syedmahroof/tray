<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    Eye,
    Phone,
    Pencil,
    Plus,
    Trash2,
    CalendarDays,
    Download,
    BarChart3,
    Users,
    UserRoundCheck,
    UserRoundX,
} from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
import { computed, ref } from 'vue';
import BranchFilter from '@/components/BranchFilter.vue';
import ClippedText from '@/components/ClippedText.vue';
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue';
import FilterField from '@/components/filters/FilterField.vue';
import FilterSelect from '@/components/filters/FilterSelect.vue';
import ListFilters from '@/components/filters/ListFilters.vue';
import Heading from '@/components/Heading.vue';
import PhoneLink from '@/components/PhoneLink.vue';
import RouteLocationFilters from '@/components/RouteLocationFilters.vue';
import StatCard from '@/components/StatCard.vue';
import TablePagination from '@/components/TablePagination.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useRouteLocationFilters } from '@/composables/useRouteLocationFilters';
import { asFilterOptions, dateFilter, pickedFilter } from '@/lib/activeFilters';
import { RATE_TIER_OPTIONS } from '@/lib/products';
import { formatDate } from '@/lib/utils';
import { noVisitPeriodOptions } from '@/lib/visitFilters';
import { show as analyticsShow } from '@/routes/analytics';
import {
    create,
    destroy,
    edit,
    exportMethod,
    index,
    show,
} from '@/routes/contacts';
import type {
    ContactListItem,
    FilterDistrict,
    FilterState,
    Filters,
    LocationWithDistrict,
    NamedOption,
    Paginated,
    Route,
} from '@/types';

const props = defineProps<{
    contacts: Paginated<ContactListItem>;
    countries: NamedOption[];
    states: FilterState[];
    districts: FilterDistrict[];
    locations: LocationWithDistrict[];
    routes: Route[];
    contactTypes: NamedOption[];
    users: NamedOption[];
    branches: NamedOption[];
    filters: Filters & {
        branch_id?: string | number;
        contact_type_id?: string | number;
        assigned_to?: string | number;
        created_by?: string | number;
        created_from?: string;
        created_to?: string;
        no_visit_within?: string;
        country_id?: string | number;
        state_id?: string | number;
        district_id?: string | number;
        location_id?: string | number;
        route_id?: string | number;
        rate_tier?: string;
    };
    stats: {
        total: number;
        unassigned: number;
        newThisMonth: number;
        typesBreakdown: { label: string; value: number }[];
    };
}>();

const isSuperAdmin = computed(() =>
    usePage().props.auth.roles.includes('Super Admin'),
);

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Contacts', href: index() }],
    },
});

const search = ref(props.filters.search ?? '');
const branchId = ref(
    props.filters.branch_id ? String(props.filters.branch_id) : 'all',
);
const contactTypeId = ref(
    props.filters.contact_type_id
        ? String(props.filters.contact_type_id)
        : 'all',
);
const assignedTo = ref(
    props.filters.assigned_to ? String(props.filters.assigned_to) : 'all',
);
const createdBy = ref(
    props.filters.created_by ? String(props.filters.created_by) : 'all',
);
const createdFrom = ref(props.filters.created_from ?? '');
const createdTo = ref(props.filters.created_to ?? '');
const noVisitWithin = ref(props.filters.no_visit_within ?? 'all');
const rateTier = ref(props.filters.rate_tier ?? 'all');
const { place, placeQuery, placeIsActive, activePlaces, resetPlace } =
    useRouteLocationFilters(props.filters);

const updateFilters = () => {
    router.get(
        window.location.pathname,
        {
            search: search.value || undefined,
            branch_id: branchId.value !== 'all' ? branchId.value : undefined,
            contact_type_id:
                contactTypeId.value !== 'all' ? contactTypeId.value : undefined,
            assigned_to:
                assignedTo.value !== 'all' ? assignedTo.value : undefined,
            created_by:
                isSuperAdmin.value && createdBy.value !== 'all'
                    ? createdBy.value
                    : undefined,
            created_from: createdFrom.value || undefined,
            created_to: createdTo.value || undefined,
            no_visit_within:
                noVisitWithin.value !== 'all' ? noVisitWithin.value : undefined,
            rate_tier: rateTier.value !== 'all' ? rateTier.value : undefined,
            ...placeQuery.value,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
};

const hasActiveFilters = computed(
    () =>
        branchId.value !== 'all' ||
        search.value !== '' ||
        contactTypeId.value !== 'all' ||
        assignedTo.value !== 'all' ||
        (isSuperAdmin.value && createdBy.value !== 'all') ||
        createdFrom.value !== '' ||
        createdTo.value !== '' ||
        noVisitWithin.value !== 'all' ||
        rateTier.value !== 'all' ||
        placeIsActive.value,
);

const userOptions = computed(() => asFilterOptions(props.users));
const noVisitOptions = [...noVisitPeriodOptions];
const typeOptions = computed(() => asFilterOptions(props.contactTypes));

/** The folded-away filters that are switched on. */
const activeFilters = computed(() => [
    ...pickedFilter('Branch', branchId, asFilterOptions(props.branches)),
    ...(isSuperAdmin.value
        ? pickedFilter('Created by', createdBy, userOptions.value)
        : []),
    ...pickedFilter('Not visited in', noVisitWithin, noVisitOptions),
    ...dateFilter('Created from', createdFrom),
    ...dateFilter('Created to', createdTo),
    ...pickedFilter('Customer type', rateTier, RATE_TIER_OPTIONS),
    ...activePlaces(props),
]);

const clearFilters = () => {
    branchId.value = 'all';
    search.value = '';
    contactTypeId.value = 'all';
    assignedTo.value = 'all';
    createdBy.value = 'all';
    createdFrom.value = '';
    createdTo.value = '';
    noVisitWithin.value = 'all';
    rateTier.value = 'all';
    resetPlace();
    updateFilters();
};

watchDebounced(search, () => updateFilters(), { debounce: 300 });

const exportUrl = computed(() =>
    exportMethod.url({
        query: {
            search: search.value || undefined,
            branch_id: branchId.value !== 'all' ? branchId.value : undefined,
            contact_type_id:
                contactTypeId.value !== 'all' ? contactTypeId.value : undefined,
            assigned_to:
                assignedTo.value !== 'all' ? assignedTo.value : undefined,
            created_by:
                isSuperAdmin.value && createdBy.value !== 'all'
                    ? createdBy.value
                    : undefined,
            created_from: createdFrom.value || undefined,
            created_to: createdTo.value || undefined,
            no_visit_within:
                noVisitWithin.value !== 'all' ? noVisitWithin.value : undefined,
            rate_tier: rateTier.value !== 'all' ? rateTier.value : undefined,
            ...placeQuery.value,
        },
    }),
);

const deleteDialogOpen = ref(false);
const contactToDelete = ref<ContactListItem | null>(null);

const confirmDelete = (contact: ContactListItem) => {
    contactToDelete.value = contact;
    deleteDialogOpen.value = true;
};
</script>

<template>
    <Head title="Contacts" />

    <div class="flex flex-col space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Heading
                variant="small"
                title="Contacts"
                description="Manage leads and customers"
            />

            <div class="flex flex-wrap items-center gap-2">
                <Button variant="outline" as-child>
                    <Link :href="analyticsShow('contacts')"
                        ><BarChart3 class="h-4 w-4" /> Analytics</Link
                    >
                </Button>
                <Button variant="outline" as-child>
                    <a :href="exportUrl"><Download /> Export</a>
                </Button>
                <Button as-child>
                    <Link :href="create()"><Plus /> New contact</Link>
                </Button>
            </div>
        </div>

        <!-- Stat Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard
                label="Total Contacts"
                :value="stats.total"
                :icon="Users"
                color="#2563eb"
            />
            <StatCard
                label="Unassigned"
                :value="stats.unassigned"
                :icon="UserRoundX"
                color="#ea580c"
            />
            <StatCard
                label="New This Month"
                :value="stats.newThisMonth"
                :icon="CalendarDays"
                color="#16a34a"
            />
            <StatCard
                v-for="typeStat in stats.typesBreakdown.slice(0, 1)"
                :key="typeStat.label"
                :label="typeStat.label"
                :value="typeStat.value"
                :icon="UserRoundCheck"
                color="#db2777"
            />
            <StatCard
                v-if="stats.typesBreakdown.length === 0"
                label="Leads"
                :value="0"
                :icon="UserRoundCheck"
                color="#db2777"
            />
        </div>

        <Card>
            <CardHeader class="border-b">
                <ListFilters
                    v-model:search="search"
                    search-placeholder="Search contacts…"
                    :active="activeFilters"
                    :clearable="hasActiveFilters"
                    @change="updateFilters"
                    @clear="clearFilters"
                    ><template #quick
                        ><FilterSelect
                            v-model="contactTypeId"
                            :options="typeOptions"
                            all-label="All types"
                            @change="updateFilters" /><FilterSelect
                            v-model="assignedTo"
                            :options="userOptions"
                            all-label="All assignees"
                            @change="updateFilters" /></template
                    ><BranchFilter
                        v-model="branchId"
                        :branches="branches"
                        labelled
                        @change="updateFilters" /><FilterField
                        v-if="isSuperAdmin"
                        label="Created by"
                        ><FilterSelect
                            v-model="createdBy"
                            :options="userOptions"
                            all-label="All creators"
                            @change="updateFilters" /></FilterField
                    ><FilterField label="Not visited in"
                        ><FilterSelect
                            v-model="noVisitWithin"
                            :options="noVisitOptions"
                            all-label="Any visit status"
                            @change="updateFilters" /></FilterField
                    ><FilterField label="Created from"
                        ><Input
                            v-model="createdFrom"
                            type="date"
                            aria-label="Created from"
                            @change="updateFilters" /></FilterField
                    ><FilterField label="Created to"
                        ><Input
                            v-model="createdTo"
                            type="date"
                            aria-label="Created to"
                            @change="updateFilters" /></FilterField
                    ><FilterField label="Customer type"
                        ><FilterSelect
                            v-model="rateTier"
                            :options="RATE_TIER_OPTIONS"
                            all-label="All customer types"
                            data-test="rate-tier-filter"
                            @change="updateFilters" /></FilterField
                    ><RouteLocationFilters
                        v-model="place"
                        :countries="countries"
                        :states="states"
                        :districts="districts"
                        :locations="locations"
                        :routes="routes"
                        @change="updateFilters"
                /></ListFilters>
            </CardHeader>
            <CardContent>
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="w-12">S.No.</TableHead>
                            <TableHead>Name</TableHead>
                            <TableHead>Type</TableHead>
                            <TableHead>Customer type</TableHead>
                            <TableHead>Contact</TableHead>
                            <TableHead>Location</TableHead>
                            <TableHead>Address</TableHead>
                            <TableHead>Assigned to</TableHead>
                            <TableHead>Created</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="(contact, index) in contacts.data"
                            :key="contact.id"
                        >
                            <TableCell
                                class="font-medium text-muted-foreground"
                            >
                                {{ (contacts.from ?? 1) + index }}
                            </TableCell>
                            <TableCell class="font-medium">
                                <Link
                                    :href="show(contact.id)"
                                    class="hover:underline"
                                >
                                    {{ contact.name }}
                                </Link>
                            </TableCell>
                            <TableCell>{{
                                contact.contact_type.name
                            }}</TableCell>
                            <TableCell>{{
                                contact.rate_tier ?? '—'
                            }}</TableCell>
                            <TableCell>
                                <div><PhoneLink :phone="contact.phone" /></div>
                                <div class="text-sm text-muted-foreground">
                                    {{ contact.email ?? '' }}
                                </div>
                            </TableCell>
                            <TableCell>
                                <div>{{ contact.location?.name ?? '—' }}</div>
                                <div
                                    v-if="contact.district"
                                    class="text-xs text-muted-foreground"
                                >
                                    {{ contact.district.name }}
                                </div>
                            </TableCell>
                            <TableCell>
                                <ClippedText :text="contact.address" />
                            </TableCell>
                            <TableCell>{{
                                contact.assignee?.name ?? '—'
                            }}</TableCell>
                            <TableCell>
                                <div class="text-sm">
                                    {{ formatDate(contact.created_at) }}
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{ contact.creator?.name ?? '—' }}
                                </div>
                            </TableCell>
                            <TableCell class="space-x-1.5 text-right">
                                <Button
                                    v-if="contact.phone"
                                    variant="ghost"
                                    size="sm"
                                    as-child
                                    class="bg-green-50 text-green-600 hover:bg-green-100 hover:text-green-800 dark:bg-green-950/30 dark:text-green-400 dark:hover:bg-green-900/40 dark:hover:text-green-300"
                                    :aria-label="`Call ${contact.name}`"
                                    :data-test="`call-contact-${contact.id}`"
                                >
                                    <a
                                        :href="`tel:${contact.phone.replace(/[^\d+]/g, '')}`"
                                    >
                                        <Phone class="h-4 w-4" />
                                    </a>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    as-child
                                    class="bg-blue-50 text-blue-600 hover:bg-blue-100 hover:text-blue-800 dark:bg-blue-950/30 dark:text-blue-400 dark:hover:bg-blue-900/40 dark:hover:text-blue-300"
                                    :aria-label="`View ${contact.name}`"
                                    :data-test="`view-contact-${contact.id}`"
                                >
                                    <Link :href="show(contact.id)">
                                        <Eye class="h-4 w-4" />
                                    </Link>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    as-child
                                    class="bg-amber-50 text-amber-600 hover:bg-amber-100 hover:text-amber-800 dark:bg-amber-950/30 dark:text-amber-400 dark:hover:bg-amber-900/40 dark:hover:text-amber-300"
                                    :aria-label="`Edit ${contact.name}`"
                                    :data-test="`edit-contact-${contact.id}`"
                                >
                                    <Link :href="edit(contact.id)">
                                        <Pencil class="h-4 w-4" />
                                    </Link>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    class="bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-800 dark:bg-red-950/30 dark:text-red-400 dark:hover:bg-red-900/40 dark:hover:text-red-300"
                                    :aria-label="`Delete ${contact.name}`"
                                    :data-test="`delete-contact-${contact.id}`"
                                    @click="confirmDelete(contact)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="contacts.data.length === 0">
                            <TableCell
                                :colspan="10"
                                class="text-center text-muted-foreground"
                            >
                                No contacts yet.
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <TablePagination :links="contacts.links" />
    </div>

    <ConfirmDeleteModal
        :open="deleteDialogOpen"
        title="Delete contact"
        :description="`This will permanently delete “${contactToDelete?.name}”.`"
        :delete-url="contactToDelete ? destroy.url(contactToDelete.id) : null"
        @update:open="deleteDialogOpen = $event"
    />
</template>
