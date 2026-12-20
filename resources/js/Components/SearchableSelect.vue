<script setup>
import { computed, ref, watch } from 'vue';

const model = defineModel({ type: [String, Number, null], default: '' });

const props = defineProps({
    id: { type: String, required: true },
    options: { type: Array, default: () => [] },
    labelKey: { type: String, default: 'name' },
    // Extra option fields matched by the search text, besides the label.
    searchKeys: { type: Array, default: () => [] },
    // Optional option field shown in grey after the label.
    hintKey: { type: String, default: '' },
    placeholder: { type: String, default: 'Type to search' },
    required: { type: Boolean, default: false },
    requiredMessage: { type: String, default: 'Please select an option from the list.' },
});

const input = ref(null);
const search = ref('');
const open = ref(false);
const highlighted = ref(0);

const selected = computed(() => props.options.find((option) => String(option.id) === String(model.value)));

const filtered = computed(() => {
    const term = search.value.trim().toLowerCase();
    if (!term || (selected.value && search.value === selected.value[props.labelKey])) {
        return props.options;
    }

    return props.options.filter((option) =>
        [props.labelKey, ...props.searchKeys]
            .some((key) => option[key] && String(option[key]).toLowerCase().includes(term)),
    );
});

// Show the selected label, including when the value is set from outside. Clearing the
// value while typing must not wipe what the user typed, so only fill in, never empty.
watch(selected, (option) => {
    if (option) {
        search.value = option[props.labelKey];
    }
}, { immediate: true });

watch([model, () => props.required], () => {
    input.value?.setCustomValidity(props.required && !selected.value ? props.requiredMessage : '');
}, { flush: 'post', immediate: true });

const onInput = () => {
    open.value = true;
    highlighted.value = 0;

    if (selected.value && search.value !== selected.value[props.labelKey]) {
        model.value = '';
    }
};

const choose = (option) => {
    model.value = option.id;
    search.value = option[props.labelKey];
    open.value = false;
};

const clear = () => {
    model.value = '';
    search.value = '';
    highlighted.value = 0;
    open.value = true;
    input.value?.focus();
};

// The arrow opens the full list, like a normal select, and closes it again.
const toggle = () => {
    if (open.value) {
        open.value = false;
        return;
    }

    highlighted.value = 0;
    open.value = true;
    input.value?.focus();
};

const move = (step) => {
    if (!open.value) {
        open.value = true;
        return;
    }

    const count = filtered.value.length;
    if (count) {
        highlighted.value = (highlighted.value + step + count) % count;
    }
};

// Enter picks the highlighted option instead of submitting the form while the list is open.
const onEnter = (event) => {
    const option = filtered.value[highlighted.value];
    if (open.value && option) {
        event.preventDefault();
        choose(option);
    }
};

const close = () => {
    // Let a click on an option land before the list disappears.
    setTimeout(() => {
        open.value = false;
        if (!selected.value) {
            search.value = '';
        }
    }, 150);
};
</script>

<template>
    <div class="relative">
        <input
            :id="id"
            ref="input"
            v-model="search"
            type="text"
            role="combobox"
            autocomplete="off"
            :aria-expanded="open"
            :aria-controls="`${id}-options`"
            :placeholder="placeholder"
            class="mt-1 block w-full rounded-md border-gray-300 pr-14 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            @focus="open = true"
            @blur="close"
            @input="onInput"
            @keydown.down.prevent="move(1)"
            @keydown.up.prevent="move(-1)"
            @keydown.enter="onEnter"
            @keydown.esc="open = false"
        />
        <div class="absolute inset-y-0 right-0 mt-1 flex items-center gap-1 pr-2">
            <button
                v-if="selected"
                type="button"
                class="rounded p-1 text-gray-400 hover:text-gray-600"
                aria-label="Clear selection"
                @mousedown.prevent="clear"
            >
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                </svg>
            </button>
            <button
                type="button"
                tabindex="-1"
                class="rounded p-1 text-gray-400 hover:text-gray-600"
                aria-label="Show options"
                @mousedown.prevent="toggle"
            >
                <svg class="h-4 w-4 transition-transform" :class="{ 'rotate-180': open }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                </svg>
            </button>
        </div>
        <ul
            v-if="open"
            :id="`${id}-options`"
            role="listbox"
            class="absolute z-20 mt-1 max-h-60 w-full overflow-auto rounded-md border border-gray-200 bg-white py-1 shadow-lg"
        >
            <li
                v-for="(option, index) in filtered"
                :key="option.id"
                role="option"
                :aria-selected="String(option.id) === String(model)"
                class="cursor-pointer px-3 py-2 text-sm text-gray-700"
                :class="{ 'bg-indigo-50': index === highlighted }"
                @mousedown.prevent="choose(option)"
                @mouseenter="highlighted = index"
            >
                <span class="font-medium text-gray-900">{{ option[labelKey] }}</span>
                <span v-if="hintKey && option[hintKey]" class="text-gray-500"> ({{ option[hintKey] }})</span>
            </li>
            <li v-if="filtered.length === 0" class="px-3 py-2 text-sm text-gray-500">
                No matches found
            </li>
        </ul>
    </div>
</template>
