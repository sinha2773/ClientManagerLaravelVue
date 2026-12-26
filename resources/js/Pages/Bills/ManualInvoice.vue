<template>
    <Head :title="title" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ title }}</h2>
                <SecondaryButton @click="goBack">Back</SecondaryButton>
            </div>
        </template>

        <div class="py-12">
            <div class="page-container">
                <div class="bg-white shadow-sm sm:rounded-lg">
                    <form class="space-y-6 p-6" @submit.prevent="submit">
                        <p class="text-sm text-gray-600">
                            For one-off charges such as bulk SMS or ads. These invoices have no service and no renewal period.
                        </p>

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <!-- Client -->
                            <div>
                                <InputLabel for="client_id" value="Client" />
                                <TextInput
                                    v-if="isApproved"
                                    id="client_id"
                                    :model-value="clientName"
                                    type="text"
                                    class="mt-1 block w-full cursor-not-allowed bg-gray-100 text-gray-600"
                                    readonly
                                />
                                <SearchableSelect
                                    v-else
                                    id="client_id"
                                    v-model="form.client_id"
                                    :options="clients"
                                    :search-keys="['short_name']"
                                    hint-key="short_name"
                                    placeholder="Type a client name to search"
                                    required
                                    required-message="Please select a client from the list."
                                />
                                <InputError :message="form.errors.client_id" class="mt-2" />
                            </div>

                            <!-- Invoice Type -->
                            <div>
                                <InputLabel for="invoice_type" value="Invoice Type" />
                                <select
                                    id="invoice_type"
                                    v-model="form.invoice_type"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    required
                                >
                                    <option value="">Select invoice type</option>
                                    <option v-for="type in invoiceTypes" :key="type.value" :value="type.value">
                                        {{ type.label }}
                                    </option>
                                </select>
                                <InputError :message="form.errors.invoice_type" class="mt-2" />
                            </div>

                            <!-- Description -->
                            <div class="md:col-span-2">
                                <InputLabel for="description" value="Description" />
                                <TextInput
                                    id="description"
                                    v-model="form.description"
                                    type="text"
                                    class="mt-1 block w-full"
                                    maxlength="255"
                                    required
                                    placeholder="e.g. 10,000 bulk SMS for admission notice"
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

                            <!-- Due Date -->
                            <div>
                                <InputLabel for="due_date" value="Due Date" />
                                <TextInput
                                    id="due_date"
                                    v-model="form.due_date"
                                    type="date"
                                    class="mt-1 block w-full"
                                    :min="bill ? undefined : today"
                                    required
                                />
                                <InputError :message="form.errors.due_date" class="mt-2" />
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
                                    <option v-for="year in academicYears" :key="year" :value="year">{{ year }}</option>
                                </select>
                                <InputError :message="form.errors.academic_year" class="mt-2" />
                            </div>

                            <!-- Reference -->
                            <div>
                                <InputLabel for="manual_invoice" value="Reference No. (Optional)" />
                                <TextInput
                                    id="manual_invoice"
                                    v-model="form.manual_invoice"
                                    type="text"
                                    class="mt-1 block w-full"
                                    maxlength="255"
                                />
                                <InputError :message="form.errors.manual_invoice" class="mt-2" />
                            </div>

                            <!-- Attachment -->
                            <div class="md:col-span-2">
                                <InputLabel for="manual_attachment" value="Attachment (Optional: PDF, JPG or PNG, max 5 MB)" />
                                <input
                                    id="manual_attachment"
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    class="mt-1 block w-full text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100"
                                    @input="form.manual_attachment = $event.target.files[0] || null"
                                />
                                <p v-if="bill?.manual_attachment_path" class="mt-1 text-xs text-gray-600">
                                    Current file:
                                    <a :href="route('bills.attachment', bill.id)" target="_blank" class="font-medium text-indigo-600 hover:text-indigo-900">{{ bill.manual_attachment_name }}</a>.
                                    Choose a new file only to replace it.
                                </p>
                                <InputError :message="form.errors.manual_attachment" class="mt-2" />
                            </div>

                            <!-- Notes -->
                            <div class="md:col-span-2">
                                <InputLabel for="notes" value="Notes (Optional)" />
                                <TextArea
                                    id="notes"
                                    v-model="form.notes"
                                    class="mt-1 block w-full"
                                    rows="3"
                                    placeholder="Printed on the invoice"
                                />
                                <InputError :message="form.errors.notes" class="mt-2" />
                            </div>

                            <!-- Adjust with Salary -->
                            <div class="md:col-span-2">
                                <label for="adjust_with_salary" class="flex items-center">
                                    <Checkbox id="adjust_with_salary" v-model:checked="form.adjust_with_salary" />
                                    <span class="ms-2 text-sm font-medium text-gray-700">Adjust with Salary?</span>
                                </label>
                                <InputError :message="form.errors.adjust_with_salary" class="mt-2" />
                            </div>
                        </div>

                        <div class="flex items-center justify-end space-x-4">
                            <SecondaryButton type="button" @click="goBack">Cancel</SecondaryButton>
                            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                {{ bill ? 'Update Invoice' : 'Create Invoice' }}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { computed } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'
import SearchableSelect from '@/Components/SearchableSelect.vue'
import Checkbox from '@/Components/Checkbox.vue'
import TextInput from '@/Components/TextInput.vue'
import TextArea from '@/Components/TextArea.vue'
import InputLabel from '@/Components/InputLabel.vue'
import InputError from '@/Components/InputError.vue'
import { toDateInput } from '@/utils/servicePeriod.js'

const props = defineProps({
    // Null when creating.
    bill: { type: Object, default: null },
    clients: Array,
    invoiceTypes: Array,
    academicYears: Array,
    clientId: { type: String, default: null },
    isApproved: Boolean,
})

const today = new Date().toISOString().split('T')[0]
const defaultDueDate = () => {
    const date = new Date()
    date.setDate(date.getDate() + 30)
    return date.toISOString().split('T')[0]
}

const form = useForm({
    service_type: 'manual_invoice',
    client_id: props.bill?.client_id ?? props.clientId ?? '',
    invoice_type: props.bill?.invoice_type ?? '',
    description: props.bill?.description ?? '',
    amount: props.bill?.amount ?? '',
    due_date: props.bill ? toDateInput(props.bill.due_date) : defaultDueDate(),
    academic_year: props.bill?.academic_year ?? String(new Date().getFullYear()),
    manual_invoice: props.bill?.manual_invoice ?? '',
    manual_attachment: null,
    notes: props.bill?.notes ?? '',
    adjust_with_salary: Boolean(props.bill?.adjust_with_salary),
})

const title = computed(() => props.bill ? `Edit Manual Invoice - ${props.bill.bill_number}` : 'Create Manual Invoice')
const clientName = computed(() => props.clients.find((client) => client.id === props.bill?.client_id)?.name ?? '')

const goBack = () => {
    if (props.bill) {
        router.visit(route('bills.show', props.bill.id))
    } else if (props.clientId) {
        router.visit(route('clients.show', props.clientId))
    } else {
        router.visit(route('bills.index'))
    }
}

const submit = () => {
    if (!props.bill) {
        form.post(route('bills.store'))
        return
    }

    // Files only travel as multipart POST, so spoof PATCH.
    form.transform((data) => ({ ...data, _method: 'patch' }))
        .post(route('bills.update', props.bill.id), { forceFormData: true })
}
</script>
