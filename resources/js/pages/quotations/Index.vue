<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ChartColumn,
    CircleCheckBig,
    CornerDownRight,
    Download,
    Eye,
    FileText,
    Mail,
    Pencil,
    Plus,
    Printer,
    Search,
    Send,
    Trash2,
    User,
    X,
    PencilLine,
} from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
import { computed, ref } from 'vue';
import BranchFilter from '@/components/BranchFilter.vue';
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue';
import Heading from '@/components/Heading.vue';
import QuotationStatusBadge from '@/components/QuotationStatusBadge.vue';
import StatCard from '@/components/StatCard.vue';
import TablePagination from '@/components/TablePagination.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDate } from '@/lib/utils';
import { show as analyticsShow } from '@/routes/analytics';
import {
    create,
    destroy,
    edit,
    email as emailRoute,
    exportMethod,
    index,
    pdf,
    print,
    show,
} from '@/routes/quotations';
import type {
    Filters,
    NamedOption,
    Paginated,
    QuotationListItem,
} from '@/types';

/**
 * Who the quotation is for: the customer, else the contact, builder or project.
 */
function partyName(quotation: QuotationListItem): string | null {
    return (
        quotation.customer?.name ??
        quotation.contact?.name ??
        quotation.builder?.name ??
        quotation.project?.name ??
        null
    );
}

const props = defineProps<{
    quotations: Paginated<QuotationListItem>;
    statuses: string[];
    users: NamedOption[];
    stats: {
        total: number;
        draft: number;
        sent: number;
        accepted: number;
    };
    branches: NamedOption[];
    filters: Filters & {
        branch_id?: string | number;
        status?: string;
        created_by?: string | number;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Quotations', href: index() }],
    },
});

/**
 * Whether the row sits under a later version of the same quotation.
 */
function isOlderVersion(index: number): boolean {
    const quotation = props.quotations.data[index];
    const previous = props.quotations.data[index - 1];

    return (
        previous !== undefined &&
        (previous.parent_id ?? previous.id) ===
            (quotation.parent_id ?? quotation.id)
    );
}

const search = ref(props.filters.search ?? '');
const branchId = ref(
    props.filters.branch_id ? String(props.filters.branch_id) : 'all',
);
const status = ref(props.filters.status ?? 'all');
const createdBy = ref(
    props.filters.created_by ? String(props.filters.created_by) : 'all',
);

