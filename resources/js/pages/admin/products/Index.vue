<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Download,
    Eye,
    Package,
    Pencil,
    Plus,
    Table2,
    Trash2,
} from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
import { computed, ref } from 'vue';
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue';
import FilterField from '@/components/filters/FilterField.vue';
import FilterSelect from '@/components/filters/FilterSelect.vue';
import ListFilters from '@/components/filters/ListFilters.vue';
import Heading from '@/components/Heading.vue';
import MultiCombobox from '@/components/MultiCombobox.vue';
import TablePagination from '@/components/TablePagination.vue';
import Thumbnail from '@/components/Thumbnail.vue';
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
import { asFilterOptions, dateFilter, pickedFilter } from '@/lib/activeFilters';
import { formatDate } from '@/lib/utils';
import { show as showCategory } from '@/routes/product-categories';
import {
    create,
    destroy,
    edit,
    exportMethod,
    index,
    priceList,
    show,
} from '@/routes/products';
import type {
    NamedOption,
    Paginated,
    ProductFilters,
    ProductListItem,
} from '@/types';

const props = defineProps<{
    products: Paginated<ProductListItem>;
    users: NamedOption[];
    productCategories: NamedOption[];
    brands: NamedOption[];
    units: string[];
    filters: ProductFilters;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Products', href: index() }],
    },
});

const toStrings = (ids: number[] | null | undefined) => (ids ?? []).map(String);

const search = ref(props.filters.search ?? '');
const categoryIds = ref<string[]>(
    toStrings(props.filters.product_category_ids),
);
const brandIds = ref<string[]>(toStrings(props.filters.brand_ids));
const unit = ref(props.filters.unit ?? 'all');
const createdBy = ref(
    props.filters.created_by ? String(props.filters.created_by) : 'all',
);
const createdFrom = ref(props.filters.created_from ?? '');
const createdTo = ref(props.filters.created_to ?? '');

const query = computed(() => ({
    search: search.value || undefined,
    product_category_ids: categoryIds.value.length
        ? categoryIds.value
        : undefined,
    brand_ids: brandIds.value.length ? brandIds.value : undefined,
    unit: unit.value !== 'all' ? unit.value : undefined,
    created_by: createdBy.value !== 'all' ? createdBy.value : undefined,
    created_from: createdFrom.value || undefined,
    created_to: createdTo.value || undefined,
}));

