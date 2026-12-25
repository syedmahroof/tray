<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Mail, Users } from '@lucide/vue';
import PhoneLink from '@/components/PhoneLink.vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { ContactPerson } from '@/types';

defineProps<{
    contacts: ContactPerson[];
    /** Where contacts are added; leave out when the user may not edit. */
    editHref?: string;
}>();
</script>

<template>
    <Card>
        <CardHeader class="flex flex-row items-center gap-2 border-b pb-3">
            <Users class="h-5 w-5 text-[#0891b2]" />
            <CardTitle class="text-base font-semibold"
                >Additional Contacts ({{ contacts.length }})</CardTitle
            >
        </CardHeader>
        <CardContent v-if="contacts.length === 0" class="pt-6">
            <p
                class="rounded-lg border border-dashed py-3 text-center text-sm text-muted-foreground"
            >
                No additional contacts.
                <Link
                    v-if="editHref"
                    :href="editHref"
                    class="font-medium text-primary hover:underline"
                    >Add one</Link
                >
            </p>
        </CardContent>
        <CardContent
            v-else
            class="grid grid-cols-1 gap-3 pt-6 sm:grid-cols-2 lg:grid-cols-3"
        >
            <div
                v-for="contact in contacts"
                :key="contact.id"
                class="space-y-1 rounded-lg border p-3"
                data-test="additional-contact"
            >
                <p class="text-sm font-semibold">{{ contact.name }}</p>
                <p v-if="contact.role" class="text-xs text-muted-foreground">
                    {{ contact.role }}
                </p>
                <p
                    v-if="contact.phone"
                    class="flex items-center gap-1.5 text-sm"
                >
                    <PhoneLink :phone="contact.phone" />
                </p>
                <p
                    v-if="contact.email"
                    class="flex items-center gap-1.5 text-sm"
                >
                    <Mail class="h-3.5 w-3.5 text-blue-500" />
                    {{ contact.email }}
                </p>
            </div>
        </CardContent>
    </Card>
</template>
