<script setup lang="ts">
import { computed } from 'vue';
import Combobox from '@/components/Combobox.vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { FilterOption } from '@/lib/activeFilters';

/** Lists longer than this can be searched instead of scrolled. */
const SEARCHABLE_FROM = 10;

const props = defineProps<{
    options: FilterOption[];
    /** What "no filter" reads as, e.g. "All builders". */
    allLabel: string;
}>();

/** The chosen value, or "all" for no filter. */
const model = defineModel<string>({ required: true });

const emit = defineEmits<{ change: [] }>();

const optionsWithAll = computed(() => [
    { value: 'all', label: props.allLabel },
    ...props.options,
]);

const pick = (value: unknown) => {
    // Choosing the current option again in a searchable list clears it.
    model.value = value ? String(value) : 'all';
    emit('change');
};
</script>

<template>
    <div class="min-w-0">
        <Combobox
            v-if="options.length >= SEARCHABLE_FROM"
            :model-value="model"
            :options="optionsWithAll"
            :placeholder="allLabel"
            @update:model-value="pick"
        />
        <Select v-else :model-value="model" @update:model-value="pick">
            <SelectTrigger class="w-full">
                <SelectValue :placeholder="allLabel" />
            </SelectTrigger>
            <SelectContent>
                <SelectItem
                    v-for="option in optionsWithAll"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </SelectItem>
            </SelectContent>
        </Select>
    </div>
</template>
