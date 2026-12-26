<script setup lang="ts">
import { Label } from '@/components/ui/label';

defineProps<{ label: string }>();
</script>

<template>
    <div role="group" :aria-label="label" class="grid min-w-0 gap-1.5">
        <Label as="span" class="text-xs text-muted-foreground">{{
            label
        }}</Label>
        <slot />
    </div>
</template>
