<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';

const props = defineProps({
    rules: Object,
    blocks: Array,
    filters: Object,
});

const selectedBlockId = ref(props.filters?.block_id || '');
const deleteModal = ref({ show: false, rule: null });
const deleteForm = useForm({});

function filterByBlock() {
    router.get(route('apr-rules.index'), {
        block_id: selectedBlockId.value || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
}

function confirmDelete(rule) {
    deleteModal.value = { show: true, rule };
}

function destroyRule() {
    if (!deleteModal.value.rule) return;
    deleteForm.delete(route('apr-rules.destroy', deleteModal.value.rule.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleteModal.value = { show: false, rule: null };
        },
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Apr Rules" />

        <div class="flex items-center justify-between mb-4">
            <div>
                <h1 class="text-lg font-semibold text-slate-800">Apr Rules</h1>
            </div>
            <Link :href="route('apr-rules.create')" class="btn btn-primary">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                New Apr Rule
            </Link>
        </div>

        <div class="card p-4 mb-4">
            <div class="w-full sm:w-72">
                <label for="block_filter" class="label">Filter by Block</label>
                <div class="relative mt-1">
                    <select
                        id="block_filter"
                        v-model="selectedBlockId"
                        @change="filterByBlock"
                        class="input appearance-none pr-8 cursor-pointer w-full"
                    >
                        <option value="">All Blocks</option>
                        <option v-for="block in blocks" :key="block.id" :value="block.id">
                            {{ block.name }}
                        </option>
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Block</th>
                            <th>Percentage</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!rules.data || rules.data.length === 0">
                            <td colspan="4" class="text-center text-slate-500 py-8">
                                No APR rules found.
                            </td>
                        </tr>
                        <tr v-for="rule in rules.data" :key="rule.id">
                            <td>
                                <span class="font-mono text-xs font-semibold">{{ rule.id }}</span>
                            </td>
                            <td class="text-slate-700 font-medium">
                                {{ rule.block?.name || 'N/A' }}
                            </td>
                            <td class="text-slate-600 text-sm font-medium">
                                {{ rule.percentage }}%
                            </td>
                            <td>
                                <div class="flex gap-1">
                                    <Link
                                        :href="route('apr-rules.edit', rule.id)"
                                        class="btn-icon text-slate-500 hover:text-indigo-600"
                                        title="Edit"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </Link>
                                    <button
                                        type="button"
                                        @click="confirmDelete(rule)"
                                        class="btn-icon text-slate-500 hover:text-red-600"
                                        title="Delete"
                                    >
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

            <div v-if="rules.links && rules.links.length > 3" class="p-4 border-t border-slate-100">
                <Pagination :links="rules.links" />
            </div>
        </div>

        <Modal :show="deleteModal.show" @close="deleteModal = { show: false, rule: null }">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-slate-900">Delete APR Rule</h3>
                <p class="mt-2 text-sm text-slate-600">
                    Are you sure you want to delete the APR rule for
                    <span class="font-semibold">{{ deleteModal.rule?.block?.name }}</span>?
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton @click="deleteModal = { show: false, rule: null }">Cancel</SecondaryButton>
                    <DangerButton :disabled="deleteForm.processing" @click="destroyRule">Delete</DangerButton>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
