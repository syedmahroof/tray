<script setup lang="ts">
import { Plus, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import Combobox from '@/components/Combobox.vue';
import InputError from '@/components/InputError.vue';
import LocationSelect from '@/components/LocationSelect.vue';
import ProductMultiPicker from '@/components/ProductMultiPicker.vue';
import RateTierSelect from '@/components/RateTierSelect.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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
import { products as searchProducts } from '@/routes/projects';
import type { RecordFormOptions } from '@/types';

/** The fields of the create form, shared by its page and the quick-add pop-up. */
const props = withDefaults(
    defineProps<{
        options: Pick<
            RecordFormOptions,
            | 'countries'
            | 'routes'
            | 'users'
            | 'branches'
            | 'builders'
            | 'contacts'
            | 'projectCategories'
            | 'statuses'
        >;
        errors: Record<string, string>;
        /** What the name starts as, e.g. what was typed in a picker. */
        initialName?: string;
        initialBranchId?: string;
        /** Keeps the field ids unique when the form opens over another one. */
        idPrefix?: string;
    }>(),
    { idPrefix: '' },
);

const searchProductsUrl = (query: { search: string; page: number }) =>
    searchProducts.url({ query: { ...query, active: 1 } });

const builderOptions = computed(() =>
    props.options.builders.map((builder) => ({
        value: String(builder.id),
        label: builder.name,
    })),
);

const categoryOptions = computed(() =>
    props.options.projectCategories.map((category) => ({
        value: String(category.id),
        label: category.name,
    })),
);

const assigneeOptions = computed(() =>
    props.options.users.map((user) => ({
        value: String(user.id),
        label: user.name,
    })),
);

// Team Contacts logic
const contactToAdd = ref<string | undefined>();
const selectedContacts = ref<RecordFormOptions['contacts']>([]);

const contactOptions = computed(() =>
    props.options.contacts
        .filter(
            (contact) =>
                !selectedContacts.value.some((c) => c.id === contact.id),
        )
        .map((contact) => ({
            value: String(contact.id),
            label: `${contact.name} (${contact.contact_type.name})`,
        })),
);

const addContact = () => {
    if (!contactToAdd.value) {
        return;
    }

    const contact = props.options.contacts.find(
        (c) => String(c.id) === contactToAdd.value,
    );

    if (contact && !selectedContacts.value.some((c) => c.id === contact.id)) {
        selectedContacts.value.push(contact);
    }

    contactToAdd.value = undefined;
};

const removeContact = (id: number) => {
    selectedContacts.value = selectedContacts.value.filter((c) => c.id !== id);
};

// Project Contacts logic
let nextProjectContactKey = 0;
const projectContacts = ref<{ key: number }[]>([]);

const addProjectContact = () => {
    projectContacts.value.push({ key: nextProjectContactKey++ });
};

const removeProjectContact = (key: number) => {
    projectContacts.value = projectContacts.value.filter(
        (contact) => contact.key !== key,
    );
};
</script>

<template>
    <div class="space-y-6">
        <!-- Hidden inputs for selected team contacts -->
        <input
            v-for="contact in selectedContacts"
            :key="contact.id"
            type="hidden"
            name="contacts[]"
            :value="contact.id"
        />

        <div class="space-y-6">
            <!-- Project Details Card -->
            <Card>
                <CardHeader>
                    <CardTitle>Project Details</CardTitle>
                </CardHeader>
                <CardContent
                    class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4"
                >
                    <div class="grid gap-2 lg:col-span-2">
                        <Label :for="`${idPrefix}name`">Project Name *</Label>
                        <Input
                            :id="`${idPrefix}name`"
                            name="name"
                            :default-value="initialName"
                            required
                            autofocus
                        />
                        <InputError :message="errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label :for="`${idPrefix}project_category_id`"
                            >Project Type *</Label
                        >
                        <Combobox
                            name="project_category_id"
                            placeholder="Select a category"
                            :options="categoryOptions"
                        />
                        <InputError :message="errors.project_category_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label :for="`${idPrefix}builder_id`">Builder</Label>
                        <Combobox
                            name="builder_id"
                            placeholder="Select a builder"
                            :options="builderOptions"
                        />
                        <InputError :message="errors.builder_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label :for="`${idPrefix}assignee_id`"
                            >Assignee *</Label
                        >
                        <Combobox
                            name="assignee_id"
                            placeholder="Select an assignee..."
                            :options="assigneeOptions"
                        />
                        <InputError :message="errors.assignee_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label :for="`${idPrefix}status`">Status *</Label>
                        <Select name="status" default-value="planning">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Select status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="status in options.statuses"
                                    :key="status"
                                    :value="status"
                                    class="capitalize"
                                >
                                    {{ status }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="errors.status" />
                    </div>

                    <div class="grid gap-2">
                        <Label :for="`${idPrefix}expected_maturity`"
                            >Expected Maturity *</Label
                        >
                        <Input
                            :id="`${idPrefix}expected_maturity`"
                            name="expected_maturity"
                            required
                            type="date"
                        />
                        <InputError :message="errors.expected_maturity" />
                    </div>

                    <div class="grid gap-2">
                        <Label :for="`${idPrefix}preferred_material`"
                            >Preferred Material</Label
                        >
                        <Input
                            :id="`${idPrefix}preferred_material`"
                            name="preferred_material"
                            placeholder="Enter preferred material"
                        />
                        <InputError :message="errors.preferred_material" />
                    </div>

                    <div
                        v-if="options.branches.length > 0"
                        class="grid gap-2 lg:col-span-2"
                    >
                        <Label :for="`${idPrefix}branch_id`">Branch *</Label>
                        <Select
                            name="branch_id"
                            :default-value="initialBranchId"
                        >
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Select a branch" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="branch in options.branches"
                                    :key="branch.id"
                                    :value="String(branch.id)"
                                >
                                    {{ branch.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="errors.branch_id" />
                    </div>
                </CardContent>
            </Card>

            <!-- Owner Details Card -->
            <Card>
                <CardHeader>
                    <CardTitle>Owner Details</CardTitle>
                </CardHeader>
                <CardContent
                    class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4"
                >
                    <div class="grid gap-2">
                        <Label :for="`${idPrefix}owner_name`">Name *</Label>
                        <Input
                            :id="`${idPrefix}owner_name`"
                            name="owner_name"
                            required
                            placeholder="Owner Name"
                        />
                        <InputError :message="errors.owner_name" />
                    </div>

                    <div class="grid gap-2">
                        <Label :for="`${idPrefix}owner_phone`">Phone *</Label>
                        <Input
                            :id="`${idPrefix}owner_phone`"
                            name="owner_phone"
                            required
                            placeholder="Owner Phone"
                        />
                        <InputError :message="errors.owner_phone" />
                    </div>

                    <div class="grid gap-2">
                        <Label :for="`${idPrefix}owner_email`">Email</Label>
                        <Input
                            :id="`${idPrefix}owner_email`"
                            name="owner_email"
                            type="email"
                            placeholder="Owner Email"
                        />
                        <InputError :message="errors.owner_email" />
                    </div>

                    <div class="grid content-start gap-2">
                        <Label :for="`${idPrefix}gst_number`">GST Number</Label>
                        <Input
                            :id="`${idPrefix}gst_number`"
                            name="gst_number"
                            placeholder="GST Number"
                        />
                        <InputError :message="errors.gst_number" />
                    </div>

                    <RateTierSelect
                        :id-prefix="idPrefix"
                        :error="errors.rate_tier"
                    />
                </CardContent>
            </Card>

            <!-- Project Location Card -->
            <Card>
                <CardHeader>
                    <CardTitle>Project Location</CardTitle>
                </CardHeader>
                <CardContent
                    class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4"
                >
                    <div class="grid gap-2 md:col-span-1 lg:col-span-3">
                        <Label :for="`${idPrefix}address`">Address *</Label>
                        <Textarea
                            :id="`${idPrefix}address`"
                            name="address"
                            rows="3"
                            class="min-h-20"
                            placeholder="Building, street, area, landmark"
                            required
                        />
                        <InputError :message="errors.address" />
                    </div>

                    <div class="grid gap-2">
                        <Label :for="`${idPrefix}pincode`">Pincode</Label>
                        <Input
                            :id="`${idPrefix}pincode`"
                            name="pincode"
                            placeholder="Pincode"
                        />
                        <InputError :message="errors.pincode" />
                    </div>

                    <div class="col-span-full">
                        <LocationSelect
                            :countries="options.countries"
                            :routes="options.routes"
                            :errors="errors"
                            required
                            hide-country
                        />
                    </div>
                </CardContent>
            </Card>

            <!-- Project Contacts Card -->
            <Card>
                <CardHeader>
                    <CardTitle>Project Contacts</CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div
                        v-for="(contact, index) in projectContacts"
                        :key="contact.key"
                        class="space-y-3 rounded-lg border p-4"
                    >
                        <div class="flex items-center justify-between">
                            <span
                                class="text-sm font-medium text-muted-foreground"
                                >Contact {{ index + 1 }}</span
                            >
                            <Button
                                type="button"
                                size="icon"
                                variant="ghost"
                                @click="removeProjectContact(contact.key)"
                            >
                                <X class="h-4 w-4" />
                            </Button>
                        </div>

                        <div
                            class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4"
                        >
                            <div class="grid gap-2">
                                <Label :for="`pc-name-${contact.key}`"
                                    >Name *</Label
                                >
                                <Input
                                    :id="`pc-name-${contact.key}`"
                                    :name="`project_contacts[${index}][name]`"
                                    placeholder="Contact name"
                                    required
                                />
                                <InputError
                                    :message="
                                        errors[`project_contacts.${index}.name`]
                                    "
                                />
                            </div>

                            <div class="grid gap-2">
                                <Label :for="`pc-role-${contact.key}`"
                                    >Role</Label
                                >
                                <Input
                                    :id="`pc-role-${contact.key}`"
                                    :name="`project_contacts[${index}][role]`"
                                    placeholder="e.g. Site Engineer"
                                />
                                <InputError
                                    :message="
                                        errors[`project_contacts.${index}.role`]
                                    "
                                />
                            </div>

                            <div class="grid gap-2">
                                <Label :for="`pc-phone-${contact.key}`"
                                    >Phone</Label
                                >
                                <Input
                                    :id="`pc-phone-${contact.key}`"
                                    :name="`project_contacts[${index}][phone]`"
                                    placeholder="Phone number"
                                />
                                <InputError
                                    :message="
                                        errors[
                                            `project_contacts.${index}.phone`
                                        ]
                                    "
                                />
                            </div>

                            <div class="grid gap-2">
                                <Label :for="`pc-email-${contact.key}`"
                                    >Email</Label
                                >
                                <Input
                                    :id="`pc-email-${contact.key}`"
                                    :name="`project_contacts[${index}][email]`"
                                    type="email"
                                    placeholder="Email address"
                                />
                                <InputError
                                    :message="
                                        errors[
                                            `project_contacts.${index}.email`
                                        ]
                                    "
                                />
                            </div>
                        </div>
                    </div>

                    <p
                        v-if="projectContacts.length === 0"
                        class="rounded-lg border border-dashed py-4 text-center text-sm text-muted-foreground"
                    >
                        No project contacts added yet.
                    </p>

                    <Button
                        type="button"
                        variant="outline"
                        class="w-full"
                        @click="addProjectContact"
                    >
                        <Plus class="mr-2 h-4 w-4" /> Add project contact
                    </Button>
                </CardContent>
            </Card>

            <!-- Bottom Section: Team Contacts & Additional Info side-by-side -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Team Contacts Card -->
                <Card>
                    <CardHeader>
                        <CardTitle>Team Contacts</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="flex gap-2">
                            <div class="flex-1">
                                <Combobox
                                    v-model="contactToAdd"
                                    placeholder="Select contact..."
                                    :options="contactOptions"
                                />
                            </div>
                            <Button
                                type="button"
                                size="icon"
                                variant="outline"
                                @click="addContact"
                            >
                                <Plus class="h-4 w-4" />
                            </Button>
                        </div>
                        <InputError :message="errors.contacts" />

                        <div
                            v-if="selectedContacts.length > 0"
                            class="flex flex-wrap gap-2 pt-2"
                        >
                            <Badge
                                v-for="contact in selectedContacts"
                                :key="contact.id"
                                variant="secondary"
                                class="gap-1.5 rounded-full px-3 py-1 text-sm font-medium"
                            >
                                {{ contact.name }}
                                <span class="text-xs text-muted-foreground">
                                    {{ contact.contact_type.name }}
                                </span>
                                <button
                                    type="button"
                                    class="rounded-full outline-hidden hover:bg-muted focus:ring-2 focus:ring-ring"
                                    @click="removeContact(contact.id)"
                                >
                                    <X class="h-3.5 w-3.5" />
                                </button>
                            </Badge>
                        </div>
                        <p
                            v-else
                            class="rounded-lg border border-dashed py-4 text-center text-sm text-muted-foreground"
                        >
                            No contacts added yet.
                        </p>
                    </CardContent>
                </Card>

                <!-- Additional Info Card -->
                <Card>
                    <CardHeader>
                        <CardTitle>Additional Info</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="grid gap-2">
                            <Label :for="`${idPrefix}product_ids`"
                                >Products</Label
                            >
                            <ProductMultiPicker
                                name="product_ids"
                                placeholder="Add products (optional)"
                                :search-url="searchProductsUrl"
                            />
                            <InputError :message="errors.product_ids" />
                        </div>

                        <div class="grid gap-2">
                            <Label :for="`${idPrefix}description`"
                                >Description</Label
                            >
                            <Textarea
                                :id="`${idPrefix}description`"
                                name="description"
                                rows="5"
                                placeholder="Enter notes or description..."
                            />
                            <InputError :message="errors.description" />
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
