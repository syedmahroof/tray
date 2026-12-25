<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Check, ChevronsUpDown, Landmark } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { switchMethod } from '@/routes/company';

const company = computed(() => usePage().props.company);
const options = computed(() => company.value?.options ?? []);
const currentName = computed(
    () =>
        options.value.find((option) => option.id === company.value?.current)
            ?.name ?? 'All companies',
);

const choices = computed(() => [
    { id: null, name: 'All companies' },
    ...options.value,
]);

const choose = (companyId: number | null) => {
    if (companyId !== company.value?.current) {
        router.post(switchMethod.url(), { company_id: companyId });
    }
};
</script>

<template>
    <DropdownMenu v-if="options.length > 1">
        <DropdownMenuTrigger as-child>
            <Button
                variant="outline"
                size="sm"
                class="h-9 gap-1.5 px-2"
                :aria-label="`Company: ${currentName}`"
                data-test="company-switcher"
            >
                <Landmark class="size-4" />
                <span class="hidden max-w-32 truncate lg:inline">
                    {{ currentName }}
                </span>
                <ChevronsUpDown
                    class="hidden size-3.5 text-muted-foreground lg:inline"
                />
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-52">
            <DropdownMenuLabel>Show records of</DropdownMenuLabel>
            <DropdownMenuItem
                v-for="choice in choices"
                :key="choice.id ?? 'all'"
                :data-test="`company-${choice.id ?? 'all'}`"
                @select="choose(choice.id)"
            >
                <Check
                    class="size-4"
                    :class="{ invisible: choice.id !== company?.current }"
                />
                {{ choice.name }}
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
