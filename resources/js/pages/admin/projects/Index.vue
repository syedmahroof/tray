<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Eye,
    Pencil,
    Plus,
    Trash2,
    Building2,
    PencilRuler,
    Loader,
    CircleCheckBig,
    BarChart3,
    Download,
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
import ProductCombobox from '@/components/ProductCombobox.vue';
import RouteLocationFilters from '@/components/RouteLocationFilters.vue';
import StatCard from '@/components/StatCard.vue';
import TablePagination from '@/components/TablePagination.vue';
import { Badge } from '@/components/ui/badge';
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
    products as searchProducts,
    show,
} from '@/routes/projects';
import type {
    FilterDistrict,
    FilterState,
    Filters,
    LocationWithDistrict,
    NamedOption,
    Paginated,
    ProductPickerOption,
    ProjectListItem,
    Route,
} from '@/types';

const props = defineProps<{
    projects: Paginated<ProjectListItem>;
    countries: NamedOption[];
    states: FilterState[];
    districts: FilterDistrict[];
    locations: LocationWithDistrict[];
    routes: Route[];
    builders: NamedOption[];
    projectCategories: NamedOption[];
    selectedProduct: ProductPickerOption | null;
    statuses: string[];
    users: NamedOption[];
    stats: {
        total: number;
        planning: number;
        ongoing: number;
        completed: number;
    };
    branches: NamedOption[];
    filters: Filters & {
        branch_id?: string | number;
        builder_id?: string | number;
        project_category_id?: string | number;
        status?: string;
        product_id?: string | number;
        assignee_id?: string | number;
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
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Projects', href: index() }],
    },
});

const search = ref(props.filters.search ?? '');
const branchId = ref(
    props.filters.branch_id ? String(props.filters.branch_id) : 'all',
);
const builderId = ref(
    props.filters.builder_id ? String(props.filters.builder_id) : 'all',
);
const categoryId = ref(
    props.filters.project_category_id
        ? String(props.filters.project_category_id)
        : 'all',
);
const status = ref(props.filters.status ?? 'all');
const productId = ref(
    props.filters.product_id ? String(props.filters.product_id) : 'all',
);
const selectedProduct = ref<ProductPickerOption | null>(props.selectedProduct);
const assigneeId = ref(
    props.filters.assignee_id ? String(props.filters.assignee_id) : 'all',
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
            builder_id: builderId.value !== 'all' ? builderId.value : undefined,
            project_category_id:
                categoryId.value !== 'all' ? categoryId.value : undefined,
            status: status.value !== 'all' ? status.value : undefined,
            product_id: productId.value !== 'all' ? productId.value : undefined,
            assignee_id:
                assigneeId.value !== 'all' ? assigneeId.value : undefined,
            created_by: createdBy.value !== 'all' ? createdBy.value : undefined,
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

const searchProductsUrl = (query: { search: string; page: number }) =>
    searchProducts.url({ query });

/** Filter by the picked product, or by none when cleared. */
const selectProduct = (product: ProductPickerOption | null) => {
    selectedProduct.value = product;
    productId.value = product ? String(product.id) : 'all';
    updateFilters();
};

const hasActiveFilters = computed(
    () =>
        branchId.value !== 'all' ||
        search.value !== '' ||
        builderId.value !== 'all' ||
        categoryId.value !== 'all' ||
        status.value !== 'all' ||
        productId.value !== 'all' ||
        assigneeId.value !== 'all' ||
        createdBy.value !== 'all' ||
        createdFrom.value !== '' ||
        createdTo.value !== '' ||
        noVisitWithin.value !== 'all' ||
        rateTier.value !== 'all' ||
        placeIsActive.value,
);

const userOptions = computed(() => asFilterOptions(props.users));
const noVisitOptions = [...noVisitPeriodOptions];
const builderOptions = computed(() => asFilterOptions(props.builders));
const categoryOptions = computed(() =>
    asFilterOptions(props.projectCategories),
);
const statusOptions = computed(() =>
    props.statuses.map((value) => ({
        value,
        label: value.charAt(0).toUpperCase() + value.slice(1),
    })),
);

/** The folded-away filters that are switched on. */
const activeFilters = computed(() => [
    ...pickedFilter('Category', categoryId, categoryOptions.value),
    ...(productId.value !== 'all'
        ? [
              {
                  label: 'Product',
                  value: selectedProduct.value?.name ?? productId.value,
                  clear: () => {
                      selectedProduct.value = null;
                      productId.value = 'all';
                  },
              },
          ]
        : []),
    ...pickedFilter('Branch', branchId, asFilterOptions(props.branches)),
    ...pickedFilter('Assigned to', assigneeId, userOptions.value),
    ...pickedFilter('Created by', createdBy, userOptions.value),
    ...pickedFilter('Not visited in', noVisitWithin, noVisitOptions),
    ...dateFilter('Created from', createdFrom),
    ...dateFilter('Created to', createdTo),
    ...pickedFilter('Customer type', rateTier, RATE_TIER_OPTIONS),
    ...activePlaces(props),
]);

const clearFilters = () => {
    branchId.value = 'all';
    search.value = '';
    builderId.value = 'all';
    categoryId.value = 'all';
    status.value = 'all';
    productId.value = 'all';
    selectedProduct.value = null;
    assigneeId.value = 'all';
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
            builder_id: builderId.value !== 'all' ? builderId.value : undefined,
            project_category_id:
                categoryId.value !== 'all' ? categoryId.value : undefined,
            status: status.value !== 'all' ? status.value : undefined,
            product_id: productId.value !== 'all' ? productId.value : undefined,
            assignee_id:
                assigneeId.value !== 'all' ? assigneeId.value : undefined,
            created_by: createdBy.value !== 'all' ? createdBy.value : undefined,
            created_from: createdFrom.value || undefined,
            created_to: createdTo.value || undefined,
            no_visit_within:
                noVisitWithin.value !== 'all' ? noVisitWithin.value : undefined,
            rate_tier: rateTier.value !== 'all' ? rateTier.value : undefined,
            ...placeQuery.value,
        },
    }),
);

