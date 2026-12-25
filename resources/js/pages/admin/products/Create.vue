<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BranchPriceEditor from '@/components/admin/BranchPriceEditor.vue';
import Combobox from '@/components/Combobox.vue';
import Heading from '@/components/Heading.vue';
import ImageInput from '@/components/ImageInput.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { UNIT_OPTIONS } from '@/lib/products';
import { create, index, store } from '@/routes/products';
import type { Branch, NamedOption } from '@/types';

const props = defineProps<{
    productCategories: NamedOption[];
    brands: NamedOption[];
    branches: Branch[];
    gstSlabs: Record<string, number>;
}>();

const price = ref<number | undefined>(undefined);
const taxableAmount = ref<number | undefined>(undefined);
const taxType = ref('GST 18%');
const taxPercentage = ref(props.gstSlabs['GST 18%'] ?? 0);
const lastEdited = ref<'price' | 'taxable'>('price');

const round2 = (value: number) => Math.round(value * 100) / 100;

// price = taxable × (1 + rate/100); recompute the derived side on any change.
const recomputeFromPrice = () => {
    const factor = 1 + taxPercentage.value / 100;
    taxableAmount.value =
        price.value !== undefined ? round2(price.value / factor) : undefined;
};
const recomputeFromTaxable = () => {
    const factor = 1 + taxPercentage.value / 100;
    price.value =
        taxableAmount.value !== undefined
            ? round2(taxableAmount.value * factor)
            : undefined;
};

const toNumber = (value: string | number) =>
    value === '' || value === null ? undefined : Number(value);

const onPriceInput = (value: string | number) => {
    price.value = toNumber(value);
    lastEdited.value = 'price';
    recomputeFromPrice();
};
const onTaxableInput = (value: string | number) => {
    taxableAmount.value = toNumber(value);
    lastEdited.value = 'taxable';
    recomputeFromTaxable();
};

const onTaxTypeChange = (label: string) => {
    taxType.value = label;
    taxPercentage.value = props.gstSlabs[label] ?? 0;

    if (lastEdited.value === 'taxable') {
        recomputeFromTaxable();
    } else {
        recomputeFromPrice();
    }
};

const taxAmount = computed(() =>
    round2((price.value ?? 0) - (taxableAmount.value ?? 0)),
);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Products', href: index() },
            { title: 'New product', href: create() },
        ],
    },
});

const canSetPrices = computed(() =>
    usePage().props.auth.permissions.includes('products.price.update'),
);

const categoryOptions = computed(() =>
    props.productCategories.map((category) => ({
        value: String(category.id),
        label: category.name,
    })),
);

const brandOptions = computed(() =>
    props.brands.map((brand) => ({
        value: String(brand.id),
        label: brand.name,
    })),
);
</script>

<template>
    <Head title="New product" />

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="New product"
            description="Create a new product"
        />

        <Form
            v-bind="store.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Name</Label>
                <Input id="name" name="name" required autofocus />
                <InputError :message="errors.name" />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="code">Product Code</Label>
                    <Input
                        id="code"
                        name="code"
                        placeholder="Leave blank to generate automatically"
                    />
                    <InputError :message="errors.code" />
                </div>

                <div class="grid gap-2">
                    <Label for="unit">Unit</Label>
                    <Select name="unit">
                        <SelectTrigger class="w-full">
                            <SelectValue placeholder="Select a unit" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in UNIT_OPTIONS"
                                :key="option"
                                :value="option"
                            >
                                {{ option }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="errors.unit" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="product_category_id">Category</Label>
                <Combobox
                    name="product_category_id"
                    placeholder="Select a category"
                    :options="categoryOptions"
                />
                <InputError :message="errors.product_category_id" />
            </div>

            <div class="grid gap-2">
                <Label for="brand_id">Brand</Label>
                <Combobox
                    name="brand_id"
                    placeholder="Select a brand (optional)"
                    :options="brandOptions"
                />
                <InputError :message="errors.brand_id" />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="grid gap-2">
                    <Label for="price">Price (incl. tax)</Label>
                    <Input
                        id="price"
                        :model-value="price"
                        name="price"
                        type="number"
                        step="0.01"
                        min="0"
                        @update:model-value="onPriceInput"
                    />
                    <InputError :message="errors.price" />
                </div>

                <div class="grid gap-2">
                    <Label for="taxable_amount">Taxable Amount</Label>
                    <Input
                        id="taxable_amount"
                        :model-value="taxableAmount"
                        name="taxable_amount"
                        type="number"
                        step="0.01"
                        min="0"
                        @update:model-value="onTaxableInput"
                    />
                    <InputError :message="errors.taxable_amount" />
                </div>

                <div class="grid gap-2">
                    <Label for="hsn_code">HSN Code</Label>
                    <Input id="hsn_code" name="hsn_code" />
                    <InputError :message="errors.hsn_code" />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="grid gap-2">
                    <Label>Tax Type (GST Slab)</Label>
                    <Select
                        name="tax_type"
                        :model-value="taxType"
                        @update:model-value="(v) => onTaxTypeChange(String(v))"
                    >
                        <SelectTrigger class="w-full">
                            <SelectValue placeholder="Select GST slab" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="label in Object.keys(gstSlabs)"
                                :key="label"
                                :value="label"
                            >
                                {{ label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="errors.tax_type" />
                </div>

                <div class="grid gap-2">
                    <Label for="tax_percentage">Tax %</Label>
                    <Input
                        id="tax_percentage"
                        v-model="taxPercentage"
                        name="tax_percentage"
                        type="number"
                        step="0.01"
                        readonly
                    />
                    <InputError :message="errors.tax_percentage" />
                </div>

                <div class="grid gap-2">
                    <Label>Tax Amount (per unit)</Label>
                    <Input :model-value="taxAmount.toFixed(2)" disabled />
                </div>
            </div>

            <div class="grid gap-2 sm:max-w-[calc(50%-0.5rem)]">
                <Label for="area_sqft">Area (sq ft)</Label>
                <Input
                    id="area_sqft"
                    name="area_sqft"
                    type="number"
                    step="0.01"
                    min="0"
                />
                <InputError :message="errors.area_sqft" />
            </div>

            <div class="grid gap-2">
                <Label for="description">Description</Label>
                <Textarea id="description" name="description" rows="4" />
                <InputError :message="errors.description" />
            </div>

            <ImageInput
                id="image"
                name="image"
                label="Image"
                :error="errors.image"
            />

            <Label for="is_active" class="flex items-center space-x-3">
                <Checkbox
                    id="is_active"
                    name="is_active"
                    :default-value="true"
                />
                <span>Active</span>
            </Label>
            <p class="-mt-4 text-sm text-muted-foreground">
                Inactive products are hidden when picking products for new
                quotations, orders, enquiries and projects.
            </p>

            <BranchPriceEditor
                v-if="canSetPrices && branches.length > 0"
                :branches="branches"
                :tax-percentage="taxPercentage"
                :errors="errors"
            />

            <div v-if="canSetPrices" class="grid gap-2">
                <Label for="price_reason">Reason for price change</Label>
                <Input
                    id="price_reason"
                    name="price_reason"
                    placeholder="Recorded against every rate that changes (optional)"
                />
                <InputError :message="errors.price_reason" />
            </div>

            <Button type="submit" :disabled="processing">
                Create product
            </Button>
        </Form>
    </div>
</template>
