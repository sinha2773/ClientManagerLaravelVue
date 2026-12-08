<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Create New Bill</h2>
                <SecondaryButton @click="() => $inertia.visit(route('bills.index'))">
                    Back to Bills
                </SecondaryButton>
            </div>
        </template>

        <div class="py-12">
            <div class="page-container">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <form @submit.prevent="submit" class="p-6 space-y-6">
                        <!-- Client Type Filter -->
                        <div>
                            <InputLabel for="client_type_filter" value="Filter by Client Type" />
                            <select
                                id="client_type_filter"
                                v-model="clientTypeFilter"
                                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                            >
                                <option value="">All Types</option>
                                <option v-for="type in CLIENT_TYPES" :key="type.value" :value="type.value">
                                    {{ type.label }}
                                </option>
                            </select>
                        </div>

                        <!-- Client Selection -->
                        <div class="relative">
                            <InputLabel for="client_id" value="Client" />
                            <TextInput
                                id="client_id"
                                v-model="clientSearch"
                                type="text"
                                class="mt-1 block w-full"
                                autocomplete="off"
                                placeholder="Search client by name"
                                required
                                @focus="showClientDropdown = true"
                                @blur="hideClientDropdown"
                                @input="handleClientSearch"
                                @keydown.escape="showClientDropdown = false"
                            />
                            <div
                                v-if="showClientDropdown"
                                class="absolute z-20 mt-1 max-h-60 w-full overflow-auto rounded-md border border-gray-200 bg-white py-1 shadow-lg"
                            >
                                <button
                                    v-for="client in filteredClients"
                                    :key="client.id"
                                    type="button"
                                    class="block w-full px-3 py-2 text-left text-sm text-gray-700 hover:bg-indigo-50 focus:bg-indigo-50 focus:outline-none"
                                    @mousedown.prevent="selectClient(client)"
                                >
                                    <span class="font-medium text-gray-900">{{ client.name }}</span>
                                    <span class="text-gray-500"> ({{ client.email }})</span>
                                    <span class="text-gray-400"> - {{ formatClientType(client.client_type) }}</span>
                                </button>
                                <div v-if="filteredClients.length === 0" class="px-3 py-2 text-sm text-gray-500">
                                    No clients found
                                </div>
                            </div>
                            <InputError :message="form.errors.client_id" class="mt-2" />
                        </div>

                        <!-- Service Type -->
                        <div>
                            <InputLabel for="service_type" value="Service Type" />
                            <select
                                id="service_type"
                                v-model="form.service_type"
                                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                required
                                @change="updateServiceOptions"
                            >
                                <option value="">Select service type</option>
                                <option value="domain">Domain</option>
                                <option value="hosting">Hosting Service</option>
                                <option value="ssl_certificate">SSL Certificate</option>
                                <option value="eims_fee">EIMS Fee</option>
                            </select>
                            <InputError :message="form.errors.service_type" class="mt-2" />
                        </div>

                        <!-- Service Selection -->
                        <div v-if="form.service_type && form.service_type !== 'eims_fee' && availableServices.length > 0">
                            <InputLabel for="service_id" value="Service" />
                            <select
                                id="service_id"
                                v-model="form.service_id"
                                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                required
                                @change="updateAmountFromService"
                            >
                                <option value="">Select a service</option>
                                <option v-for="service in availableServices" :key="service.id" :value="service.id">
                                                                            {{ getServiceDisplayName(service) }} - {{ formatCurrency(service.price || 0) }}
                                </option>
                            </select>
                            <InputError :message="form.errors.service_id" class="mt-2" />
                        </div>

                        <div v-else-if="form.service_type && form.service_type !== 'eims_fee' && availableServices.length === 0" 
                             class="p-4 bg-yellow-50 border border-yellow-200 rounded-md">
                            <p class="text-yellow-800">No {{ formatServiceType(form.service_type) }} services found for the selected client.</p>
                        </div>

                        <div
                            v-if="form.service_type && form.service_type !== 'eims_fee'"
                            class="rounded-lg border border-indigo-100 bg-indigo-50/60 p-4"
                        >
                            <h3 class="font-medium text-gray-900">Renewal Period</h3>
                            <p class="mt-1 text-sm text-gray-600">
                                Enter the start date for the first bill. Later bills start at the previous bill’s renewal date. Renewal defaults to one year later.<span v-if="canEditRenewal"> Approvers can change both dates.</span>
                            </p>
                            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <InputLabel for="service_started_date" value="Started Date" />
                                    <TextInput
                                        id="service_started_date"
                                        v-model="form.service_started_date"
                                        type="date"
                                        class="mt-1 block w-full"
                                        :readonly="!canEditStart"
                                        :class="{ 'bg-gray-100': !canEditStart }"
                                        :disabled="!form.service_id"
                                        required
                                    />
                                    <InputError :message="form.errors.service_started_date" class="mt-2" />
                                </div>
                                <div>
                                    <InputLabel for="service_renewal_date" value="Renewal Date" />
                                    <TextInput
                                        id="service_renewal_date"
                                        v-model="form.service_renewal_date"
                                        type="date"
                                        class="mt-1 block w-full"
                                        :class="{ 'cursor-not-allowed bg-gray-100 text-gray-600': !canEditRenewal }"
                                        :disabled="!form.service_id"
                                        :readonly="!canEditRenewal"
                                        required
                                    />
                                    <InputError :message="form.errors.service_renewal_date" class="mt-2" />
                                </div>
                            </div>
                        </div>

                        <!-- Description -->
                        <div>
                            <InputLabel for="description" value="Description" />
                            <TextInput
                                id="description"
                                v-model="form.description"
                                type="text"
                                class="mt-1 block w-full"
                                required
                                placeholder="Brief description of the bill"
                            />
                            <InputError :message="form.errors.description" class="mt-2" />
                        </div>

                        <!-- Amount -->
                        <div>
                            <InputLabel for="amount" value="Amount (Tk)" />
                            <TextInput
                                id="amount"
                                v-model="form.amount"
                                type="number"
                                step="0.01"
                                min="0"
                                class="mt-1 block w-full"
                                required
                            />
                            <InputError :message="form.errors.amount" class="mt-2" />
                        </div>

                        <!-- EIMS Fee Fields -->
                        <div v-if="form.service_type === 'eims_fee'" class="space-y-4 p-4 bg-blue-50 border border-blue-200 rounded-md">
                            <div class="flex items-center justify-between gap-4">
                                <h3 class="font-medium text-blue-900">
                                    EIMS Fee Details
                                    <span v-if="form.is_manual" class="ml-2 inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">Manual</span>
                                </h3>
                                <SecondaryButton v-if="!form.is_manual" type="button" :disabled="!form.client_id || !form.service_id" @click="openStudentSummaryModal">
                                    Fetch Student Summary
                                </SecondaryButton>
                            </div>

                            <label for="is_manual" class="flex items-start gap-2">
                                <Checkbox id="is_manual" v-model:checked="form.is_manual" class="mt-0.5" />
                                <span class="text-sm text-gray-700">
                                    <span class="font-medium text-gray-900">Manual bill</span>
                                    Enter the amount yourself and attach the invoice instead of calculating from students and months.
                                </span>
                            </label>

                            <div v-if="form.is_manual">
                                <InputLabel for="manual_attachment" value="Invoice Attachment (PDF, JPG or PNG, max 5 MB)" />
                                <input
                                    id="manual_attachment"
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    class="mt-1 block w-full text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100"
                                    required
                                    @input="form.manual_attachment = $event.target.files[0] || null"
                                />
                                <InputError :message="form.errors.manual_attachment" class="mt-2" />
                            </div>

                            <div>
                                <InputLabel for="eims_domain_id" value="Domain" />
                                <select
                                    id="eims_domain_id"
                                    v-model="form.service_id"
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                    required
                                    @change="syncMonthlyFeeFromSelection"
                                >
                                    <option value="">Select a domain</option>
                                    <option v-for="domain in clientDomains" :key="domain.id" :value="domain.id">
                                        {{ domain.name }}
                                    </option>
                                </select>
                                <InputError :message="form.errors.service_id" class="mt-2" />
                            </div>
                            
                            <template v-if="!form.is_manual">
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <InputLabel for="eims_monthly" value="Monthly EIMS Fee" />
                                    <TextInput
                                        id="eims_monthly"
                                        v-model="form.eims_monthly"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        class="mt-1 block w-full"
                                        required
                                    />
                                    <InputError :message="form.errors.eims_monthly" class="mt-2" />
                                </div>

                                <div>
                                    <InputLabel for="discount" value="Discount" />
                                    <TextInput
                                        id="discount"
                                        v-model="form.discount"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        class="mt-1 block w-full"
                                    />
                                    <InputError :message="form.errors.discount" class="mt-2" />
                                </div>

                                <div>
                                    <InputLabel value="Calculated Total" />
                                    <div class="mt-1 rounded-md border border-blue-200 bg-white px-3 py-2 text-sm font-semibold text-blue-900">
                                        {{ formatCurrency(calculatedEimsAmount) }}
                                    </div>
                                </div>
                            </div>

                            <div>
                                <InputLabel for="total_students" value="Total Students" />
                                <TextInput
                                    id="total_students"
                                    v-model="form.total_students"
                                    type="number"
                                    min="0"
                                    class="mt-1 block w-full"
                                    required
                                />
                                <InputError :message="form.errors.total_students" class="mt-2" />
                            </div>
                            </template>

                            <div>
                                <InputLabel for="billing_months" :value="form.is_manual ? 'Billing Months (Optional)' : 'Billing Months'" />
                                <select
                                    id="billing_months"
                                    v-model="form.billing_months"
                                    multiple
                                    size="10"
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                    :required="!form.is_manual"
                                >
                                    <option v-for="month in billingMonthOptions" :key="month.value" :value="month.value">
                                        {{ month.label }}
                                    </option>
                                </select>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <span
                                        v-for="month in selectedBillingMonths"
                                        :key="month.value"
                                        class="inline-flex items-center rounded-full bg-indigo-100 px-3 py-1 text-xs font-medium text-indigo-800"
                                    >
                                        {{ month.label }}
                                    </span>
                                </div>
                                <InputError :message="form.errors.billing_months" class="mt-2" />
                            </div>
                        </div>

                        <!-- Academic Year -->
                        <div>
                            <InputLabel for="academic_year" value="Academic Year" />
                            <select
                                id="academic_year"
                                v-model="form.academic_year"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                required
                            >
                                <option value="" disabled>Select academic year</option>
                                <option v-for="year in academicYears" :key="year" :value="year">
                                    {{ year }}
                                </option>
                            </select>
                            <InputError :message="form.errors.academic_year" class="mt-2" />
                        </div>

                        <!-- Due Date -->
                        <div>
                            <InputLabel for="due_date" value="Due Date" />
                            <TextInput
                                id="due_date"
                                v-model="form.due_date"
                                type="date"
                                class="mt-1 block w-full"
                                required
                                :min="today"
                            />
                            <InputError :message="form.errors.due_date" class="mt-2" />
                        </div>

                        <!-- Manual Invoice -->
                        <div>
                            <InputLabel for="manual_invoice" value="Manual Invoice (Optional)" />
                            <TextInput
                                id="manual_invoice"
                                v-model="form.manual_invoice"
                                type="text"
                                class="mt-1 block w-full"
                                maxlength="255"
                            />
                            <InputError :message="form.errors.manual_invoice" class="mt-2" />
                        </div>

                        <!-- Adjust with Salary -->
                        <div>
                            <label for="adjust_with_salary" class="flex items-center">
                                <Checkbox id="adjust_with_salary" v-model:checked="form.adjust_with_salary" />
                                <span class="ms-2 text-sm font-medium text-gray-700">Adjust with Salary?</span>
                            </label>
                            <InputError :message="form.errors.adjust_with_salary" class="mt-2" />
                        </div>

                        <!-- Notes -->
                        <div>
                            <InputLabel for="notes" value="Notes (Optional)" />
                            <TextArea
                                id="notes"
                                v-model="form.notes"
                                class="mt-1 block w-full"
                                rows="3"
                                placeholder="Additional notes about this bill"
                            />
                            <InputError :message="form.errors.notes" class="mt-2" />
                        </div>

                        <!-- Actions -->
                        <div class="flex items-center justify-end space-x-4">
                            <SecondaryButton type="button" @click="() => $inertia.visit(route('bills.index'))">
                                Cancel
                            </SecondaryButton>
                            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                Create Bill
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <Modal :show="showStudentSummaryModal" max-width="md" @close="closeStudentSummaryModal">
            <div class="p-6">
                <h3 class="text-lg font-medium text-gray-900">Fetch Student Summary</h3>
                <div class="mt-4">
                    <InputLabel for="student_summary_year" value="Year" />
                    <TextInput
                        id="student_summary_year"
                        v-model="studentSummaryYear"
                        type="number"
                        min="2000"
                        max="2100"
                        class="mt-1 block w-full"
                    />
                    <p v-if="studentSummaryError" class="mt-2 text-sm text-red-600">{{ studentSummaryError }}</p>
                </div>
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton type="button" @click="closeStudentSummaryModal">Cancel</SecondaryButton>
                    <PrimaryButton type="button" :disabled="fetchingStudentSummary" @click="fetchStudentSummary">
                        {{ fetchingStudentSummary ? 'Fetching...' : 'Fetch' }}
                    </PrimaryButton>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'
