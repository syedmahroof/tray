<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Building,
    Building2,
    ChartColumnBig,
    ChartPie,
    ClipboardCheck,
    ClipboardList,
    Contact,
    FileText,
    Globe,
    CalendarDays,
    HardHat,
    IdCard,
    LayoutGrid,
    ListTodo,
    Package,
    PlaneTakeoff,
    Route as RouteIcon,
    Shapes,
    Shield,
    StickyNote,
    Tags,
    Truck,
    UserRound,
    Users,
    Wallet,
    Landmark,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { show as analyticsShow } from '@/routes/analytics';
import { index as branchesIndex } from '@/routes/branches';
import { index as brandsIndex } from '@/routes/brands';
import { index as buildersIndex } from '@/routes/builders';
import { index as companiesIndex } from '@/routes/companies';
import { index as contactTypesIndex } from '@/routes/contact-types';
import { index as contactsIndex } from '@/routes/contacts';
import { index as countriesIndex } from '@/routes/countries';
import { index as customersIndex } from '@/routes/customers';
import {
    index as enquiriesIndex,
    kanban as enquiriesKanban,
} from '@/routes/enquiries';

import { index as productCategoriesIndex } from '@/routes/product-categories';
import {
    index as productsIndex,
    priceList as productsPriceList,
} from '@/routes/products';
import { index as projectCategoriesIndex } from '@/routes/project-categories';
import { index as projectsIndex } from '@/routes/projects';
import { index as purchaseOrdersIndex } from '@/routes/purchase-orders';
import { index as quotationsIndex } from '@/routes/quotations';
import { index as reportsIndex } from '@/routes/reports';
import { index as rolesIndex } from '@/routes/roles';
import { index as routesIndex } from '@/routes/routes';
import { index as salesOrdersIndex } from '@/routes/sales-orders';
import { index as notesIndex } from '@/routes/sticky-notes';
import { index as suppliersIndex } from '@/routes/suppliers';
import { index as tasksIndex } from '@/routes/tasks';
import { index as usersIndex } from '@/routes/users';
import { index as visitReportsIndex } from '@/routes/visit-reports';
import type { NavItem } from '@/types';

const dashboardUrl = dashboard().url;

/** Drop the entries whose permission check failed. */
const navItems = (items: Array<NavItem | false>): NavItem[] =>
    items.filter((item): item is NavItem => Boolean(item));

const permissions = computed(() => usePage().props.auth.permissions);

const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboardUrl,
            icon: LayoutGrid,
            color: '#4f46e5',
        },
        {
            title: 'Notes',
            href: notesIndex(),
            icon: StickyNote,
            color: '#b45309',
        },
    ];

    if (permissions.value.includes('tasks.view')) {
        items.push({
            title: 'Tasks',
            href: tasksIndex(),
            icon: ListTodo,
            color: '#0d9488',
        });
    }

    const masterSubItems = navItems([
        permissions.value.includes('countries.view') && {
            title: 'Countries',
            href: countriesIndex(),
            icon: Globe,
            color: '#16a34a',
        },
        permissions.value.includes('project-categories.view') && {
            title: 'Project Categories',
            href: projectCategoriesIndex(),
            icon: Shapes,
            color: '#7c3aed',
        },
        permissions.value.includes('product-categories.view') && {
            title: 'Product Categories',
            href: productCategoriesIndex(),
            icon: Tags,
            color: '#ca8a04',
        },
        permissions.value.includes('contact-types.view') && {
            title: 'Contact Types',
            href: contactTypesIndex(),
            icon: Contact,
            color: '#0d9488',
        },
        permissions.value.includes('routes.view') && {
            title: 'Routes',
            href: routesIndex(),
            icon: RouteIcon,
            color: '#0284c7',
        },
        permissions.value.includes('suppliers.view') && {
            title: 'Suppliers',
            href: suppliersIndex(),
            icon: Truck,
            color: '#ea580c',
        },
    ]);

    if (masterSubItems.length > 0) {
        items.push({
            title: 'Masters',
            href: '#',
            icon: Shapes,
            color: '#7c3aed',
            items: masterSubItems,
        });
    }

    return items;
});

const adminNavItems = computed<NavItem[]>(() => {
    const items: Array<NavItem | false> = [
        permissions.value.includes('users.view') && {
            title: 'Users',
            href: usersIndex(),
            icon: Users,
            color: '#db2777',
        },
        permissions.value.includes('roles.view') && {
            title: 'Roles',
            href: rolesIndex(),
            icon: Shield,
            color: '#9333ea',
        },
        permissions.value.includes('companies.view') &&
            usePage().props.company?.coversGroup === true && {
                title: 'Companies',
                href: companiesIndex(),
                icon: Landmark,
                color: '#0d9488',
            },
        permissions.value.includes('branches.view') && {
            title: 'Branches',
            href: branchesIndex(),
            icon: Building2,
            color: '#0891b2',
        },
    ];

    return navItems(items);
});

