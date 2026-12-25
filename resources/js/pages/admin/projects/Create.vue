<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import ProjectFields from '@/components/ProjectFields.vue';
import { Button } from '@/components/ui/button';
import { create, index, store } from '@/routes/projects';
import type {
    Branch,
    ContactListItem,
    Country,
    NamedOption,
    Route,
} from '@/types';

const props = defineProps<{
    builders: NamedOption[];
    projectCategories: NamedOption[];
    countries: Country[];
    routes: Route[];
    statuses: string[];
    branches: Branch[];
    users: NamedOption[];
    contacts: ContactListItem[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Projects', href: index() },
            { title: 'New project', href: create() },
        ],
    },
});
</script>

<template>
    <Head title="New project" />

    <div class="flex flex-col space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Heading
                variant="small"
                title="New project"
                description="Enter the details below to create a new project"
            />
            <Button variant="outline" as-child>
                <Link :href="index()">Back</Link>
            </Button>
        </div>

        <Form
            v-bind="store.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <ProjectFields :options="props" :errors="errors" />

            <!-- Submit Button -->
            <div class="flex items-center justify-end gap-4 border-t pt-4">
                <Button type="submit" size="lg" :disabled="processing">
                    Create project
                </Button>
            </div>
        </Form>
    </div>
</template>
