<script setup>
import { ref, computed } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import { Link, usePage } from '@inertiajs/vue3';

const showingNavigationDropdown = ref(false);
const page = usePage();

const isServicesActive = computed(() => {
    return page.props.route?.current('settings.client-categories.*') ||
           page.props.route?.current('settings.marketing-partners.*') ||
           page.props.route?.current('settings.providers.*') ||
           page.props.route?.current('clients.*') ||
           page.props.route?.current('client-credentials.*') ||
           page.props.route?.current('domains.*') ||
           page.props.route?.current('hosting-services.*') ||
           page.props.route?.current('ssl-certificates.*');
});

const servicesButtonClasses = computed(() => {
    return isServicesActive.value
        ? 'inline-flex items-center px-1 pt-1 border-b-2 border-indigo-400 text-sm font-medium leading-5 text-gray-900 focus:outline-none focus:border-indigo-700 transition duration-150 ease-in-out'
        : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium leading-5 text-gray-500 hover:text-gray-700 hover:border-gray-300 focus:outline-none focus:text-gray-700 focus:border-gray-300 transition duration-150 ease-in-out';
});
</script>

<template>
    <div>
        <div class="min-h-screen bg-gray-100">
            <nav
                class="border-b border-gray-100 bg-white"
            >
                <!-- Primary Navigation Menu -->
                <div class="page-container">
                    <div class="flex h-16 justify-between">
                        <div class="flex">
                            <!-- Logo -->
                            <div class="flex shrink-0 items-center">
                                <Link :href="route('dashboard')">
                                    <ApplicationLogo
                                        class="block h-9 w-auto fill-current text-gray-800"
                                    />
                                </Link>
                            </div>

                            <!-- Navigation Links -->
                            <div
                                class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex"
                            >
                                <NavLink
                                    :href="route('dashboard')"
                                    :active="route().current('dashboard')"
                                >
                                    Dashboard
                                </NavLink>

                                <div class="inline-flex items-center">
                                    <Dropdown align="bottom" width="48">
                                        <template #trigger>
                                            <span class="inline-flex rounded-md">
                                                <button
                                                    type="button"
                                                    :class="servicesButtonClasses"
                                                >
                                                    Services

                                                    <svg
                                                        class="-me-0.5 ms-2 h-4 w-4 transition-transform duration-150 ease-in-out"
                                                        :class="{ 'rotate-180': isServicesActive }"
                                                        xmlns="http://www.w3.org/2000/svg"
                                                        viewBox="0 0 20 20"
                                                        fill="currentColor"
                                                    >
                                                        <path
                                                            fill-rule="evenodd"
                                                            d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                            clip-rule="evenodd"
                                                        />
                                                    </svg>
                                                </button>
                                            </span>
                                        </template>

                                        <template #content>
                                            <DropdownLink
                                                :href="route('settings.client-categories.index')"
                                            >
                                                Client Categories
                                            </DropdownLink>
                                            <DropdownLink
                                                :href="route('settings.marketing-partners.index')"
                                            >
                                                Marketing Partner
                                            </DropdownLink>
                                            <DropdownLink
                                                :href="route('settings.providers.index')"
                                            >
                                                Provider
                                            </DropdownLink>
                                            <DropdownLink
                                                :href="route('clients.index')"
                                            >
                                                Clients
                                            </DropdownLink>
                                            <DropdownLink
                                                v-if="$page.props.auth.canViewClientCredentials"
                                                :href="route('client-credentials.index')"
                                            >
                                                Super Admin Pass
                                            </DropdownLink>
                                            <DropdownLink
                                                :href="route('domains.index')"
                                            >
                                                Domains
                                            </DropdownLink>
                                            <DropdownLink
                                                :href="route('hosting-services.index')"
                                            >
                                                Hosting
                                            </DropdownLink>
                                            <DropdownLink
                                                :href="route('ssl-certificates.index')"
                                            >
                                                SSL Certificates
                                            </DropdownLink>
                                        </template>
                                    </Dropdown>
                                </div>
                                <NavLink
                                    :href="route('bills.index')"
                                    :active="route().current('bills.*')"
                                >
                                    Bills
                                </NavLink>
                                <NavLink
                                    :href="route('employees.index')"
                                    :active="route().current('employees.*')"
                                >
                                    Employees
                                </NavLink>
                                <NavLink
                                    :href="route('payroll.index')"
                                    :active="route().current('payroll.*')"
                                >
                                    Payroll
                                </NavLink>
                                <NavLink
                                    :href="route('user-management.index')"
                                    :active="route().current('user-management.*')"
                                >
                                    Manage Users
                                </NavLink>
                            </div>
                        </div>

                        <div class="hidden sm:ms-6 sm:flex sm:items-center">
                            <!-- Settings Dropdown -->
                            <div class="relative ms-3">
                                <Dropdown align="right" width="48">
                                    <template #trigger>
                                        <span class="inline-flex rounded-md">
                                            <button
                                                type="button"
                                                class="inline-flex items-center rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-gray-500 transition duration-150 ease-in-out hover:text-gray-700 focus:outline-none"
                                            >
                                                {{ $page.props.auth.user.name }}

                                                <svg
                                                    class="-me-0.5 ms-2 h-4 w-4"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        fill-rule="evenodd"
                                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                        clip-rule="evenodd"
                                                    />
                                                </svg>
                                            </button>
                                        </span>
                                    </template>

                                    <template #content>
                                        <DropdownLink
                                            :href="route('profile.edit')"
                                        >
                                            Profile
                                        </DropdownLink>
                                        <DropdownLink
                                            :href="route('activity-logs.index')"
                                        >
                                            Activity Logs
                                        </DropdownLink>
                                        <DropdownLink
                                            :href="route('logout')"
                                            method="post"
                                            as="button"
                                        >
                                            Log Out
                                        </DropdownLink>
                                    </template>
                                </Dropdown>
                            </div>
                        </div>

                        <!-- Hamburger -->
                        <div class="-me-2 flex items-center sm:hidden">
                            <button
                                @click="
                                    showingNavigationDropdown =
                                        !showingNavigationDropdown
                                "
                                class="inline-flex items-center justify-center rounded-md p-2 text-gray-400 transition duration-150 ease-in-out hover:bg-gray-100 hover:text-gray-500 focus:bg-gray-100 focus:text-gray-500 focus:outline-none"
                            >
                                <svg
                                    class="h-6 w-6"
                                    stroke="currentColor"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        :class="{
                                            hidden: showingNavigationDropdown,
                                            'inline-flex':
                                                !showingNavigationDropdown,
                                        }"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M4 6h16M4 12h16M4 18h16"
                                    />
                                    <path
                                        :class="{
                                            hidden: !showingNavigationDropdown,
                                            'inline-flex':
                                                showingNavigationDropdown,
                                        }"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Responsive Navigation Menu -->
                <div
                    :class="{
                        block: showingNavigationDropdown,
                        hidden: !showingNavigationDropdown,
                    }"
                    class="sm:hidden"
                >
                    <div class="space-y-1 pb-3 pt-2">
                        <ResponsiveNavLink
                            :href="route('dashboard')"
                            :active="route().current('dashboard')"
                        >
                            Dashboard
                        </ResponsiveNavLink>
                        <div class="border-t border-gray-200 pb-1 pt-4">
                            <div class="px-4">
                                <div class="text-base font-medium text-gray-800">
                                    Services
                                </div>
                            </div>
                            <div class="mt-1 space-y-1">
                                <ResponsiveNavLink
                                    :href="route('settings.client-categories.index')"
                                    :active="route().current('settings.client-categories.*')"
                                >
                                    Client Categories
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    :href="route('settings.marketing-partners.index')"
                                    :active="route().current('settings.marketing-partners.*')"
                                >
                                    Marketing Partner
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    :href="route('settings.providers.index')"
                                    :active="route().current('settings.providers.*')"
                                >
                                    Provider
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    :href="route('clients.index')"
                                    :active="route().current('clients.*')"
                                >
                                    Clients
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    v-if="$page.props.auth.canViewClientCredentials"
                                    :href="route('client-credentials.index')"
                                    :active="route().current('client-credentials.*')"
                                >
                                    Super Admin Pass
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    :href="route('domains.index')"
                                    :active="route().current('domains.*')"
                                >
                                    Domains
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    :href="route('hosting-services.index')"
                                    :active="route().current('hosting-services.*')"
                                >
                                    Hosting
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    :href="route('ssl-certificates.index')"
                                    :active="route().current('ssl-certificates.*')"
                                >
                                    SSL Certificates
                                </ResponsiveNavLink>
                            </div>
                        </div>
                        
                        <ResponsiveNavLink
                            :href="route('bills.index')"
                            :active="route().current('bills.*')"
                        >
                            Bills
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            :href="route('employees.index')"
                            :active="route().current('employees.*')"
                        >
                            Employees
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            :href="route('payroll.index')"
                            :active="route().current('payroll.*')"
                        >
                            Payroll
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            :href="route('user-management.index')"
                            :active="route().current('user-management.*')"
                        >
                            Manage Users
                        </ResponsiveNavLink>
                    </div>

                    <!-- Responsive Settings Options -->
                    <div
                        class="border-t border-gray-200 pb-1 pt-4"
                    >
                        <div class="px-4">
                            <div
                                class="text-base font-medium text-gray-800"
                            >
                                {{ $page.props.auth.user.name }}
                            </div>
                            <div class="text-sm font-medium text-gray-500">
                                {{ $page.props.auth.user.email }}
                            </div>
                        </div>

                        <div class="mt-3 space-y-1">
                            <ResponsiveNavLink :href="route('profile.edit')">
                                Profile
                            </ResponsiveNavLink>
                            <ResponsiveNavLink
                                :href="route('activity-logs.index')"
                                :active="route().current('activity-logs.*')"
                            >
                                Activity Logs
                            </ResponsiveNavLink>
                            <ResponsiveNavLink
                                :href="route('logout')"
                                method="post"
                                as="button"
                            >
                                Log Out
                            </ResponsiveNavLink>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Page Heading -->
            <header
                class="bg-white shadow"
                v-if="$slots.header"
            >
                <div class="page-container py-6">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Content -->
            <main>
                <slot />
            </main>
        </div>
    </div>
</template>
