<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import { useLocalStorage } from '@vueuse/core';
import type { Component } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Card } from '@/components/ui/card';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';

/** A dashboard list that folds away, and stays folded on the next visit. */
const props = defineProps<{
    /** Names the card in the browser's memory and in tests. */
    name: string;
    title: string;
    icon: Component;
    color: string;
    total: number;
    emptyText: string;
    /** Where the rest of the list is, when the person may open it. */
    viewAllHref?: string;
}>();

const open = useLocalStorage(`dashboard-${props.name}-open`, true);
</script>

<template>
    <Card class="gap-0 overflow-hidden py-0" :data-test="`${name}-card`">
        <Collapsible v-model:open="open">
            <h2>
                <CollapsibleTrigger
                    class="flex w-full items-center gap-3 px-4 py-3 text-left outline-none hover:bg-accent/50 focus-visible:bg-accent"
                    :data-test="`${name}-toggle`"
                >
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg"
                        :style="{ color, backgroundColor: `${color}1a` }"
                    >
                        <component :is="icon" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1 font-semibold">{{
                        title
                    }}</span>
                    <Badge variant="secondary" class="tabular-nums">{{
                        total
                    }}</Badge>
                    <ChevronDown
                        class="size-4 shrink-0 text-muted-foreground transition-transform"
                        :class="{ 'rotate-180': open }"
                    />
                </CollapsibleTrigger>
            </h2>

            <CollapsibleContent class="border-t">
                <p
                    v-if="total === 0"
                    class="px-4 py-8 text-center text-sm text-muted-foreground"
                >
                    {{ emptyText }}
                </p>
                <div v-else class="max-h-[28rem] overflow-y-auto">
                    <slot />
                </div>
                <Link
                    v-if="total > 0 && viewAllHref"
                    :href="viewAllHref"
                    class="block border-t px-4 py-2.5 text-center text-sm font-medium hover:bg-accent/50"
                    :data-test="`${name}-view-all`"
                >
                    View all
                </Link>
            </CollapsibleContent>
        </Collapsible>
    </Card>
</template>
