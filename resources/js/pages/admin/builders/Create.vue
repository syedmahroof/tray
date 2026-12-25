<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import AdditionalContacts from '@/components/AdditionalContacts.vue';
import Combobox from '@/components/Combobox.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import LocationSelect from '@/components/LocationSelect.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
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
import { useDefaultAssignee } from '@/composables/useDefaultAssignee';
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

/** Non-admins create records assigned to themselves by default. */
const assignedTo = useDefaultAssignee();

const userOptions = computed(() =>
    props.users.map((user) => ({ value: String(user.id), label: user.name })),
);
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
                    <div class="grid gap-2">
                        <Label for="name">Name *</Label>
                        <Input id="name" name="name" required autofocus />
                        <InputError :message="errors.name" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="grid gap-2">
                            <Label for="contact_person">Contact person *</Label>
                            <Input
                                id="contact_person"
                                name="contact_person"
                                required
                            />
                            <InputError :message="errors.contact_person" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="phone">Phone *</Label>
                            <Input id="phone" name="phone" required />
                            <InputError :message="errors.phone" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="email">Email *</Label>
                            <Input
                                id="email"
                                name="email"
                                type="email"
                                required
                            />
                            <InputError :message="errors.email" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="gst_number">GST Number</Label>
                            <Input id="gst_number" name="gst_number" />
                            <InputError :message="errors.gst_number" />
                        </div>

                        <div class="grid gap-2 sm:col-span-2 lg:col-span-3">
                            <Label for="address">Address *</Label>
                            <Textarea
                                id="address"
                                name="address"
                                rows="3"
                                class="min-h-20"
                                placeholder="Building, street, area, landmark"
                                required
                            />
                            <InputError :message="errors.address" />
                        </div>
                    </div>

                    <AdditionalContacts
                        name="builder_contacts"
                        :errors="errors"
                    />

                    <LocationSelect
                        :countries="countries"
                        :routes="routes"
                        :errors="errors"
                        required
                    />

                    <div class="grid gap-2">
                        <Label for="assigned_to">Assigned to *</Label>
                        <Combobox
                            v-model="assignedTo"
                            name="assigned_to"
                            placeholder="Select a user"
                            :options="userOptions"
                        />
                        <InputError :message="errors.assigned_to" />
                    </div>

                    <div v-if="branches.length > 0" class="grid gap-2">
                        <Label for="branch_id">Branch *</Label>
                        <Select name="branch_id">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Select a branch" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="branch in branches"
                                    :key="branch.id"
                                    :value="String(branch.id)"
                                >
                                    {{ branch.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="errors.branch_id" />
                    </div>

                    <Label for="is_active" class="flex items-center space-x-3">
                        <Checkbox
                            id="is_active"
                            name="is_active"
                            :default-value="true"
                        />
                        <span>Active</span>
                    </Label>

                    <Button type="submit" :disabled="processing">
                        Create builder
                    </Button>
                </CardContent>
            </Card>
        </Form>
    </div>
</template>