const updateFilters = () => {
    router.get(
        window.location.pathname,
        {
            search: search.value || undefined,
            branch_id: branchId.value !== 'all' ? branchId.value : undefined,
            status: status.value !== 'all' ? status.value : undefined,
            created_by: createdBy.value !== 'all' ? createdBy.value : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const hasActiveFilters = computed(
    () =>
        branchId.value !== 'all' ||
        search.value !== '' ||
        status.value !== 'all' ||
        createdBy.value !== 'all',
);

const clearFilters = () => {
    branchId.value = 'all';
    search.value = '';
    status.value = 'all';
    createdBy.value = 'all';
    updateFilters();
};

watchDebounced(search, () => updateFilters(), { debounce: 300 });

const exportUrl = computed(() =>
    exportMethod.url({
        query: {
            search: search.value || undefined,
            branch_id: branchId.value !== 'all' ? branchId.value : undefined,
            status: status.value !== 'all' ? status.value : undefined,
            created_by: createdBy.value !== 'all' ? createdBy.value : undefined,
        },
    }),
);

const statCards = computed(() => [
    {
        key: 'total',
        label: 'Total Quotations',
        value: props.stats.total,
        icon: FileText,
        color: '#4f46e5',
    },
    {
        key: 'draft',
        label: 'Draft',
        value: props.stats.draft,
        icon: PencilLine,
        color: '#6b7280',
    },
    {
        key: 'sent',
        label: 'Sent',
        value: props.stats.sent,
        icon: Send,
        color: '#0ea5e9',
    },
    {
        key: 'accepted',
        label: 'Accepted',
        value: props.stats.accepted,
        icon: CircleCheckBig,
        color: '#16a34a',
    },
]);

const money = (value: string) =>
    `₹${Number(value).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

const deleteDialogOpen = ref(false);
const quotationToDelete = ref<QuotationListItem | null>(null);

const confirmDelete = (quotation: QuotationListItem) => {
    quotationToDelete.value = quotation;
    deleteDialogOpen.value = true;
};

const permissions = computed(() => usePage().props.auth.permissions);
const canSend = computed(() => permissions.value.includes('quotations.send'));

const emailDialogOpen = ref(false);
const emailing = ref(false);
const quotationToEmail = ref<QuotationListItem | null>(null);

const confirmEmail = (quotation: QuotationListItem) => {
    quotationToEmail.value = quotation;
    emailDialogOpen.value = true;
};

const sendEmail = () => {
    if (!quotationToEmail.value) {
        return;
    }

    emailing.value = true;

    router.post(
        emailRoute.url(quotationToEmail.value.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                emailing.value = false;
                emailDialogOpen.value = false;
            },
        },
    );
};
</script>

<template>
    <Head title="Quotations" />

    <div class="flex flex-col space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Heading
                variant="small"
                title="Quotations"
                description="Create and manage price quotations"
            />

            <div class="flex flex-wrap items-center gap-2">
                <Button variant="outline" as-child>
                    <Link :href="analyticsShow('quotations')"
                        ><ChartColumn /> Analytics</Link
                    >
                </Button>
                <Button variant="outline" as-child>
                    <a :href="exportUrl"><Download /> Export</a>
                </Button>
                <Button as-child>
                    <Link :href="create()"><Plus /> New quotation</Link>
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
                <div
                    class="flex flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-center"
                >
                    <div class="relative w-full max-w-sm">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            type="search"
                            placeholder="Search number or party…"
                            class="px-9"
                            data-test="search-input"
                        />
                    </div>

                    <Select
                        v-model="status"
                        @update:model-value="updateFilters"
                    >
                        <SelectTrigger class="w-full sm:w-[160px]">
                            <SelectValue placeholder="All Statuses" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All Statuses</SelectItem>
                            <SelectItem
                                v-for="stat in statuses"
                                :key="stat"
                                :value="stat"
                                class="capitalize"
                            >
                                {{ stat }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <Select
                        v-model="createdBy"
                        @update:model-value="updateFilters"
                    >
                        <SelectTrigger
                            class="flex w-full items-center gap-1.5 sm:w-[170px]"
                        >
                            <User class="h-4 w-4 text-[#0ea5e9]" />
                            <SelectValue placeholder="Created by" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All Creators</SelectItem>
                            <SelectItem
                                v-for="user in users"
                                :key="user.id"
                                :value="String(user.id)"
                            >
                                {{ user.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <BranchFilter
                        v-model="branchId"
                        :branches="branches"
                        @change="updateFilters"
                    />

                    <Button
                        v-if="hasActiveFilters"
                        variant="ghost"
                        size="sm"
                        class="text-muted-foreground"
                        data-test="clear-filters"
                        @click="clearFilters"
                    >
                        <X class="h-4 w-4" /> Clear
                    </Button>
                </div>
            </CardHeader>
            <CardContent>
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="w-12">S.No.</TableHead>
                            <TableHead>Number</TableHead>
                            <TableHead>Party</TableHead>
                            <TableHead>Quote Date</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Total</TableHead>
                            <TableHead>Created On</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="(quotation, index) in quotations.data"
                            :key="quotation.id"
                        >
                            <TableCell
                                class="text-muted-foreground tabular-nums"
                            >
                                {{ (quotations.from ?? 1) + index }}
                            </TableCell>
                            <TableCell class="font-medium">
                                <CornerDownRight
                                    v-if="isOlderVersion(index)"
                                    class="mr-1.5 ml-3 inline size-4 text-muted-foreground"
                                    aria-label="Older version"
                                />
                                <Link
                                    :href="show(quotation.id)"
                                    class="font-semibold text-foreground hover:underline"
                                >
                                    {{ quotation.number }}
                                </Link>
                            </TableCell>
                            <TableCell>{{
                                partyName(quotation) ?? '—'
                            }}</TableCell>
                            <TableCell>{{
                                formatDate(quotation.quotation_date)
                            }}</TableCell>
                            <TableCell>
                                <QuotationStatusBadge
                                    :status="quotation.status"
                                />
                            </TableCell>
                            <TableCell class="text-right tabular-nums">{{
                                money(quotation.total)
                            }}</TableCell>
                            <TableCell>
                                <div class="text-sm">
                                    {{ formatDate(quotation.created_at) }}
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{ quotation.creator?.name ?? '—' }}
                                </div>
                            </TableCell>
                            <TableCell class="space-x-1.5 text-right">
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    as-child
                                    :aria-label="`View ${quotation.number}`"
                                    class="text-sky-600 hover:bg-sky-50 hover:text-sky-700 dark:text-sky-400 dark:hover:bg-sky-950"
                                    :data-test="`view-quotation-${quotation.id}`"
                                >
                                    <Link :href="show(quotation.id)">
                                        <Eye class="h-4 w-4" />
                                    </Link>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    as-child
                                    :aria-label="`Print ${quotation.number}`"
                                    class="text-indigo-600 hover:bg-indigo-50 hover:text-indigo-700 dark:text-indigo-400 dark:hover:bg-indigo-950"
                                >
                                    <a
                                        :href="print.url(quotation.id)"
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        <Printer class="h-4 w-4" />
                                    </a>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    as-child
                                    :aria-label="`Download ${quotation.number}`"
                                    class="text-emerald-600 hover:bg-emerald-50 hover:text-emerald-700 dark:text-emerald-400 dark:hover:bg-emerald-950"
                                >
                                    <a :href="pdf.url(quotation.id)">
                                        <Download class="h-4 w-4" />
                                    </a>
                                </Button>
                                <Button
                                    v-if="canSend"
                                    variant="ghost"
                                    size="sm"
                                    :aria-label="`Email ${quotation.number}`"
                                    class="text-violet-600 hover:bg-violet-50 hover:text-violet-700 dark:text-violet-400 dark:hover:bg-violet-950"
                                    :data-test="`email-quotation-${quotation.id}`"
                                    @click="confirmEmail(quotation)"
                                >
                                    <Mail class="h-4 w-4" />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    as-child
                                    :aria-label="`Edit ${quotation.number}`"
                                    class="text-amber-600 hover:bg-amber-50 hover:text-amber-700 dark:text-amber-400 dark:hover:bg-amber-950"
                                    :data-test="`edit-quotation-${quotation.id}`"
                                >
                                    <Link :href="edit(quotation.id)">
                                        <Pencil class="h-4 w-4" />
                                    </Link>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    :aria-label="`Delete ${quotation.number}`"
                                    class="text-rose-600 hover:bg-rose-50 hover:text-rose-700 dark:text-rose-400 dark:hover:bg-rose-950"
                                    :data-test="`delete-quotation-${quotation.id}`"
                                    @click="confirmDelete(quotation)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="quotations.data.length === 0">
                            <TableCell
                                :colspan="8"
                                class="text-center text-muted-foreground"
                            >
                                No quotations yet.
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <TablePagination :links="quotations.links" />
    </div>

    <ConfirmDeleteModal
        :open="deleteDialogOpen"
        title="Delete quotation"
        :description="`This will permanently delete “${quotationToDelete?.number}”.`"
        :delete-url="
            quotationToDelete ? destroy.url(quotationToDelete.id) : null
        "
        @update:open="deleteDialogOpen = $event"
    />

    <Dialog v-model:open="emailDialogOpen">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Email quotation</DialogTitle>
                <DialogDescription>
                    Send {{ quotationToEmail?.number }} with the PDF attached to
                    {{ quotationToEmail?.customer?.name ?? 'the customer' }}. If
                    the customer has no email address you'll be notified.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button
                    variant="outline"
                    :disabled="emailing"
                    @click="emailDialogOpen = false"
                >
                    Cancel
                </Button>
                <Button :disabled="emailing" @click="sendEmail">
                    <Mail class="h-4 w-4" />
                    {{ emailing ? 'Sending…' : 'Send email' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
