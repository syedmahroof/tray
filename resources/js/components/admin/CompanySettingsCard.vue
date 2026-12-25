<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { update } from '@/routes/companies';
import { edit as editUser } from '@/routes/users';
import type {
    CompanyBrandOption,
    CompanySettings,
    CompanyUserOption,
} from '@/types';

const props = defineProps<{
    company: CompanySettings;
    brands: CompanyBrandOption[];
    users: CompanyUserOption[];
}>();

const form = useForm({
    sees_all_products: props.company.sees_all_products,
    brands: [...props.company.brand_ids],
    users: props.users
        .filter((user) => user.company_ids.includes(props.company.id))
        .map((user) => user.id),
});

const canUpdate = computed(() =>
    usePage().props.auth.permissions.includes('companies.update'),
);

const choices = [
    {
        value: true,
        title: 'All products',
        help: 'Every brand, including ones added later',
    },
    {
        value: false,
        title: 'Only chosen brands',
        help: 'Nothing else shows, even to its Super Admins',
    },
];

const ownId = computed(() => usePage().props.auth.user?.id);

const toggleUser = (id: number, checked: boolean) => {
    form.users = checked
        ? [...form.users, id]
        : form.users.filter((userId) => userId !== id);
};

const toggleBrand = (id: number, checked: boolean) => {
    form.brands = checked
        ? [...form.brands, id]
        : form.brands.filter((brandId) => brandId !== id);
};

const save = () =>
    form.put(update.url(props.company.id), { preserveScroll: true });
</script>

<template>
    <Card :data-test="`company-settings-${company.id}`">
        <CardHeader>
            <CardTitle>{{ company.name }}</CardTitle>
        </CardHeader>
        <CardContent>
            <form class="space-y-5" @submit.prevent="save">
                <div class="space-y-3">
                    <div>
                        <h3 class="text-sm font-medium">Users</h3>
                        <p class="text-sm text-muted-foreground">
                            Tick a user under both companies to give them both
                        </p>
                    </div>
                    <div
                        class="grid grid-cols-1 gap-3 rounded-lg border p-4 sm:grid-cols-2"
                    >
                        <div v-for="user in users" :key="user.id">
                            <Label class="flex items-center gap-2 font-normal">
                                <Checkbox
                                    :disabled="!canUpdate || user.id === ownId"
                                    :model-value="form.users.includes(user.id)"
                                    :data-test="`company-${company.id}-user-${user.id}`"
                                    @update:model-value="
                                        toggleUser(user.id, $event === true)
                                    "
                                />
                                <span>{{ user.name }}</span>
                                <span class="text-xs text-muted-foreground">
                                    {{ user.id === ownId ? 'You' : user.role }}
                                </span>
                            </Label>
                            <p
                                v-if="user.needs_branch_in.includes(company.id)"
                                class="mt-1 pl-6 text-xs text-amber-700 dark:text-amber-400"
                            >
                                Has no branch here, so sees no records.
                                <Link
                                    :href="editUser(user.id)"
                                    class="underline"
                                >
                                    Choose a branch
                                </Link>
                            </p>
                        </div>
                    </div>
                    <InputError :message="form.errors.users" />
                </div>

                <h3 class="text-sm font-medium">Products</h3>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <label
                        v-for="choice in choices"
                        :key="choice.title"
                        class="flex cursor-pointer items-start gap-3 rounded-lg border p-3 has-checked:border-primary has-checked:bg-accent"
                    >
                        <input
                            v-model="form.sees_all_products"
                            type="radio"
                            :disabled="!canUpdate"
                            :name="`products-${company.id}`"
                            :value="choice.value"
                            class="mt-1 accent-primary"
                            :data-test="`company-${company.id}-${choice.value ? 'all' : 'chosen'}`"
                        />
                        <span>
                            <span class="block text-sm font-medium">
                                {{ choice.title }}
                            </span>
                            <span class="block text-sm text-muted-foreground">
                                {{ choice.help }}
                            </span>
                        </span>
                    </label>
                </div>

                <div
                    v-if="!form.sees_all_products"
                    class="grid grid-cols-1 gap-3 rounded-lg border p-4 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <Label
                        v-for="brand in brands"
                        :key="brand.id"
                        class="flex items-center gap-2 font-normal"
                    >
                        <Checkbox
                            :disabled="!canUpdate"
                            :model-value="form.brands.includes(brand.id)"
                            :data-test="`company-${company.id}-brand-${brand.id}`"
                            @update:model-value="
                                toggleBrand(brand.id, $event === true)
                            "
                        />
                        <span>{{ brand.name }}</span>
                        <span class="text-xs text-muted-foreground">
                            {{ brand.products_count.toLocaleString() }}
                        </span>
                    </Label>
                </div>
                <InputError :message="form.errors.brands" />

                <Button
                    v-if="canUpdate"
                    type="submit"
                    :disabled="form.processing || !form.isDirty"
                    :data-test="`save-company-${company.id}`"
                >
                    Save
                </Button>
            </form>
        </CardContent>
    </Card>
</template>
