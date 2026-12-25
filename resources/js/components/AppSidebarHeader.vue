<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Building2, ClipboardList, HardHat, Users } from '@lucide/vue';
import AppearanceToggleDropdown from '@/components/AppearanceToggleDropdown.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import CompanySwitcher from '@/components/CompanySwitcher.vue';
import GlobalSearchBar from '@/components/GlobalSearchBar.vue';
import HeaderUserMenu from '@/components/HeaderUserMenu.vue';
import NotificationsDropdown from '@/components/NotificationsDropdown.vue';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { index as buildersIndex } from '@/routes/builders';
import { index as contactsIndex } from '@/routes/contacts';
import { index as projectsIndex } from '@/routes/projects';
import { index as visitReportsIndex } from '@/routes/visit-reports';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const shortcuts = [
    {
        label: 'Builders',
        href: buildersIndex(),
        icon: HardHat,
        color: '#ea580c',
    },
    {
        label: 'Projects',
        href: projectsIndex(),
        icon: Building2,
        color: '#4f46e5',
    },
    { label: 'Contacts', href: contactsIndex(), icon: Users, color: '#2563eb' },
    {
        label: 'Visit Reports',
        href: visitReportsIndex(),
        icon: ClipboardList,
        color: '#0ea5e9',
    },
];
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-sidebar-border/70 px-4 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
    >
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <SidebarTrigger class="-ml-1 shrink-0" />
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>

        <div class="flex shrink-0 items-center gap-1">
            <TooltipProvider :delay-duration="0">
                <nav class="mr-1 hidden items-center gap-0.5 md:flex">
                    <Tooltip
                        v-for="shortcut in shortcuts"
                        :key="shortcut.label"
                    >
                        <TooltipTrigger as-child>
                            <Button
                                variant="ghost"
                                size="icon"
                                as-child
                                :aria-label="shortcut.label"
                            >
                                <Link :href="shortcut.href">
                                    <component
                                        :is="shortcut.icon"
                                        class="h-4 w-4"
                                        :style="{ color: shortcut.color }"
                                    />
                                </Link>
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>
                            <p>{{ shortcut.label }}</p>
                        </TooltipContent>
                    </Tooltip>
                </nav>
            </TooltipProvider>

            <!-- On a phone the search is an icon that opens when tapped. -->
            <div
                class="w-10 transition-[width] focus-within:w-40 sm:mr-2 sm:w-auto sm:focus-within:w-auto"
            >
                <GlobalSearchBar />
            </div>
            <CompanySwitcher />
            <AppearanceToggleDropdown />
            <NotificationsDropdown />
            <HeaderUserMenu />
        </div>
    </header>
</template>
