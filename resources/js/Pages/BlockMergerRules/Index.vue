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
    router.get(route('block-merger-rules.index'), {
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
    deleteForm.delete(route('block-merger-rules.destroy', deleteModal.value.rule.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleteModal.value = { show: false, rule: null };
        },
    });
}

function formatMaxFiles(cfg) {
    if (!cfg || !cfg.type) return 'Default (5->2, 10->4, 20->6)';
    if (cfg.type === 'unlimited') return 'Unlimited (Balance > 0)';
    if (cfg.type === 'fixed') return `Fixed: ${cfg.max}`;
    if (cfg.type === 'by_from_marla') {
        const pairs = Object.entries(cfg.map || {}).map(([k, v]) => `${k}M->${v}`);
        return pairs.length ? pairs.join(', ') : 'By Marla';
    }
    return cfg.type;
}

function formatFee(cfg) {
    if (!cfg || !cfg.type) return 'None';
    if (cfg.type === 'per_marla') return `Per Marla (${cfg.rate})`;
    if (cfg.type === 'dp_size_overrides') {
        const count = (cfg.overrides || []).length;
        return `Overrides (${count})${cfg.strict ? ' [Strict]' : ''}`;
    }
    return cfg.type;
}

function formatBalance(cfg) {
    if (!cfg || !cfg.type) return 'None';
    if (cfg.type === 'by_downpayment') return 'By Downpayment';
    if (cfg.type === 'by_marla') return 'By Marla';
    if (cfg.type === 'by_builder_type') return 'By Builder Type';
    return cfg.type;
}
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Block Merger Rules" />

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-4">
            <div>
                <h1 class="text-lg font-semibold text-slate-800">Block Merger Rules</h1>
                <!-- <p class="text-xs text-slate-500">Manage dynamic file limits, merging fees, balance calculations, and size rules per block.</p> -->
            </div>
            <div class="flex items-center gap-3">
                <select v-model="selectedBlockId" @change="filterByBlock" class="input text-sm py-1.5">
                    <option value="">All Blocks</option>
                    <option v-for="b in blocks" :key="b.id" :value="b.id">{{ b.name }}</option>
                </select>
                <Link :href="route('block-merger-rules.create')" class="btn btn-primary whitespace-nowrap">
                    + New Rule
                </Link>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Block</th>
                            <th>File Type</th>
                            <th>Merging Type</th>
                            <th>Balance Rule</th>
                            <th>Max Files</th>
                            <th>Fee Rule</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="rule in rules.data" :key="rule.id">
                            <td class="font-medium text-slate-800">{{ rule.block?.name || '-' }}</td>
                            <td>
                                <span v-if="rule.file_type">{{ rule.file_type_label || rule.file_type }} ({{ rule.file_type }})</span>
                                <span v-else class="text-slate-400">Any</span>
                            </td>
                            <td>
                                <span v-if="rule.merging_type">{{ rule.merging_type_label || rule.merging_type }} ({{ rule.merging_type }})</span>
                                <span v-else class="text-slate-400">Any</span>
                            </td>
                            <td>
                                <span class="text-xs">{{ formatBalance(rule.balance_config) }}</span>
                                <span v-if="rule.uses_balance_mode" class="ml-1 px-1.5 py-0.5 text-[10px] rounded bg-emerald-100 text-emerald-700">Balance Mode</span>
                            </td>
                            <td class="text-xs">{{ formatMaxFiles(rule.max_files_config) }}</td>
                            <td class="text-xs">{{ formatFee(rule.fee_config) }}</td>
                            <td>
                                <span :class="rule.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500'"
                                    class="px-2 py-0.5 rounded-full text-xs font-medium">
                                    {{ rule.is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-right space-x-2 whitespace-nowrap">
                                <Link :href="route('block-merger-rules.edit', rule.id)" class="text-indigo-600 hover:text-indigo-800 text-xs font-medium">
                                    Edit
                                </Link>
                                <button type="button" @click="confirmDelete(rule)" class="text-red-600 hover:text-red-800 text-xs font-medium">
                                    Delete
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!rules.data.length">
                            <td colspan="8" class="text-center py-8 text-slate-400">No merger rules found.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="rules.links?.length > 3" class="px-6 py-4 border-t border-slate-100">
                <Pagination :links="rules.links" />
            </div>
        </div>

        <Modal :show="deleteModal.show" @close="deleteModal.show = false">
            <div class="p-6">
                <h2 class="text-lg font-medium text-slate-900">Delete Merger Rule?</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Are you sure you want to delete this rule for <strong>{{ deleteModal.rule?.block?.name }}</strong>?
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton @click="deleteModal.show = false">Cancel</SecondaryButton>
                    <DangerButton @click="destroyRule" :disabled="deleteForm.processing">Delete</DangerButton>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
