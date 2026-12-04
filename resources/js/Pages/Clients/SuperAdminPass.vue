<template>
    <Head title="Super Admin Pass" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Super Admin Pass
            </h2>
        </template>

        <div class="py-12">
            <div class="page-container">
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <div class="mb-4 max-w-md">
                            <InputLabel for="search" value="Search" />
                            <TextInput
                                id="search"
                                v-model="search"
                                type="text"
                                class="mt-1 block w-full"
                                placeholder="Client, short name, email, contact or username"
                            />
                        </div>

                        <div class="overflow-x-auto">
                            <table class="responsive-data-table md:table-auto divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                            Client
                                        </th>
                                        <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                            Username
                                        </th>
                                        <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                            Password
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    <tr v-for="client in filteredClients" :key="client.id" class="hover:bg-gray-50">
                                        <td data-label="Client" class="px-3 py-4 text-sm text-gray-900">
                                            <Link :href="route('clients.show', client.id)" class="font-medium text-indigo-600 hover:text-indigo-900">
                                                {{ client.name }}
                                            </Link>
                                            <span v-if="client.short_name" class="text-gray-500"> ({{ client.short_name }})</span>
                                            <div v-if="client.email" class="mt-1 text-xs text-gray-500">{{ client.email }}</div>
                                            <div v-if="client.phone" class="text-xs text-gray-500">{{ client.phone }}</div>
                                        </td>
                                        <td data-label="Username" class="px-3 py-4 text-sm text-gray-900">
                                            <div v-if="client.username" class="flex items-center gap-2">
                                                <span class="font-mono">{{ client.username }}</span>
                                                <button
                                                    type="button"
                                                    class="text-xs font-medium text-indigo-600 hover:text-indigo-900"
                                                    @click="copy(client.username, `username-${client.id}`)"
                                                >
                                                    {{ copiedKey === `username-${client.id}` ? 'Copied' : 'Copy' }}
                                                </button>
                                            </div>
                                            <span v-else class="text-gray-400">-</span>
                                        </td>
                                        <td data-label="Password" class="px-3 py-4 text-sm text-gray-900">
                                            <div v-if="client.has_password" class="flex items-center gap-2">
                                                <span class="font-mono">{{ revealed[client.id] ?? '********' }}</span>
                                                <button
                                                    type="button"
                                                    class="text-xs font-medium text-indigo-600 hover:text-indigo-900 disabled:opacity-50"
                                                    :disabled="loadingId === client.id"
                                                    @click="toggle(client)"
                                                >
                                                    {{ revealed[client.id] !== undefined ? 'Hide' : 'Show' }}
                                                </button>
                                                <button
                                                    type="button"
                                                    class="text-xs font-medium text-indigo-600 hover:text-indigo-900 disabled:opacity-50"
                                                    :disabled="loadingId === client.id"
                                                    @click="copyPassword(client)"
                                                >
                                                    {{ copiedKey === `password-${client.id}` ? 'Copied' : 'Copy' }}
                                                </button>
                                            </div>
                                            <span v-else class="text-gray-400">-</span>
                                            <p v-if="errors[client.id]" class="mt-1 text-xs text-red-600">{{ errors[client.id] }}</p>
                                        </td>
                                    </tr>
                                    <tr v-if="filteredClients.length === 0">
                                        <td colspan="3" class="credentials-empty-state px-3 py-4 text-center text-sm text-gray-500">
                                            {{ clients.length === 0 ? 'No client credentials saved yet. Add them on the client edit form.' : 'No clients match your search.' }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    clients: Array,
});

const search = ref('');
// Passwords already fetched this visit, keyed by client id. Only shown ones are kept.
const revealed = reactive({});
const errors = reactive({});
const loadingId = ref(null);
const copiedKey = ref(null);

const filteredClients = computed(() => {
    const term = search.value.trim().toLowerCase();

    if (!term) {
        return props.clients;
    }

    return props.clients.filter((client) =>
        [client.name, client.short_name, client.email, client.phone, client.username]
            .some((value) => value && String(value).toLowerCase().includes(term)),
    );
});

const fetchPassword = async (client) => {
    errors[client.id] = '';
    loadingId.value = client.id;

    try {
        const response = await window.axios.post(route('client-credentials.reveal', client.id));
        return response.data.password ?? '';
    } catch (error) {
        errors[client.id] = error.response?.data?.message || 'Unable to load the password.';
        return null;
    } finally {
        loadingId.value = null;
    }
};

const toggle = async (client) => {
    if (revealed[client.id] !== undefined) {
        delete revealed[client.id];
        return;
    }

    const password = await fetchPassword(client);
    if (password !== null) {
        revealed[client.id] = password;
    }
};

const copyPassword = async (client) => {
    const password = revealed[client.id] ?? await fetchPassword(client);
    if (password !== null) {
        await copy(password, `password-${client.id}`);
    }
};

const copy = async (text, key) => {
    try {
        await navigator.clipboard.writeText(text);
    } catch {
        // Clipboard API needs HTTPS or localhost; fall back for plain HTTP.
        const field = document.createElement('textarea');
        field.value = text;
        field.setAttribute('readonly', '');
        field.style.position = 'fixed';
        field.style.opacity = '0';
        document.body.appendChild(field);
        field.select();
        document.execCommand('copy');
        field.remove();
    }

    copiedKey.value = key;
    setTimeout(() => {
        if (copiedKey.value === key) {
            copiedKey.value = null;
        }
    }, 2000);
};
</script>

<style scoped>
@media (max-width: 767px) {
    .responsive-data-table td.credentials-empty-state {
        padding: 1rem;
        text-align: center;
    }

    .responsive-data-table td.credentials-empty-state::before {
        content: none;
    }
}
</style>
