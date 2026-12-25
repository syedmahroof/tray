<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import CompanySettingsCard from '@/components/admin/CompanySettingsCard.vue';
import Heading from '@/components/Heading.vue';
import { index } from '@/routes/companies';
import type {
    CompanyBrandOption,
    CompanySettings,
    CompanyUserOption,
} from '@/types';

defineProps<{
    companies: CompanySettings[];
    brands: CompanyBrandOption[];
    users: CompanyUserOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Companies', href: index() }],
    },
});
</script>

<template>
    <Head title="Companies" />

    <div class="flex max-w-4xl flex-col space-y-6">
        <Heading
            variant="small"
            title="Companies"
            description="Choose who works for each company and which products it can see."
        />

        <CompanySettingsCard
            v-for="company in companies"
            :key="company.id"
            :company="company"
            :brands="brands"
            :users="users"
        />
    </div>
</template>