const statusVariant = (status: string) => {
    if (status === 'completed') {
        return 'default' as const;
    }

    if (status === 'ongoing') {
        return 'outline' as const;
    }

    return 'secondary' as const;
};

const statCards = computed(() => [
    {
        key: 'total',
        label: 'Total Projects',
        value: props.stats.total,
        icon: Building2,
        color: '#4f46e5',
    },
    {
        key: 'planning',
        label: 'Planning',
        value: props.stats.planning,
        icon: PencilRuler,
        color: '#7c3aed',
    },
    {
        key: 'ongoing',
        label: 'Ongoing',
        value: props.stats.ongoing,
        icon: Loader,
        color: '#ca8a04',
    },
    {
        key: 'completed',
        label: 'Completed',
        value: props.stats.completed,
        icon: CircleCheckBig,
        color: '#16a34a',
    },
]);

const deleteDialogOpen = ref(false);
const projectToDelete = ref<ProjectListItem | null>(null);

const confirmDelete = (project: ProjectListItem) => {
    projectToDelete.value = project;
    deleteDialogOpen.value = true;
};
</script>

<template>
    <Head title="Projects" />

    <div class="flex flex-col space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Heading
                variant="small"
                title="Projects"
                description="Manage real-estate projects across builders"
            />

            <div class="flex flex-wrap items-center gap-2">
                <Button variant="outline" as-child>
                    <a :href="exportUrl"><Download /> Export</a>
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="analyticsShow('projects')"
                        ><BarChart3 /> Analytics</Link
                    >
                </Button>
                <Button as-child>
                    <Link :href="create()"><Plus /> New project</Link>
                </Button>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <StatCard
                v-for="card in statCards"
                :key="card.key"
                :label="card.label"
                :value="card.value"
                :icon="card.icon"
                :color="card.color"
            />
        </div>

        <Card>
            <CardHeader class="border-b">
                <ListFilters
                    v-model:search="search"
                    search-placeholder="Search projects…"
                    :active="activeFilters"
                    :clearable="hasActiveFilters"
                    @change="updateFilters"
                    @clear="clearFilters"
                    ><template #quick
                        ><FilterSelect
                            v-model="builderId"
                            :options="builderOptions"
                            all-label="All builders"
                            @change="updateFilters" /><FilterSelect
                            v-model="status"
                            :options="statusOptions"
                            all-label="All statuses"
                            @change="updateFilters" /></template
                    ><FilterField label="Category"
                        ><FilterSelect
                            v-model="categoryId"
                            :options="categoryOptions"
                            all-label="All categories"
                            @change="updateFilters" /></FilterField
                    ><FilterField label="Product"
                        ><div data-test="product-filter">
                            <ProductCombobox
                                :model-value="
                                    productId !== 'all' ? productId : undefined
                                "
                                :selected="selectedProduct ?? undefined"
                                :search-url="searchProductsUrl"
                                placeholder="All products"
                                content-class="w-[28rem] max-w-[90vw]"
                                @select="selectProduct"
                            /></div></FilterField
                    ><BranchFilter
                        v-model="branchId"
                        :branches="branches"
                        labelled
                        @change="updateFilters" /><FilterField
                        label="Assigned to"
                        ><FilterSelect
                            v-model="assigneeId"
                            :options="userOptions"
                            all-label="All assignees"
                            @change="updateFilters" /></FilterField
                    ><FilterField label="Created by"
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
                            <TableHead>Builder</TableHead>
                            <TableHead>Location</TableHead>
                            <TableHead>Address</TableHead>
                            <TableHead>Category</TableHead>
                            <TableHead>Customer type</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Assigned to</TableHead>
                            <TableHead>Created</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="(project, index) in projects.data"
                            :key="project.id"
                        >
                            <TableCell
                                class="font-medium text-muted-foreground"
                            >
                                {{ (projects.from ?? 1) + index }}
                            </TableCell>
                            <TableCell class="font-medium">
                                <Link
                                    :href="show(project.id)"
                                    class="font-semibold text-foreground hover:underline"
                                >
                                    {{ project.name }}
                                </Link>
                            </TableCell>
                            <TableCell>{{ project.builder?.name }}</TableCell>
                            <TableCell
                                :data-test="`project-location-${project.id}`"
                            >
                                <div class="text-sm">
                                    {{
                                        project.location_master?.name ??
                                        project.location ??
                                        '—'
                                    }}
                                </div>
                                <div
                                    v-if="project.district"
                                    class="text-xs text-muted-foreground"
                                >
                                    {{ project.district.name }}
                                </div>
                            </TableCell>
                            <TableCell>
                                <ClippedText :text="project.address" />
                            </TableCell>
                            <TableCell>{{
                                project.project_category?.name
                            }}</TableCell>
                            <TableCell>{{
                                project.rate_tier ?? '—'
                            }}</TableCell>
                            <TableCell>
                                <Badge
                                    :variant="statusVariant(project.status)"
                                    class="capitalize"
                                >
                                    {{ project.status }}
                                </Badge>
                            </TableCell>
                            <TableCell>{{
                                project.assignee?.name ?? '—'
                            }}</TableCell>
                            <TableCell>
                                <div class="text-sm">
                                    {{ formatDate(project.created_at) }}
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{ project.creator?.name ?? '—' }}
                                </div>
                            </TableCell>
                            <TableCell class="space-x-1.5 text-right">
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    as-child
                                    class="bg-blue-50 text-blue-600 hover:bg-blue-100 hover:text-blue-800 dark:bg-blue-950/30 dark:text-blue-400 dark:hover:bg-blue-900/40 dark:hover:text-blue-300"
                                    :aria-label="`View ${project.name}`"
                                    :data-test="`view-project-${project.id}`"
                                >
                                    <Link :href="show(project.id)">
                                        <Eye class="h-4 w-4" />
                                    </Link>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    as-child
                                    class="bg-amber-50 text-amber-600 hover:bg-amber-100 hover:text-amber-800 dark:bg-amber-950/30 dark:text-amber-400 dark:hover:bg-amber-900/40 dark:hover:text-amber-300"
                                    :aria-label="`Edit ${project.name}`"
                                    :data-test="`edit-project-${project.id}`"
                                >
                                    <Link :href="edit(project.id)">
                                        <Pencil class="h-4 w-4" />
                                    </Link>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    class="bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-800 dark:bg-red-950/30 dark:text-red-400 dark:hover:bg-red-900/40 dark:hover:text-red-300"
                                    :aria-label="`Delete ${project.name}`"
                                    :data-test="`delete-project-${project.id}`"
                                    @click="confirmDelete(project)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="projects.data.length === 0">
                            <TableCell
                                :colspan="11"
                                class="text-center text-muted-foreground"
                            >
                                No projects yet.
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <TablePagination :links="projects.links" />
    </div>

    <ConfirmDeleteModal
        :open="deleteDialogOpen"
        title="Delete project"
        :description="`This will permanently delete “${projectToDelete?.name}”.`"
        :delete-url="projectToDelete ? destroy.url(projectToDelete.id) : null"
        @update:open="deleteDialogOpen = $event"
    />
</template>
