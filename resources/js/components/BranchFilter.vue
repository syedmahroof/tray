<script setup lang="ts">
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { NamedOption } from '@/types';

withDefaults(
    defineProps<{
        /** The branches the signed-in user may see. */
        branches: NamedOption[];
        /** Show a title above the picker. */
        labelled?: boolean;
    }>(),
    { labelled: false },
);

/** The chosen branch id, or "all" for no filter. */
const branchId = defineModel<string>({ required: true });

const emit = defineEmits<{ change: [] }>();
</script>

<template>
    <div
        v-if="branches.length > 0"
        class="grid w-full min-w-0 gap-1.5"
        :class="{ 'sm:w-[180px]': !labelled }"
        data-test="branch-filter"
    >
        <Label v-if="labelled" class="text-xs text-muted-foreground"
            >Branch</Label
        >
        <Select v-model="branchId" @update:model-value="emit('change')">
            <SelectTrigger class="w-full" aria-label="Filter by branch">
                <SelectValue placeholder="All branches" />
            </SelectTrigger>
            <SelectContent>
                <SelectItem value="all">All branches</SelectItem>
                <SelectItem
                    v-for="branch in branches"
                    :key="branch.id"
                    :value="String(branch.id)"
                >
                    {{ branch.name }}
                </SelectItem>
            </SelectContent>
        </Select>
    </div>
</template>
