<script setup lang="ts">
import { computed } from 'vue';
import AdditionalContacts from '@/components/AdditionalContacts.vue';
import Combobox from '@/components/Combobox.vue';
import InputError from '@/components/InputError.vue';
import LocationSelect from '@/components/LocationSelect.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useDefaultAssignee } from '@/composables/useDefaultAssignee';
import { RATE_TIERS, RATE_TIER_KEYS } from '@/lib/products';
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
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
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

            <div class="grid gap-2">
                <Label :for="`${idPrefix}phone`">Phone *</Label>
                <Input :id="`${idPrefix}phone`" name="phone" required />
                <InputError :message="errors.phone" />
            </div>

            <div class="grid gap-2">
                <Label :for="`${idPrefix}email`">Email</Label>
                <Input :id="`${idPrefix}email`" name="email" type="email" />
                <InputError :message="errors.email" />
            </div>

            <div class="grid content-start gap-2">
                <Label :for="`${idPrefix}rate_tier`">Price Type</Label>
                <Select name="rate_tier" default-value="none">
                    <SelectTrigger :id="`${idPrefix}rate_tier`" class="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="none">No default</SelectItem>
                        <SelectItem
                            v-for="tier in RATE_TIER_KEYS"
                            :key="tier"
                            :value="tier"
                        >
                            {{ tier }} — {{ RATE_TIERS[tier] }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <p class="text-xs text-muted-foreground">
                    New quotations for this customer are priced at this rate.
                </p>
                <InputError :message="errors.rate_tier" />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label :for="`${idPrefix}gst_number`">GST Number</Label>
                <Input
                    :id="`${idPrefix}gst_number`"
                    name="gst_number"
                    placeholder="e.g. 29ABCDE1234F1Z5"
                />
                <InputError :message="errors.gst_number" />
            </div>

            <div class="grid gap-2">
                <Label :for="`${idPrefix}address`">Address *</Label>
                <Input :id="`${idPrefix}address`" name="address" required />
                <InputError :message="errors.address" />
            </div>
        </div>

        <AdditionalContacts name="additional_contacts" :errors="errors" />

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
    </div>
</template>
