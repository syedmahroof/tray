<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

/** Asks which company a new record is for, but only while several are in view. */
defineProps<{ error?: string }>();

const company = computed(() => usePage().props.company);
</script>

<template>
    <div v-if="company && company.current === null" class="grid gap-2">
        <Label for="company_id">Company *</Label>
        <Select name="company_id">
            <SelectTrigger id="company_id" class="w-full">
                <SelectValue placeholder="Select a company" />
            </SelectTrigger>
            <SelectContent>
                <SelectItem
                    v-for="option in company.options"
                    :key="option.id"
                    :value="String(option.id)"
                >
                    {{ option.name }}
                </SelectItem>
            </SelectContent>
        </Select>
        <InputError :message="error" />
    </div>
</template>
