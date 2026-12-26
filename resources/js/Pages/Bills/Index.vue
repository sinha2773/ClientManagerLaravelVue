<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Bills Management</h2>
                <PrimaryButton @click="() => $inertia.visit(route('bills.create'))">
                    Create New Bill
                </PrimaryButton>
            </div>
        </template>

        <div class="py-12">
            <div class="page-container">
                <!-- Filters -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Filters</h3>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3 xl:grid-cols-6">
                            <div>
                                <InputLabel for="search" value="Search" />
                                <TextInput
                                    id="search"
                                    v-model="filters.search"
                                    type="text"
                                    placeholder="Bill number, description, client..."
                                    class="mt-1 block w-full"
                                    @input="applyFilters"
                                />
                            </div>
                            <div>
                                <InputLabel for="payment_status" value="Payment Status" />
                                <select
                                    id="payment_status"
                                    v-model="filters.payment_status"
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                    @change="applyFilters"
                                >
                                    <option value="">All Payment Status</option>
                                    <option value="unpaid">Unpaid</option>
                                    <option value="partially_paid">Partially Paid</option>
                                    <option value="paid">Paid</option>
                                </select>
                            </div>
                            <div>
                                <InputLabel for="status" value="Status" />
                                <select
                                    id="status"
                                    v-model="filters.status"
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                    @change="applyFilters"
                                >
                                    <option value="">All Status</option>
                                    <option value="draft">Draft</option>
                                    <option value="sent">Approved</option>
                                    <option value="overdue">Overdue</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                            <div>
                                <InputLabel for="service_type" value="Service Type" />
                                <select
                                    id="service_type"
                                    v-model="filters.service_type"
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                    @change="applyFilters"
                                >
                                    <option value="">All Services</option>
                                    <option value="domain">Domain</option>
                                    <option value="hosting">Hosting</option>
                                    <option value="ssl_certificate">SSL Certificate</option>
                                    <option value="eims_fee">EIMS Fees</option>
                                    <option value="manual_invoice">Manual Invoice</option>
                                </select>
                            </div>
                            <div>
                                <InputLabel for="academic_year" value="Academic Year" />
                                <select
                                    id="academic_year"
                                    v-model="filters.academic_year"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    @change="applyFilters"
                                >
                                    <option value="">All Academic Years</option>
                                    <option v-for="year in academicYears" :key="year" :value="year">
                                        {{ year }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <InputLabel for="adjust_with_salary" value="Adjust with Salary" />
                                <select
                                    id="adjust_with_salary"
                                    v-model="filters.adjust_with_salary"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    @change="applyFilters"
                                >
                                    <option value="">All</option>
                                    <option value="1">Yes</option>
                                    <option value="0">No</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bills Table -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-0 sm:p-4">
                        <div class="overflow-x-auto">
                            <table class="responsive-data-table md:table-auto divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Bill Number
                                        </th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Client
                                        </th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Service
                                        </th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Academic Year
                                        </th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Amount
                                        </th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Payment Status
                                        </th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Status
                                        </th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Due Date
                                        </th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <tr v-for="bill in bills.data" :key="bill.id" class="hover:bg-gray-50">
                                        <td data-label="Bill Number" class="px-3 py-4 text-sm font-medium text-gray-900">
                                            {{ bill.bill_number }}
                                            <div v-if="bill.manual_invoice" class="mt-1 text-xs font-normal text-gray-700">
                                                Manual Invoice: {{ bill.manual_invoice }}
                                            </div>
                                            <div class="mt-1 text-xs font-normal text-gray-500">
                                                Created: {{ formatDate(bill.created_at) }}
                                            </div>
                                        </td>
                                        <td data-label="Client" class="px-3 py-4 text-sm text-gray-900">
                                            {{ bill.client.name }}
                                        </td>
                                        <td data-label="Service" class="px-3 py-4 text-sm text-gray-900">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                                :class="getServiceTypeClass(bill.service_type)">
                                                {{ bill.invoice_type_label || formatServiceType(bill.service_type) }}
                                            </span>
                                            <span v-if="bill.is_manual" class="ml-1 inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">
                                                Manual
                                            </span>
                                        </td>
                                        <td data-label="Academic Year" class="px-3 py-4 text-sm text-gray-900">
                                            {{ bill.academic_year || '-' }}
                                            <template v-if="!['eims_fee', 'manual_invoice'].includes(bill.service_type)">
                                                <div class="mt-1 text-xs text-gray-500">
                                                    Start: {{ bill.service_started_date ? formatDate(bill.service_started_date) : '-' }}
                                                </div>
                                                <div class="text-xs text-gray-500">
                                                    Renewal: {{ bill.service_renewal_date ? formatDate(bill.service_renewal_date) : '-' }}
                                                </div>
                                            </template>
                                        </td>
                                        <td data-label="Amount" class="px-3 py-4 text-sm text-gray-900">
                                            {{ formatCurrency(bill.amount) }}
                                            <div v-if="bill.paid_amount > 0" class="text-xs text-gray-500">
                                                Paid: {{ formatCurrency(bill.paid_amount) }}
                                            </div>
                                        </td>
                                        <td data-label="Payment Status" class="px-3 py-4 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                                :class="getPaymentStatusClass(bill.payment_status)">
                                                {{ formatPaymentStatus(bill.payment_status) }}
                                            </span>
                                            <div v-if="bill.adjust_with_salary" class="mt-1 text-xs text-gray-500">
                                                Adjusted with Salary
                                            </div>
                                        </td>
                                        <td data-label="Status" class="px-3 py-4 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                                :class="getStatusClass(bill.status)">
                                                {{ formatStatus(bill.status) }}
                                            </span>
                                        </td>
                                        <td data-label="Due Date" class="px-3 py-4 text-sm text-gray-900">
                                            {{ formatDate(bill.due_date) }}
                                            <div v-if="isOverdue(bill)" class="text-xs text-red-600 font-medium">
                                                Overdue
                                            </div>
                                        </td>
                                        <td data-label="Actions" class="px-3 py-4 text-sm font-medium space-x-2">
                                            <button
                                                @click="() => $inertia.visit(route('bills.show', bill.id))"
                                                class="text-indigo-600 hover:text-indigo-900"
                                            >
                                                View
                                            </button>
                                            <button
                                                v-if="(bill.status === 'draft' || canApprove)"
                                                @click="() => $inertia.visit(route('bills.edit', bill.id))"
                                                class="text-blue-600 hover:text-blue-900"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                v-if="canApprove && bill.status === 'draft'"
                                                @click="approveBill(bill.id)"
                                                class="text-green-600 hover:text-green-900"
                                            >
                                                Approve
                                            </button>
                                            <button
                                                v-if="canApprove"
                                                type="button"
                                                @click="deleteBill(bill)"
                                                class="text-red-600 hover:text-red-900"
                                            >
                                                Delete
                                            </button>
                                        </td>
                                    </tr>
                                    <tr v-if="bills.data.length === 0">
                                        <td colspan="9" class="bills-empty-state px-3 py-4 text-center text-gray-500">
                                            No bills found
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div v-if="bills.links" class="mt-6">
                            <nav class="flex items-center justify-between">
                                <div class="flex justify-between flex-1 sm:hidden">
                                    <a v-if="bills.prev_page_url" :href="bills.prev_page_url"
                                       class="relative inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                                        Previous
                                    </a>
                                    <a v-if="bills.next_page_url" :href="bills.next_page_url"
                                       class="relative ml-3 inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                                        Next
                                    </a>
                                </div>
                                <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                                    <div>
                                        <p class="text-sm text-gray-700">
                                            Showing {{ bills.from }} to {{ bills.to }} of {{ bills.total }} results
                                        </p>
                                    </div>
                                    <div>
                                        <span class="relative z-0 inline-flex shadow-sm rounded-md">
                                            <a v-for="link in bills.links" :key="link.label"
                                               :href="link.url"
                                               v-html="link.label"
                                               :class="[
                                                   'relative inline-flex items-center px-4 py-2 text-sm font-medium border',
                                                   link.active
                                                       ? 'z-10 bg-indigo-50 border-indigo-500 text-indigo-600'
                                                       : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50',
                                                   !link.url ? 'cursor-not-allowed opacity-50' : 'hover:bg-gray-50'
                                               ]"
                                            />
                                        </span>
                                    </div>
                                </div>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import TextInput from '@/Components/TextInput.vue'
