<script setup lang="ts">
import { ChevronDown, Search, SlidersHorizontal, X } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { Input } from '@/components/ui/input';
import type { ActiveFilter } from '@/lib/activeFilters';

/**
 * The filters above a list: search and the `quick` ones stay in view, the
 * rest unfold from a button. Those switched on show as tags either way.
 */
defineProps<{
    searchPlaceholder: string;
    /** The folded-away filters that are switched on. */
    active: ActiveFilter[];
    /** Whether anything at all, search included, narrows the list. */
    clearable: boolean;
}>();

const search = defineModel<string>('search', { required: true });

const emit = defineEmits<{ change: []; clear: [] }>();

/** Whether the folded-away filters are showing. */
const open = defineModel<boolean>('open', { default: false });

const remove = (filter: ActiveFilter) => {
    filter.clear();
    emit('change');
};
</script>

<template>
    <Collapsible v-model:open="open" class="space-y-3" data-test="list-filters">
        <div class="flex flex-wrap items-center gap-2">
            <div class="relative w-full sm:w-64 sm:flex-1 lg:max-w-sm">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    type="search"
                    :placeholder="searchPlaceholder"
                    :aria-label="searchPlaceholder"
                    class="px-9"
                    data-test="search-input"
                />
            </div>

            <div
                v-if="$slots.quick"
                class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto sm:[&>*]:w-44"
            >
                <slot name="quick" />
            </div>

            <CollapsibleTrigger as-child>
                <Button
                    variant="outline"
                    class="flex-1 sm:flex-none"
                    data-test="toggle-filters"
                >
                    <SlidersHorizontal />
                    Filters
                    <Badge v-if="active.length > 0" class="tabular-nums">{{
                        active.length
                    }}</Badge>
                    <ChevronDown
                        class="transition-transform"
                        :class="{ 'rotate-180': open }"
                    />
                </Button>
            </CollapsibleTrigger>

            <Button
                v-if="clearable"
                variant="ghost"
                class="text-muted-foreground"
                data-test="clear-filters"
                @click="emit('clear')"
            >
                <X /> Clear all
            </Button>
        </div>

        <CollapsibleContent>
            <div
                class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,12rem),1fr))] gap-3 rounded-lg border bg-muted/40 p-4 [&_button]:bg-background [&_input]:bg-background"
                data-test="filter-panel"
            >
                <slot />
            </div>
        </CollapsibleContent>

        <ul v-if="active.length > 0" class="flex flex-wrap gap-2">
            <li
                v-for="filter in active"
                :key="`${filter.label}-${filter.value}`"
                class="flex max-w-full items-center gap-1 rounded-full border bg-accent py-0.5 pr-1 pl-3 text-xs"
                data-test="active-filter"
            >
                <span class="truncate">
                    <span class="text-muted-foreground"
                        >{{ filter.label }}:</span
                    >
                    {{ filter.value }}
                </span>
                <button
                    type="button"
                    class="rounded-full p-1 text-muted-foreground hover:bg-background hover:text-foreground"
                    :aria-label="`Remove ${filter.label} filter`"
                    @click="remove(filter)"
                >
                    <X class="size-3" />
                </button>
            </li>
        </ul>
    </Collapsible>
</template>
