<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    DEFAULT_RATE_TIER,
    RATE_TIER_KEYS,
    rateTierLabel,
} from '@/lib/products';
import type { RateTier } from '@/types';

/** The customer type (SR, PR, CR), which sets the rate new quotations use. */
withDefaults(
    defineProps<{
        initial?: RateTier | null;
        error?: string;
        /** Keeps the field id unique when the form opens over another one. */
        idPrefix?: string;
    }>(),
    { idPrefix: '' },
);
</script>

<template>
    <div class="grid content-start gap-2">
        <Label :for="`${idPrefix}rate_tier`">Customer Type</Label>
        <Select name="rate_tier" :default-value="initial ?? 'none'">
            <SelectTrigger :id="`${idPrefix}rate_tier`" class="w-full">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                <SelectItem value="none">Not set</SelectItem>
                <SelectItem
                    v-for="tier in RATE_TIER_KEYS"
                    :key="tier"
                    :value="tier"
                >
                    {{ rateTierLabel(tier) }}
                </SelectItem>
            </SelectContent>
        </Select>
        <p class="text-xs text-muted-foreground">
            New quotations are priced at this rate, or at
            {{ DEFAULT_RATE_TIER }} when not set.
        </p>
        <InputError :message="error" />
    </div>
</template>
