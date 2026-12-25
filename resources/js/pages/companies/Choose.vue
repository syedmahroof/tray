<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { ChevronRight, Landmark } from '@lucide/vue';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import { switchMethod } from '@/routes/company';

const props = defineProps<{ next: string }>();

const options = computed(() => usePage().props.company?.options ?? []);

const choose = (companyId: number) =>
    router.post(
        switchMethod.url(),
        { company_id: companyId, next: props.next },
        { replace: true },
    );
</script>

<template>
    <Head title="Choose a company" />

    <div class="flex max-w-xl flex-col space-y-6">
        <Heading
            variant="small"
            title="Which company is this for?"
            description="Each company has its own branches, customers and suppliers"
        />

        <div class="grid grid-cols-1 gap-3">
            <button
                v-for="option in options"
                :key="option.id"
                type="button"
                class="flex items-center gap-3 rounded-lg border bg-card p-4 text-left font-medium transition-colors hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                :data-test="`choose-company-${option.id}`"
                @click="choose(option.id)"
            >
                <Landmark class="size-5 text-muted-foreground" />
                <span class="flex-1">{{ option.name }}</span>
                <ChevronRight class="size-4 text-muted-foreground" />
            </button>
        </div>
    </div>
</template>
