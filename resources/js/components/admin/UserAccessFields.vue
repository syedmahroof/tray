<script setup lang="ts">
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import type {
    CompanyOwnedOption,
    NamedOption,
    SharedBrandOption,
    UserDetail,
} from '@/types';

const props = defineProps<{
    companies: NamedOption[];
    branches: CompanyOwnedOption[];
    brands: SharedBrandOption[];
    user?: UserDetail;
    errors: Record<string, string>;
}>();

const companyIds = ref<number[]>(
    props.user?.company_ids ??
        (props.companies.length === 1 ? [props.companies[0].id] : []),
);

const toggleCompany = (id: number, checked: boolean) => {
    companyIds.value = checked
        ? [...companyIds.value, id]
        : companyIds.value.filter((companyId) => companyId !== id);
};

/** The chosen companies, each with its own branches. */
const chosenCompanies = computed(() =>
    props.companies
        .filter((company) => companyIds.value.includes(company.id))
        .map((company) => ({
            ...company,
            branches: props.branches.filter(
                (branch) => branch.company_id === company.id,
            ),
        })),
);

/** Products are common, so a brand shows once however many companies see it. */
const brandsInReach = computed(() =>
    props.brands.filter((brand) =>
        brand.company_ids.some((id) => companyIds.value.includes(id)),
    ),
);

const errorFor = (field: string) =>
    props.errors[field] ??
    Object.entries(props.errors).find(([key]) =>
        key.startsWith(`${field}.`),
    )?.[1];
</script>

<template>
    <div class="grid gap-2">
        <Label>Companies</Label>
        <p class="text-sm text-muted-foreground">
            The user sees only the records of the companies ticked here,
            whatever their role.
        </p>
        <div class="flex flex-wrap gap-4 rounded-lg border p-4">
            <Label
                v-for="company in companies"
                :key="company.id"
                class="flex items-center space-x-2 font-normal"
            >
                <Checkbox
                    name="companies[]"
                    :value="String(company.id)"
                    :model-value="companyIds.includes(company.id)"
                    :data-test="`company-access-${company.id}`"
                    @update:model-value="
                        toggleCompany(company.id, $event === true)
                    "
                />
                <span>{{ company.name }}</span>
            </Label>
        </div>
        <InputError :message="errorFor('companies')" />
    </div>

    <div class="grid gap-2">
        <Label>Branches</Label>
        <p class="text-sm text-muted-foreground">
            Select every branch this user may access. The first one is used as
            their default for new records.
        </p>
        <div class="space-y-4 rounded-lg border p-4">
            <p
                v-if="chosenCompanies.length === 0"
                class="text-sm text-muted-foreground"
            >
                Choose a company first.
            </p>
            <div
                v-for="company in chosenCompanies"
                :key="company.id"
                class="space-y-2"
            >
                <p
                    v-if="companies.length > 1"
                    class="text-xs font-medium text-muted-foreground"
                >
                    {{ company.name }}
                </p>
                <div class="flex flex-wrap gap-4">
                    <Label
                        v-for="branch in company.branches"
                        :key="branch.id"
                        class="flex items-center space-x-2 font-normal"
                    >
                        <Checkbox
                            name="branches[]"
                            :value="String(branch.id)"
                            :default-value="
                                user?.branch_ids.includes(branch.id) ?? false
                            "
                            :data-test="`branch-${branch.id}`"
                        />
                        <span>{{ branch.name }}</span>
                    </Label>
                </div>
            </div>
        </div>
        <InputError :message="errorFor('branches')" />
    </div>

    <div class="grid gap-2">
        <Label>Brands</Label>
        <p class="text-sm text-muted-foreground">
            The product brands this user may see. Admins and Super Admins see
            every brand of their companies.
        </p>
        <div class="flex flex-wrap gap-4 rounded-lg border p-4">
            <p
                v-if="brandsInReach.length === 0"
                class="text-sm text-muted-foreground"
            >
                No brands to choose from yet.
            </p>
            <Label
                v-for="brand in brandsInReach"
                :key="brand.id"
                class="flex items-center space-x-2 font-normal"
            >
                <Checkbox
                    name="brands[]"
                    :value="String(brand.id)"
                    :default-value="user?.brand_ids.includes(brand.id) ?? false"
                    :data-test="`brand-${brand.id}`"
                />
                <span>{{ brand.name }}</span>
            </Label>
        </div>
        <InputError :message="errorFor('brands')" />
    </div>
</template>
