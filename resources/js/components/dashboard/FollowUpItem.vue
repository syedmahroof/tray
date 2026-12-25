<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { CalendarDays, ChevronDown, Phone } from '@lucide/vue';
import { computed } from 'vue';
import PhoneLink from '@/components/PhoneLink.vue';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { formatDate } from '@/lib/utils';
import {
    create as createVisitReport,
    show as showVisitReport,
} from '@/routes/visit-reports';
import type { FollowUp } from '@/types';

/** Who to follow up with; the rest of the last visit unfolds below. */
const props = defineProps<{ followUp: FollowUp }>();

const permissions = computed(() => usePage().props.auth.permissions);

const main = computed(() => props.followUp.parties[0]);
const callOnly = computed(() => !props.followUp.actions.includes('meet'));
const phone = computed(
    () => props.followUp.parties.find((party) => party.phone)?.phone,
);

const partyLabels = {
    contact: 'Contact',
    customer: 'Customer',
    builder: 'Builder',
    project: 'Project',
};
</script>

<template>
    <Collapsible
        v-slot="{ open }"
        as="li"
        class="border-b last:border-0"
        :data-test="`follow-up-${followUp.id}`"
    >
        <div class="flex items-center gap-1 pr-3 hover:bg-accent/50">
            <CollapsibleTrigger
                class="flex min-w-0 flex-1 items-center gap-3 py-3 pl-4 text-left outline-none focus-visible:bg-accent"
                :data-test="`follow-up-${followUp.id}-toggle`"
            >
                <span
                    class="flex size-8 shrink-0 items-center justify-center rounded-full"
                    :class="
                        callOnly
                            ? 'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300'
                            : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'
                    "
                >
                    <Phone v-if="callOnly" class="size-4" />
                    <CalendarDays v-else class="size-4" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-medium">
                        {{ main?.name ?? followUp.objective }}
                        <span
                            v-if="followUp.parties.length > 1"
                            class="text-xs font-normal text-muted-foreground"
                        >
                            +{{ followUp.parties.length - 1 }}
                        </span>
                    </span>
                    <span class="block truncate text-xs text-muted-foreground">
                        {{
                            followUp.actions
                                .map((action) =>
                                    action === 'meet' ? 'Meet' : 'Call',
                                )
                                .join(' and ')
                        }}
                        <template v-if="followUp.report">
                            &bull; {{ followUp.report }}
                        </template>
                    </span>
                </span>
                <ChevronDown
                    class="size-4 shrink-0 text-muted-foreground transition-transform"
                    :class="{ 'rotate-180': open }"
                />
            </CollapsibleTrigger>
            <Button
                v-if="phone"
                variant="ghost"
                size="icon"
                as-child
                class="shrink-0 text-green-600"
            >
                <a
                    :href="`tel:${phone.replace(/[^\d+]/g, '')}`"
                    :aria-label="`Call ${main?.name}`"
                >
                    <Phone class="size-4" />
                </a>
            </Button>
        </div>

        <CollapsibleContent class="bg-muted/40 px-4 py-3">
            <dl
                class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5 text-sm [&_dd]:min-w-0 [&_dd]:break-words [&_dt]:text-muted-foreground"
            >
                <template
                    v-for="party in followUp.parties"
                    :key="`${party.type}-${party.id}`"
                >
                    <dt>{{ partyLabels[party.type] }}</dt>
                    <dd>
                        <div>{{ party.name }}</div>
                        <PhoneLink v-if="party.phone" :phone="party.phone" />
                    </dd>
                </template>
                <dt>Last visit</dt>
                <dd>
                    {{ formatDate(followUp.visit_date) }} &bull;
                    {{ followUp.visit_type }}
                </dd>
                <dt>Purpose</dt>
                <dd>{{ followUp.objective }}</dd>
                <template v-if="followUp.location">
                    <dt>Location</dt>
                    <dd>{{ followUp.location }}</dd>
                </template>
                <template v-if="followUp.report">
                    <dt>Notes</dt>
                    <dd class="whitespace-pre-line">{{ followUp.report }}</dd>
                </template>
            </dl>
            <div class="mt-3 flex flex-wrap gap-2">
                <Button
                    v-if="permissions.includes('visit-reports.view')"
                    size="sm"
                    variant="outline"
                    as-child
                >
                    <Link :href="showVisitReport(followUp.id)">
                        Open last visit
                    </Link>
                </Button>
                <Button
                    v-if="main && permissions.includes('visit-reports.create')"
                    size="sm"
                    as-child
                >
                    <Link
                        :href="
                            createVisitReport({
                                query: { [`${main.type}_id`]: main.id },
                            })
                        "
                    >
                        New visit report
                    </Link>
                </Button>
            </div>
        </CollapsibleContent>
    </Collapsible>
</template>