import InputLabel from '@/Components/InputLabel.vue'
import { formatCurrency } from '@/utils/currency.js'

const props = defineProps({
    bills: Object,
    filters: Object,
    canApprove: Boolean,
    academicYears: Array,
})

const filters = ref({
    search: props.filters.search || '',
    payment_status: props.filters.payment_status || '',
    status: props.filters.status || '',
    service_type: props.filters.service_type || '',
    academic_year: props.filters.academic_year || '',
    adjust_with_salary: props.filters.adjust_with_salary || '',
})

const applyFilters = () => {
    router.get(route('bills.index'), filters.value, { preserveState: true })
}

const approveBill = (billId) => {
    if (confirm('Are you sure you want to approve this bill?')) {
        router.patch(route('bills.approve', billId), {}, {
            onSuccess: () => {
                // Handled by the backend redirect
            }
        })
    }
}

const deleteBill = (bill) => {
    if (confirm(`Are you sure you want to delete bill ${bill.bill_number}? This action cannot be undone.`)) {
        router.delete(route('bills.destroy', bill.id))
    }
}

const formatServiceType = (type) => {
    const types = {
        domain: 'Domain',
        hosting: 'Hosting',
        ssl_certificate: 'SSL Certificate',
        eims_fee: 'EIMS Fees',
        manual_invoice: 'Manual Invoice'
    }
    return types[type] || type
}

