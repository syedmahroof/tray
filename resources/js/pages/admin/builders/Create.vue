<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import BuilderFields from '@/components/BuilderFields.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { create, index, store } from '@/routes/builders';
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
            { title: 'Builders', href: index() },
            { title: 'New builder', href: create() },
        ],
    },
});
</script>

<template>
    <Head title="New builder" />

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="New builder"
            description="Create a new builder"
        />

        <Form
            v-bind="store.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <Card>
                <CardContent class="space-y-6 pt-6">
                    <BuilderFields :options="props" :errors="errors" />

                    <Button type="submit" :disabled="processing">
                        Create builder
                    </Button>
                </CardContent>
            </Card>
        </Form>
    </div>
</template>