import Modal from '@/Components/Modal.vue'
import Checkbox from '@/Components/Checkbox.vue'
import TextInput from '@/Components/TextInput.vue'
import TextArea from '@/Components/TextArea.vue'
import InputLabel from '@/Components/InputLabel.vue'
import InputError from '@/Components/InputError.vue'
import { CLIENT_TYPES, formatClientType } from '@/constants/clientTypes'
import { formatCurrency } from '@/utils/currency.js'
import { addOneYear } from '@/utils/servicePeriod.js'

const props = defineProps({
    billingPeriods: { type: Object, default: () => ({}) },
    clients: Array,
    domains: Array,
    hostingServices: Array,
    sslCertificates: Array,
    academicYears: Array,
    canEditRenewal: Boolean,
    prefill: {
        type: Object,
        default: () => ({ client_id: null, service_type: null, service_id: null }),
    },
})

const form = useForm({
    client_id: '',
    service_type: '',
    service_id: '',
    service_started_date: '',
    service_renewal_date: '',
    description: '',
    academic_year: String(new Date().getFullYear()),
    amount: '',
    due_date: '',
    notes: '',
    manual_invoice: '',
    adjust_with_salary: false,
    is_manual: false,
    manual_attachment: null,
    total_students: '',
    eims_monthly: '',
    discount: '',
    billing_months: [],
    student_summary_year: '',
    student_grand_totals: null,
    student_summary: null,
})

