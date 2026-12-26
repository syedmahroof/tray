<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import AdditionalContacts from '@/components/AdditionalContacts.vue';
import Combobox from '@/components/Combobox.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import LocationSelect from '@/components/LocationSelect.vue';
import RateTierSelect from '@/components/RateTierSelect.vue';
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
import { edit, index, update } from '@/routes/builders';
import type { Branch, Builder, Country, NamedOption, Route } from '@/types';

const props = defineProps<{
    builder: Builder;
    countries: Country[];
    routes: Route[];
    users: NamedOption[];
    branches: Branch[];
}>();

defineOptions({
    layout: (props: { builder: Builder }) => ({
        breadcrumbs: [
            { title: 'Builders', href: index() },
            { title: props.builder.name, href: edit(props.builder.id) },
        ],
    }),
});

const userOptions = computed(() =>
    props.users.map((user) => ({ value: String(user.id), label: user.name })),
);
</script>

<template>
    <Head :title="`Edit ${builder.name}`" />

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            :title="`Edit ${builder.name}`"
            description="Update builder details"
        />

        <Form
            v-bind="update.form(props.builder.id)"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <Card>
                <CardContent class="space-y-6 pt-6">
                    <div class="grid gap-2">
                        <Label for="name">Name *</Label>
                        <Input
                            id="name"
                            name="name"
                            :default-value="builder.name"
                            required
                            autofocus
                        />
                        <InputError :message="errors.name" />
                    </div>

                    <div
                        class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <div class="grid gap-2">
                            <Label for="contact_person">Contact person *</Label>
                            <Input
                                id="contact_person"
                                name="contact_person"
                                required
                                :default-value="
                                    builder.contact_person ?? undefined
                                "
                            />
                            <InputError :message="errors.contact_person" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="phone">Phone *</Label>
                            <Input
                                id="phone"
                                name="phone"
                                required
                                :default-value="builder.phone ?? undefined"
                            />
                            <InputError :message="errors.phone" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="email">Email *</Label>
                            <Input
                                id="email"
                                name="email"
                                required
                                type="email"
                                :default-value="builder.email ?? undefined"
                            />
                            <InputError :message="errors.email" />
                        </div>

                        <div class="grid content-start gap-2">
                            <Label for="gst_number">GST Number</Label>
                            <Input
                                id="gst_number"
                                name="gst_number"
                                :default-value="builder.gst_number ?? undefined"
                            />
                            <InputError :message="errors.gst_number" />
                        </div>

                        <RateTierSelect
                            :initial="builder.rate_tier"
                            :error="errors.rate_tier"
                        />

                        <div class="grid gap-2 sm:col-span-2 lg:col-span-3">
                            <Label for="address">Address *</Label>
                            <Textarea
                                id="address"
                                name="address"
                                required
                                rows="3"
                                class="min-h-20"
                                placeholder="Building, street, area, landmark"
                                :default-value="builder.address ?? undefined"
                            />
                            <InputError :message="errors.address" />
                        </div>
                    </div>

                    <AdditionalContacts
                        name="builder_contacts"
                        :errors="errors"
                        :initial="builder.builder_contacts"
                    />

                    <LocationSelect
                        :errors="errors"
                        required
                        :countries="countries"
                        :routes="routes"
                        :initial-country-id="builder.country_id"
                        :initial-state-id="builder.state_id"
                        :initial-district-id="builder.district_id"
                        :initial-location-id="builder.location_id"
                        :initial-route-id="builder.route_id"
                    />

                    <div class="grid gap-2">
                        <Label for="assigned_to">Assigned to *</Label>
                        <Combobox
                            name="assigned_to"
                            placeholder="Select a user"
                            :options="userOptions"
                            :model-value="
                                builder.assigned_to
                                    ? String(builder.assigned_to)
                                    : undefined
                            "
                        />
                        <InputError :message="errors.assigned_to" />
                    </div>

                    <div v-if="branches.length > 0" class="grid gap-2">
                        <Label for="branch_id">Branch *</Label>
                        <Select
                            name="branch_id"
                            :default-value="String(builder.branch_id)"
                        >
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
                            :default-value="builder.is_active"
                        />
                        <span>Active</span>
                    </Label>

                    <Button type="submit" :disabled="processing">Save</Button>
                </CardContent>
            </Card>
        </Form>
    </div>
</template>