const formatPaymentStatus = (status) => {
    const statuses = {
        unpaid: 'Unpaid',
        partially_paid: 'Partially Paid',
        paid: 'Paid'
    }
    return statuses[status] || status
}

const formatStatus = (status) => {
    const statuses = {
        draft: 'Draft',
        sent: 'Approved',
        overdue: 'Overdue',
        cancelled: 'Cancelled'
    }
    return statuses[status] || status
}

const formatDate = (date) => {
    return new Date(date).toLocaleDateString()
}

const isOverdue = (bill) => {
    const today = new Date()
    const dueDate = new Date(bill.due_date)
    return dueDate < today && bill.payment_status !== 'paid'
}

const getServiceTypeClass = (type) => {
    const classes = {
        domain: 'bg-blue-100 text-blue-800',
        hosting: 'bg-green-100 text-green-800',
        ssl_certificate: 'bg-purple-100 text-purple-800',
        eims_fee: 'bg-indigo-100 text-indigo-800',
        manual_invoice: 'bg-sky-100 text-sky-800'
    }
    return classes[type] || 'bg-gray-100 text-gray-800'
}

const getPaymentStatusClass = (status) => {
    const classes = {
        unpaid: 'bg-red-100 text-red-800',
        partially_paid: 'bg-yellow-100 text-yellow-800',
        paid: 'bg-green-100 text-green-800'
    }
    return classes[status] || 'bg-gray-100 text-gray-800'
}

const getStatusClass = (status) => {
    const classes = {
        draft: 'bg-gray-100 text-gray-800',
        sent: 'bg-blue-100 text-blue-800',
        overdue: 'bg-red-100 text-red-800',
        cancelled: 'bg-red-100 text-red-800'
    }
    return classes[status] || 'bg-gray-100 text-gray-800'
}
</script>

<style scoped>
@media (max-width: 767px) {
    .responsive-data-table td.bills-empty-state {
        padding: 1rem;
        text-align: center;
    }

    .responsive-data-table td.bills-empty-state::before {
        content: none;
    }
}
</style>