const catalogNavItems = computed<NavItem[]>(() => {
    const items: Array<NavItem | false> = [
        permissions.value.includes('builders.view') && {
            title: 'Builders',
            href: buildersIndex(),
            icon: HardHat,
            color: '#ea580c',
        },
        permissions.value.includes('projects.view') && {
            title: 'Projects',
            href: projectsIndex(),
            icon: Building,
            color: '#4f46e5',
        },
        permissions.value.includes('products.view') && {
            title: 'Products',
            href: productsIndex(),
            icon: Package,
            color: '#059669',
            items: navItems([
                { title: 'All Products', href: productsIndex() },
                permissions.value.includes('products.price.view') && {
                    title: 'Price List',
                    href: productsPriceList(),
                },
                permissions.value.includes('product-categories.view') && {
                    title: 'Categories',
                    href: productCategoriesIndex(),
                },
                permissions.value.includes('brands.view') && {
                    title: 'Brands',
                    href: brandsIndex(),
                },
            ]),
        },
    ];

    return navItems(items);
});

/**
 * The Analytics sub-menu, one entry per section the user may open. Mirrors
 * AnalyticsController::SECTIONS, which enforces the same permissions.
 */
const analyticsSections: [key: string, title: string, permission: string][] = [
    ['quotations', 'Sales & Quotations', 'quotations.view'],
    ['sales-orders', 'Sales Orders', 'sales-orders.view'],
    ['purchase-orders', 'Purchase Orders', 'purchase-orders.view'],
    ['enquiries', 'Enquiries', 'enquiries.view'],
    ['visit-reports', 'Visit Reports', 'visit-reports.view'],
    ['team', 'Team Performance', 'reports.view'],
    ['customers', 'Customers', 'customers.view'],
    ['contacts', 'Contacts', 'contacts.view'],
    ['projects', 'Projects', 'projects.view'],
    ['builders', 'Builders', 'builders.view'],
    ['products', 'Products & Brands', 'reports.view'],
    ['routes-locations', 'Routes & Locations', 'reports.view'],
];

const analyticsItems = computed(() =>
    analyticsSections
        .filter(([, , permission]) => permissions.value.includes(permission))
        .map(([key, title]) => ({ title, href: analyticsShow(key) })),
);

const crmNavItems = computed<NavItem[]>(() => {
    const items: Array<NavItem | false> = [
        permissions.value.includes('contacts.view') && {
            title: 'Contacts',
            href: contactsIndex(),
            icon: IdCard,
            color: '#2563eb',
        },
        permissions.value.includes('customers.view') && {
            title: 'Customers',
            href: customersIndex(),
            icon: UserRound,
            color: '#65a30d',
        },
        permissions.value.includes('enquiries.view') && {
            title: 'Enquiries',
            href: enquiriesIndex(),
            icon: ClipboardList,
            color: '#d97706',
            items: [
                { title: 'List', href: enquiriesIndex() },
                { title: 'Kanban', href: enquiriesKanban() },
            ],
        },
        permissions.value.includes('visit-reports.view') && {
            title: 'Visit Reports',
            href: visitReportsIndex(),
            icon: ClipboardCheck,
            color: '#0ea5e9',
        },
        permissions.value.includes('quotations.view') && {
            title: 'Quotations',
            href: quotationsIndex(),
            icon: FileText,
            color: '#4f46e5',
        },
        permissions.value.includes('sales-orders.view') && {
            title: 'Sales Orders',
            href: salesOrdersIndex(),
            icon: ClipboardList,
            color: '#16a34a',
        },
        permissions.value.includes('purchase-orders.view') && {
            title: 'Purchase Orders',
            href: purchaseOrdersIndex(),
            icon: Wallet,
            color: '#ea580c',
        },
        analyticsItems.value.length > 0 && {
            title: 'Analytics',
            href: analyticsItems.value[0].href,
            icon: ChartPie,
            color: '#db2777',
            items: analyticsItems.value,
        },
        permissions.value.includes('reports.view') && {
            title: 'Reports',
            href: reportsIndex(),
            icon: ChartColumnBig,
            color: '#0ea5e9',
        },
    ];

    return navItems(items);
});

const combinedNavItems = computed<NavItem[]>(() => {
    return [...mainNavItems.value, ...catalogNavItems.value];
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboardUrl">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="combinedNavItems" />
            <NavMain
                v-if="crmNavItems.length > 0"
                label="CRM"
                :items="crmNavItems"
            />

            <NavMain
                v-if="adminNavItems.length > 0"
                label="Administration"
                :items="adminNavItems"
            />
        </SidebarContent>
    </Sidebar>
</template>
