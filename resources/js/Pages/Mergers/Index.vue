<script setup>
import { Head, useForm, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import Pagination from '@/Components/Pagination.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import Modal from '@/Components/Modal.vue';

const props = defineProps({
    mergers: Object,
    blocks: Array,
    statuses: Array,
    filters: Object,
});

const FIELDS = [
    { key: 'reg_no', label: 'App No', type: 'text' },
    { key: 'client_name', label: 'Client Name', type: 'text' },
    { key: 'client_cnic', label: 'CNIC', type: 'text' },
    { key: 'tracking_code', label: 'Tracking Code', type: 'text' },
    { key: 'box_no', label: 'Box No', type: 'text' },
    { key: 'society_id', label: 'Block', type: 'block' },
    { key: 'status', label: 'Status', type: 'status' },
];

const OPERATORS = [
    { key: 'contains', label: 'contains' },
    { key: 'equals', label: 'equals' },
    { key: 'starts_with', label: 'starts with' },
    { key: 'ends_with', label: 'ends with' },
];

const filterForm = useForm({
    conditions: (props.filters?.conditions ?? []).map((c) => ({
        field: c.field ?? 'reg_no',
        operator: c.operator ?? 'contains',
        value: c.value ?? '',
    })),
    sort: props.filters?.sort ?? 'id',
    direction: props.filters?.direction ?? 'desc',
});

function applyFilters() {
    router.get(route('mergers.index'), {
        filters: JSON.stringify(filterForm.conditions),
        sort: filterForm.sort,
        direction: filterForm.direction,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function debounce(fn, delay) {
    let timeoutId;
    return (...args) => {
        clearTimeout(timeoutId);
        timeoutId = setTimeout(() => fn(...args), delay);
    };
}

const autoApply = debounce(() => applyFilters(), 800);

watch(
    filterForm.conditions,
    () => autoApply(),
    { deep: true }
);

function addCondition() {
    filterForm.conditions.push({ field: 'reg_no', operator: 'contains', value: '' });
}

function removeCondition(index) {
    filterForm.conditions.splice(index, 1);
    autoApply();
}

function fieldType(field) {
    return FIELDS.find((f) => f.key === field)?.type ?? 'text';
}

function onFieldChange(condition) {
    if (fieldType(condition.field) !== 'text') {
        condition.operator = 'equals';
    }
}

function resetFilters() {
    filterForm.conditions = [];
    filterForm.sort = 'id';
    filterForm.direction = 'desc';
    applyFilters();
}

const sort = (field) => {
    if (filterForm.sort === field && filterForm.direction === 'asc') {
        filterForm.direction = 'desc';
    } else {
        filterForm.sort = field;
        filterForm.direction = 'asc';
    }
    applyFilters();
};

const deleteModal = ref({ show: false, merger: null });
const deleteForm = useForm({});

function confirmDelete(merger) {
    deleteModal.value = { show: true, merger };
}

function destroyMerger() {
    if (!deleteModal.value.merger) return;

    deleteForm.delete(route('mergers.destroy', deleteModal.value.merger.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleteModal.value = { show: false, merger: null };
        },
    });
}
</script>

<template>
    <AuthenticatedLayout>

        <Head title="Mergers" />

        <div class="flex items-center justify-between mb-4">
            <div>
                <h1 class="text-lg font-semibold text-slate-800">Mergers</h1>
            </div>
            <Link :href="route('mergers.create')" class="btn btn-primary">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                New Merger
            </Link>
        </div>

        <div class="card mb-4 overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-2.5">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-[#3b71ca]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h18l-7 8v5.5l-4 2v-7.5L3 5z" />
                        </svg>
                    </div>
                    <h2 class="text-sm font-semibold text-slate-800">Filters</h2>
                    <span v-if="filterForm.conditions.length"
                        class="inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-[#3b71ca]">
                        {{ filterForm.conditions.length }} active
                    </span>
                    <span class="hidden text-xs text-slate-400 lg:inline">Auto-applies as you type</span>
                </div>
                <div class="flex items-center gap-2">
                    <SecondaryButton @click="resetFilters" class="px-3 py-1.5 text-xs">
                        <svg class="mr-1.5 h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.99v4.99" />
                        </svg>
                        Reset
                    </SecondaryButton>
                    <PrimaryButton @click="addCondition" class="px-3 py-1.5 text-xs">
                        <svg class="mr-1.5 h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Add Condition
                    </PrimaryButton>
                </div>
            </div>

            <div class="space-y-2 bg-slate-50/60 px-3 py-2.5">
                <div v-if="filterForm.conditions.length === 0"
                    class="flex items-center gap-2.5 rounded-lg border border-dashed border-slate-300/80 bg-white px-3.5 py-2.5 text-xs text-slate-400">
                    <svg class="h-4 w-4 shrink-0 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h18l-7 8v5.5l-4 2v-7.5L3 5z" />
                    </svg>
                    <span><span class="font-medium text-slate-500">No filters applied</span> — add a condition to filter by App No, CNIC, Tracking Code, Block or Status.</span>
                </div>

                <div v-for="(condition, index) in filterForm.conditions" :key="index"
                    class="flex flex-wrap items-center gap-2 rounded-lg border border-slate-200 bg-white px-2 py-1.5 shadow-sm transition focus-within:border-[#3b71ca]/50 hover:border-slate-300">

                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-slate-100 font-mono text-[10px] font-bold text-slate-500">
                        {{ index + 1 }}
                    </span>

                    <select class="min-w-[140px] flex-1 cursor-pointer rounded-md border border-slate-200 bg-slate-50 px-2.5 py-2 pr-10 text-[13px] font-medium leading-5 text-slate-700 outline-none transition hover:border-slate-300 focus:border-[#3b71ca] focus:bg-white focus:ring-2 focus:ring-blue-500/15 sm:w-[165px] sm:flex-none"
                        v-model="condition.field" @change="onFieldChange(condition)">
                        <option v-for="f in FIELDS" :key="f.key" :value="f.key">{{ f.label }}</option>
                    </select>

                    <select v-if="fieldType(condition.field) === 'text'"
                        class="min-w-[120px] flex-1 cursor-pointer rounded-md border border-slate-200 bg-slate-50 px-2.5 py-2 pr-10 text-[13px] font-medium leading-5 text-slate-700 outline-none transition hover:border-slate-300 focus:border-[#3b71ca] focus:bg-white focus:ring-2 focus:ring-blue-500/15 sm:w-[140px] sm:flex-none"
                        v-model="condition.operator">
                        <option v-for="op in OPERATORS" :key="op.key" :value="op.key">{{ op.label }}</option>
                    </select>

                    <select v-if="fieldType(condition.field) === 'block'"
                        class="min-w-[160px] flex-1 cursor-pointer rounded-md border border-slate-200 bg-slate-50 px-2.5 py-2 pr-10 text-[13px] font-medium leading-5 text-slate-700 outline-none transition hover:border-slate-300 focus:border-[#3b71ca] focus:bg-white focus:ring-2 focus:ring-blue-500/15"
                        v-model="condition.value">
                        <option value="">Select Block</option>
                        <option v-for="block in blocks" :key="block.id" :value="String(block.id)">{{ block.name }}</option>
                    </select>
                    <select v-else-if="fieldType(condition.field) === 'status'"
                        class="min-w-[160px] flex-1 cursor-pointer rounded-md border border-slate-200 bg-slate-50 px-2.5 py-2 pr-10 text-[13px] font-medium leading-5 text-slate-700 outline-none transition hover:border-slate-300 focus:border-[#3b71ca] focus:bg-white focus:ring-2 focus:ring-blue-500/15"
                        v-model="condition.value">
                        <option value="">Select Status</option>
                        <option v-for="status in statuses" :key="status" :value="status">{{ status }}</option>
                    </select>
                    <input v-else
                        class="min-w-[160px] flex-1 rounded-md border border-slate-200 bg-slate-50 px-2.5 py-2 text-[13px] font-medium leading-5 text-slate-700 outline-none transition placeholder:font-normal placeholder:text-slate-400 hover:border-slate-300 focus:border-[#3b71ca] focus:bg-white focus:ring-2 focus:ring-blue-500/15"
                        type="text" v-model="condition.value" placeholder="Enter value..." />

                    <button type="button" @click="removeCondition(index)"
                        class="inline-flex h-[38px] w-[38px] shrink-0 items-center justify-center rounded-md text-slate-300 transition hover:bg-red-50 hover:text-red-500"
                        title="Remove filter">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th @click="sort('id')" class="cursor-pointer hover:bg-slate-50">
                                <div class="flex items-center gap-1">
                                    ID
                                    <span v-if="filterForm.sort === 'id'" class="text-xs">{{ filterForm.direction === 'asc' ?
                                        '↑' : '↓' }}</span>
                                    <span v-else class="text-xs text-slate-300">↕</span>
                                </div>
                            </th>
                            <th @click="sort('society_id')" class="cursor-pointer hover:bg-slate-50">
                                <div class="flex items-center gap-1">Block</div>
                            </th>
                            <th @click="sort('tracking_code')" class="cursor-pointer hover:bg-slate-50">
                                <div class="flex items-center gap-1">Tracking Code</div>
                            </th>
                            <th @click="sort('reg_no')" class="cursor-pointer hover:bg-slate-50">
                                <div class="flex items-center gap-1">App No</div>
                            </th>

                            <th @click="sort('client_name')" class="cursor-pointer hover:bg-slate-50">
                                <div class="flex items-center gap-1">Client Name</div>
                            </th>
                            <th @click="sort('dealer_name')" class="cursor-pointer hover:bg-slate-50">
                                <div class="flex items-center gap-1">Dealer</div>
                            </th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="merger in mergers.data" :key="merger.id">
                            <td>
                                <span class="font-mono text-xs font-semibold">{{ merger.id }}</span>
                            </td>
                            <td>{{ merger.block ? merger.block.name : '-' }}</td>
                            <td>{{ merger.tracking_code }}</td>
                            <td>{{ merger.reg_no }}</td>

                            <td>{{ merger.client_name }}</td>
                            <td>{{ merger?.dealer?.name }}</td>
                            <td>
                                <div class="flex gap-1">
                                    <!-- <Link :href="route('mergers.edit', merger.id)"
                                        class="inline-flex items-center justify-center h-7 w-7 rounded-lg text-slate-400 hover:bg-blue-50 hover:text-blue-600 transition-colors"
                                        title="Edit">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </Link> -->

                                    <Link 
                                        class="inline-flex items-center justify-center h-7 w-7 rounded-lg text-slate-400 hover:bg-blue-50 hover:text-blue-600 transition-colors"
                                        title="Status Update">
                                       <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 12c0 5.591 3.824 10.29 9 11.622C17.176 22.29 21 17.591 21 12c0-1.412-.244-2.77-.69-4.016z" />
                                        </svg>
                                    </Link>

                                    <!-- @click="confirmDelete(merger)" -->
                                    <button
                                        class="inline-flex items-center justify-center h-7 w-7 rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-500 transition-colors"
                                        title="Delete">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Empty State -->
            <div v-if="!mergers.data || mergers.data.length === 0" class="text-center py-16">
                <div class="h-14 w-14 rounded-2xl bg-slate-100 flex items-center justify-center mx-auto mb-3">
                    <svg class="h-7 w-7 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>
                <p class="text-sm font-medium text-slate-500">No mergers found</p>
                <p class="text-xs text-slate-400 mt-1">Add a new merger to get started</p>
            </div>

            <!-- Pagination -->
            <div class="flex items-center justify-between px-5 py-3 border-t border-slate-100">
                <p class="text-xs text-slate-400">
                    Showing {{ mergers.from ?? 0 }} to {{ mergers.to ?? 0 }} of {{ mergers.total ?? 0 }} mergers
                </p>
                <Pagination v-if="mergers && mergers.links" :links="mergers.links" />
            </div>
        </div>
    </AuthenticatedLayout>

    <Modal :show="deleteModal.show" @close="deleteModal = { show: false, merger: null }">
        <div class="p-6">
            <div class="flex items-center gap-3 mb-4">
                <div class="h-10 w-10 rounded-xl flex items-center justify-center flex-shrink-0"
                    style="background: #fee2e2;">
                    <svg class="h-5 w-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-800">Delete Merger</h2>
                    <p class="text-xs text-slate-400">This action cannot be undone</p>
                </div>
            </div>
            <p class="text-sm text-slate-600 mb-6 p-3 rounded-xl bg-red-50 border border-red-100">
                Are you sure you want to delete merger
                <span class="font-semibold text-red-600">#{{ deleteModal.merger?.id }}</span>?
            </p>
            <div class="flex justify-end gap-3">
                <SecondaryButton @click="deleteModal = { show: false, merger: null }">
                    Cancel
                </SecondaryButton>
                <DangerButton :disabled="deleteForm.processing" @click="destroyMerger">
                    <span v-if="deleteForm.processing">Deleting...</span>
                    <span v-else>Delete</span>
                </DangerButton>
            </div>
        </div>
    </Modal>
</template>
