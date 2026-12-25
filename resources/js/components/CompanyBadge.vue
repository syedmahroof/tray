<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';

/** Tells records apart by company, but only while several are in view. */
defineProps<{ name?: string | null }>();
</script>

<template>
    <Badge
        v-if="name && usePage().props.company?.current === null"
        variant="outline"
        class="font-normal"
    >
        {{ name }}
    </Badge>
</template>
