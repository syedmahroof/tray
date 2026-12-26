<script setup lang="ts">
import { computed } from 'vue';
import AdditionalContacts from '@/components/AdditionalContacts.vue';
import Combobox from '@/components/Combobox.vue';
import InputError from '@/components/InputError.vue';
import LocationSelect from '@/components/LocationSelect.vue';
import RateTierSelect from '@/components/RateTierSelect.vue';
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
import type { RecordFormOptions } from '@/types';

/** The fields of the create form, shared by its page and the quick-add pop-up. */
const props = withDefaults(
    defineProps<{
        options: Pick<
            RecordFormOptions,
            'countries' | 'routes' | 'users' | 'branches'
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

/** Non-admins create records assigned to themselves by default. */
const assignedTo = useDefaultAssignee();

const userOptions = computed(() =>
    props.options.users.map((user) => ({
        value: String(user.id),
        label: user.name,
    })),
);
</script>

<template>
    <div class="space-y-6">
        <div class="grid gap-2">
            <Label :for="`${idPrefix}name`">Name *</Label>
            <Input
                :id="`${idPrefix}name`"
                name="name"
                :default-value="initialName"
                required
                autofocus
            />
            <InputError :message="errors.name" />
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="grid gap-2">
                <Label :for="`${idPrefix}contact_person`"
                    >Contact person *</Label
                >
                <Input
                    :id="`${idPrefix}contact_person`"
                    name="contact_person"
                    required
                />
                <InputError :message="errors.contact_person" />
            </div>

            <div class="grid gap-2">
                <Label :for="`${idPrefix}phone`">Phone *</Label>
                <Input :id="`${idPrefix}phone`" name="phone" required />
                <InputError :message="errors.phone" />
            </div>

            <div class="grid gap-2">
                <Label :for="`${idPrefix}email`">Email *</Label>
                <Input
                    :id="`${idPrefix}email`"
                    name="email"
                    type="email"
                    required
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid content-start gap-2">
                <Label :for="`${idPrefix}gst_number`">GST Number</Label>
                <Input :id="`${idPrefix}gst_number`" name="gst_number" />
                <InputError :message="errors.gst_number" />
            </div>

            <RateTierSelect :id-prefix="idPrefix" :error="errors.rate_tier" />

            <div class="grid gap-2 sm:col-span-2 lg:col-span-3">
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
        </div>

        <AdditionalContacts name="builder_contacts" :errors="errors" />

        <LocationSelect
            :countries="options.countries"
            :routes="options.routes"
            :errors="errors"
            required
        />

        <div class="grid gap-2">
            <Label :for="`${idPrefix}assigned_to`">Assigned to *</Label>
            <Combobox
                v-model="assignedTo"
                name="assigned_to"
                placeholder="Select a user"
                :options="userOptions"
            />
            <InputError :message="errors.assigned_to" />
        </div>

        <div v-if="options.branches.length > 0" class="grid gap-2">
            <Label :for="`${idPrefix}branch_id`">Branch *</Label>
            <Select name="branch_id" :default-value="initialBranchId">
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

        <Label
            :for="`${idPrefix}is_active`"
            class="flex items-center space-x-3"
        >
            <Checkbox
                :id="`${idPrefix}is_active`"
                name="is_active"
                :default-value="true"
            />
            <span>Active</span>
        </Label>
    </div>
</template>