const updateFilters = () => {
    router.get(index().url, query.value, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const hasActiveFilters = computed(
    () =>
        search.value !== '' ||
        categoryIds.value.length > 0 ||
        brandIds.value.length > 0 ||
        unit.value !== 'all' ||
        createdBy.value !== 'all' ||
        createdFrom.value !== '' ||
        createdTo.value !== '',
);

const userOptions = computed(() => asFilterOptions(props.users));
const categoryOptions = computed(() =>
    asFilterOptions(props.productCategories),
);
const brandOptions = computed(() => asFilterOptions(props.brands));
const unitOptions = computed(() =>
    props.units.map((unit) => ({ value: unit, label: unit })),
);

/** The folded-away filters that are switched on. */
const activeFilters = computed(() => [
    ...pickedFilter('Unit', unit, unitOptions.value),
    ...pickedFilter('Created by', createdBy, userOptions.value),
    ...dateFilter('Created from', createdFrom),
    ...dateFilter('Created to', createdTo),
]);

const clearFilters = () => {
    search.value = '';
    categoryIds.value = [];
    brandIds.value = [];
    unit.value = 'all';
    createdBy.value = 'all';
    createdFrom.value = '';
    createdTo.value = '';
    updateFilters();
};

watchDebounced(search, () => updateFilters(), { debounce: 300 });

const exportUrl = computed(() => exportMethod.url({ query: query.value }));

const deleteDialogOpen = ref(false);
const productToDelete = ref<ProductListItem | null>(null);

const confirmDelete = (product: ProductListItem) => {
    productToDelete.value = product;
    deleteDialogOpen.value = true;
};
</script>

<template>
    <Head title="Products" />

    <div class="flex flex-col space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Heading
                variant="small"
                title="Products"
                description="Manage units and offerings within each project"
            />

            <div class="flex flex-wrap items-center gap-2">
                <Button variant="outline" as-child>
                    <Link :href="priceList()"><Table2 /> Price list</Link>
                </Button>
                <Button variant="outline" as-child>
                    <a :href="exportUrl"><Download /> Export</a>
                </Button>
                <Button as-child>
                    <Link :href="create()"><Plus /> New product</Link>
                </Button>
            </div>
        </div>

        <Card>
            <CardHeader class="border-b">
                <ListFilters
                    v-model:search="search"
                    search-placeholder="Search by name or code…"
                    :active="activeFilters"
                    :clearable="hasActiveFilters"
                    @change="updateFilters"
                    @clear="clearFilters"
                    ><template #quick
                        ><MultiCombobox
                            v-model="categoryIds"
                            placeholder="All categories"
                            data-test="category-filter"
                            :options="categoryOptions"
                            @update:model-value="updateFilters" /><MultiCombobox
                            v-model="brandIds"
                            placeholder="All brands"
                            :options="brandOptions"
                            @update:model-value="updateFilters" /></template
                    ><FilterField label="Unit"
                        ><FilterSelect
                            v-model="unit"
                            :options="unitOptions"
                            all-label="All units"
                            @change="updateFilters" /></FilterField
                    ><FilterField label="Created by"
                        ><FilterSelect
                            v-model="createdBy"
                            :options="userOptions"
                            all-label="All creators"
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
                ></ListFilters>
            </CardHeader>
            <CardContent>
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="w-12">S.No.</TableHead>
                            <TableHead class="w-32">Code</TableHead>
                            <TableHead>Name</TableHead>
                            <TableHead>Category</TableHead>
                            <TableHead>Brand</TableHead>
                            <TableHead class="w-16">Unit</TableHead>
                            <TableHead class="text-right">Priced in</TableHead>
                            <TableHead>Created</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="(product, index) in products.data"
                            :key="product.id"
                        >
                            <TableCell
                                class="font-medium text-muted-foreground"
                            >
                                {{ (products.from ?? 1) + index }}
                            </TableCell>
                            <TableCell
                                class="font-mono text-xs text-muted-foreground"
                            >
                                {{ product.code ?? '—' }}
                            </TableCell>
                            <TableCell class="font-medium">
                                <div class="flex items-center gap-3">
                                    <Thumbnail
                                        :fallback-icon="Package"
                                        :src="product.image_url"
                                        :name="product.name"
                                    />
                                    <Link
                                        :href="show(product.id)"
                                        class="font-semibold text-foreground hover:underline"
                                    >
                                        {{ product.name }}
                                    </Link>
                                    <Badge
                                        v-if="!product.is_active"
                                        variant="secondary"
                                    >
                                        Inactive
                                    </Badge>
                                </div>
                            </TableCell>
                            <TableCell>
                                <Link
                                    :href="
                                        showCategory(
                                            product.product_category.id,
                                        )
                                    "
                                    class="hover:underline"
                                >
                                    {{ product.product_category.name }}
                                </Link>
                            </TableCell>
                            <TableCell>{{
                                product.brand?.name ?? '—'
                            }}</TableCell>
                            <TableCell class="text-muted-foreground">
                                {{ product.unit ?? '—' }}
                            </TableCell>
                            <TableCell class="text-right tabular-nums">
                                {{ product.branch_prices_count ?? 0 }}
                                <span class="text-xs text-muted-foreground">
                                    {{
                                        product.branch_prices_count === 1
                                            ? 'branch'
                                            : 'branches'
                                    }}
                                </span>
                            </TableCell>
                            <TableCell>
                                <div class="text-sm">
                                    {{ formatDate(product.created_at) }}
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{ product.creator?.name ?? '—' }}
                                </div>
                            </TableCell>
                            <TableCell class="space-x-1.5 text-right">
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    as-child
                                    class="bg-blue-50 text-blue-600 hover:bg-blue-100 hover:text-blue-800 dark:bg-blue-950/30 dark:text-blue-400 dark:hover:bg-blue-900/40 dark:hover:text-blue-300"
                                    :aria-label="`View ${product.name}`"
                                    :data-test="`view-product-${product.id}`"
                                >
                                    <Link :href="show(product.id)">
                                        <Eye class="h-4 w-4" />
                                    </Link>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    as-child
                                    class="bg-amber-50 text-amber-600 hover:bg-amber-100 hover:text-amber-800 dark:bg-amber-950/30 dark:text-amber-400 dark:hover:bg-amber-900/40 dark:hover:text-amber-300"
                                    :aria-label="`Edit ${product.name}`"
                                    :data-test="`edit-product-${product.id}`"
                                >
                                    <Link :href="edit(product.id)">
                                        <Pencil class="h-4 w-4" />
                                    </Link>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    class="bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-800 dark:bg-red-950/30 dark:text-red-400 dark:hover:bg-red-900/40 dark:hover:text-red-300"
                                    :aria-label="`Delete ${product.name}`"
                                    :data-test="`delete-product-${product.id}`"
                                    @click="confirmDelete(product)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="products.data.length === 0">
                            <TableCell
                                :colspan="9"
                                class="text-center text-muted-foreground"
                            >
                                No products match these filters.
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <TablePagination :links="products.links" />
    </div>

    <ConfirmDeleteModal
        :open="deleteDialogOpen"
        title="Delete product"
        :description="`This will permanently delete “${productToDelete?.name}”.`"
        :delete-url="productToDelete ? destroy.url(productToDelete.id) : null"
        @update:open="deleteDialogOpen = $event"
    />
</template>
