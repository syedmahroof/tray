<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import CustomerFields from '@/components/CustomerFields.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { create, index, store } from '@/routes/customers';
import type { Branch, Country, NamedOption, Route } from '@/types';

const props = defineProps<{
    countries: Country[];
    routes: Route[];
    users: NamedOption[];
    branches: Branch[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Customers', href: index() },
            { title: 'New customer', href: create() },
        ],
    },
});
</script>

<template>
    <Head title="New customer" />

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="New customer"
            description="Create a new customer"
        />

        <Form
            v-bind="store.form()"
            class="max-w-3xl space-y-6"
            v-slot="{ errors, processing }"
        >
            <CustomerFields :options="props" :errors="errors" />

            <Button type="submit" :disabled="processing">
                Create customer
            </Button>
        </Form>
    </div>
</template>
