<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import ContactFields from '@/components/ContactFields.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { create, index, store } from '@/routes/contacts';
import type { Branch, Country, NamedOption, Route } from '@/types';

const props = defineProps<{
    contactTypes: NamedOption[];
    countries: Country[];
    routes: Route[];
    users: NamedOption[];
    branches: Branch[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Contacts', href: index() },
            { title: 'New contact', href: create() },
        ],
    },
});
</script>

<template>
    <Head title="New contact" />

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="New contact"
            description="Create a new contact"
        />

        <Form
            v-bind="store.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <Card>
                <CardContent class="space-y-6 pt-6">
                    <ContactFields :options="props" :errors="errors" />

                    <Button type="submit" :disabled="processing">
                        Create contact
                    </Button>
                </CardContent>
            </Card>
        </Form>
    </div>
</template>