const availableServices = ref([])
const clientTypeFilter = ref('')
const clientSearch = ref('')
const showClientDropdown = ref(false)
const today = new Date().toISOString().split('T')[0]
const showStudentSummaryModal = ref(false)
const studentSummaryYear = ref(String(new Date().getFullYear()))
const studentSummaryError = ref('')
const fetchingStudentSummary = ref(false)

const filteredClients = computed(() => {
    const search = clientSearch.value.trim().toLowerCase()

    return props.clients.filter((client) => {
        const matchesType = !clientTypeFilter.value || client.client_type === clientTypeFilter.value
        const matchesName = !search || client.name.toLowerCase().includes(search)

        return matchesType && matchesName
    })
})
const selectedClient = computed(() => props.clients.find(client => client.id == form.client_id))
const clientDomains = computed(() => props.domains.filter(domain => domain.client_id == form.client_id))
const calculatedEimsAmount = computed(() => {
    const students = Number(form.total_students || 0)
    const monthly = Number(form.eims_monthly || 0)
    const discount = Number(form.discount || 0)
    const months = Array.isArray(form.billing_months) ? form.billing_months.length : 0

    return Math.max((students * monthly * months) - discount, 0)
})
const billingMonthOptions = computed(() => {
    const options = []
    const current = new Date()
    current.setDate(1)

    for (let offset = -18; offset <= 12; offset += 1) {
        const date = new Date(current)
        date.setMonth(current.getMonth() + offset)
        const value = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`
        options.push({
            value,
            label: date.toLocaleString('en-US', { month: 'long', year: 'numeric' }),
        })
    }

    return options
})
const selectedBillingMonths = computed(() => {
    return billingMonthOptions.value.filter(month => form.billing_months.includes(month.value))
})

const filterServices = () => {
    form.service_id = ''
    form.service_type = ''
    updateServiceOptions()
}

const clearClientSelection = () => {
    form.client_id = ''
    filterServices()
}

const formatClientOption = (client) => {
    return client ? `${client.name} (${client.email})` : ''
}

const handleClientSearch = () => {
    showClientDropdown.value = true

    if (selectedClient.value && clientSearch.value !== formatClientOption(selectedClient.value)) {
        clearClientSelection()
    }
}

const selectClient = (client) => {
    form.client_id = String(client.id)
    clientSearch.value = formatClientOption(client)
    showClientDropdown.value = false
    filterServices()
}

const hideClientDropdown = () => {
    setTimeout(() => {
        showClientDropdown.value = false
    }, 150)
}

const updateServiceOptions = () => {
    form.service_id = ''
    form.amount = ''
    form.service_started_date = ''
    form.service_renewal_date = ''
    
    if (!form.client_id || !form.service_type) {
        availableServices.value = []
        return
    }

    switch (form.service_type) {
        case 'domain':
            availableServices.value = props.domains.filter(domain => domain.client_id == form.client_id)
            break
        case 'hosting':
            availableServices.value = props.hostingServices.filter(service => service.client_id == form.client_id)
            break
        case 'ssl_certificate':
            availableServices.value = props.sslCertificates.filter(ssl =>
                ssl.client_id == form.client_id
            )
            break
        case 'eims_fee':
            availableServices.value = []
            syncMonthlyFeeFromSelection()
            break
        default:
            availableServices.value = []
    }
}

const updateAmountFromService = () => {
    if (form.service_id) {
        const selectedService = availableServices.value.find(service => service.id == form.service_id)
        if (selectedService && selectedService.price) {
            form.amount = Number(selectedService.price).toFixed(2)
        }
        if (selectedService) {
            form.description = `Renewal for ${getServiceDisplayName(selectedService)}`
            form.service_started_date = previousRenewal.value || ''
            form.service_renewal_date = addOneYear(form.service_started_date)
        }
    } else {
        form.service_started_date = ''
        form.service_renewal_date = ''
    }
}

const syncMonthlyFeeFromSelection = () => {
    if (form.service_type !== 'eims_fee') {
        return
    }

    form.eims_monthly = selectedClient.value?.eims_monthly
        ? Number(selectedClient.value.eims_monthly).toFixed(2)
        : ''
}

const openStudentSummaryModal = () => {
    studentSummaryError.value = ''
    showStudentSummaryModal.value = true
}

const closeStudentSummaryModal = () => {
    showStudentSummaryModal.value = false
}

const fetchStudentSummary = async () => {
    studentSummaryError.value = ''
    fetchingStudentSummary.value = true

    try {
        const response = await window.axios.post(route('bills.fetch-student-summary'), {
            client_id: form.client_id,
            domain_id: form.service_id,
            year: studentSummaryYear.value,
        })
        const summary = response.data

        form.student_summary_year = String(summary.year || studentSummaryYear.value)
        form.student_grand_totals = summary.grand_totals || {}
        form.student_summary = summary.summary || []
        form.total_students = String(summary.grand_totals?.regular || 0)
        closeStudentSummaryModal()
    } catch (error) {
        studentSummaryError.value = error.response?.data?.message || 'Unable to fetch student summary.'
    } finally {
        fetchingStudentSummary.value = false
    }
}

const getServiceDisplayName = (service) => {
    switch (form.service_type) {
        case 'domain':
            return service.name
        case 'hosting':
            return `${service.package_name} (${service.domain?.name || 'No domain'})`
        case 'ssl_certificate':
            return `${service.type} - ${service.provider} (${service.domain?.name || 'No domain'})`
        default:
            return 'Unknown Service'
    }
}

const formatServiceType = (type) => {
    const types = {
        domain: 'Domain',
        hosting: 'Hosting Service',
        ssl_certificate: 'SSL Certificate',
        eims_fee: 'EIMS Fee'
    }
    return types[type] || type
}

const submit = () => {
    if (!form.client_id) {
        form.setError('client_id', 'Please select a client from the list.')
        return
    }

    form.post(route('bills.store'))
}

const previousRenewal = computed(() => props.billingPeriods[`${form.client_id}:${form.service_type}:${form.service_id}`] || '')
const canEnterStart = computed(() => !previousRenewal.value)
const canEditStart = computed(() => canEnterStart.value || props.canEditRenewal)
watch(() => form.service_started_date, (value) => {
    if (canEnterStart.value) form.service_renewal_date = addOneYear(value)
})

watch(calculatedEimsAmount, (amount) => {
    if (form.service_type === 'eims_fee' && !form.is_manual) {
        form.amount = amount.toFixed(2)
    }
})

watch(() => form.client_id, () => {
    if (form.service_type === 'eims_fee') {
        form.service_id = ''
        syncMonthlyFeeFromSelection()
    }
})

watch(clientTypeFilter, () => {
    const client = selectedClient.value

    if (client && client.client_type !== clientTypeFilter.value && clientTypeFilter.value) {
        clientSearch.value = ''
        clearClientSelection()
    }
})

onMounted(() => {
    const defaultDueDate = new Date()
    defaultDueDate.setDate(defaultDueDate.getDate() + 30)
    form.due_date = defaultDueDate.toISOString().split('T')[0]

    if (props.prefill) {
        if (props.prefill.client_id) {
            form.client_id = String(props.prefill.client_id)
            if (selectedClient.value) {
                clientTypeFilter.value = selectedClient.value.client_type || ''
                clientSearch.value = formatClientOption(selectedClient.value)
            }
        }
        if (props.prefill.service_type) {
            form.service_type = props.prefill.service_type
            if (selectedClient.value) {
                form.description = `${formatServiceType(form.service_type)} for ${selectedClient.value.name}`
            }
        }
        if (props.prefill.client_id && props.prefill.service_type) {
            updateServiceOptions()
            if (props.prefill.service_id) {
                form.service_id = String(props.prefill.service_id)
                updateAmountFromService()
            }
        }
        if (props.prefill.service_type && props.prefill.service_id) {
            const serviceMap = {
                domain: props.domains,
                hosting: props.hostingServices,
                ssl_certificate: props.sslCertificates,
            }
            const services = serviceMap[props.prefill.service_type] || []
            const service = services.find(s => s.id == props.prefill.service_id)
            if (service) {
                const nameMap = {
                    domain: service.name,
                    hosting: `${service.package_name} (${service.domain?.name || 'No domain'})`,
                    ssl_certificate: `${service.type} - ${service.provider} (${service.domain?.name || 'No domain'})`,
                }
                form.description = `Renewal for ${nameMap[props.prefill.service_type]}`
            }
        }
    }
})
</script> 
