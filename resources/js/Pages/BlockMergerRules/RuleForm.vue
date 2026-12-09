<script setup>
import { ref } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    blocks: Array,
    rule: { type: Object, default: null },
    submitRoute: String,
    method: { type: String, default: 'post' },
});

const r = props.rule || {};

function mapToRows(obj) {
    if (!obj || typeof obj !== 'object') return [];
    return Object.entries(obj).map(([key, value]) => ({ key: String(key), value: String(value) }));
}

function rowsToMap(rows, numericValues = true) {
    const map = {};
    for (const row of rows) {
        const k = String(row.key || '').trim();
        if (!k) continue;
        map[k] = numericValues ? Number(row.value || 0) : row.value;
    }
    return map;
}

// Balance config state
const balanceType = ref(r.balance_config?.type || 'none');
const balanceRows = ref(
    balanceType.value === 'by_builder_type'
        ? mapToRows(r.balance_config?.rates)
        : mapToRows(r.balance_config?.map)
);

// Max files config state
const maxFilesType = ref(r.max_files_config?.type || 'by_from_marla');
const maxFilesFixed = ref(r.max_files_config?.max ?? 1);
const maxFilesMessage = ref(r.max_files_config?.message || '');
const maxFilesRows = ref(
    r.max_files_config?.type === 'by_from_marla'
        ? mapToRows(r.max_files_config?.map)
        : [{ key: '5', value: '2' }, { key: '10', value: '4' }, { key: '20', value: '6' }]
);

// Fee config state
const feeType = ref(r.fee_config?.type || 'none');
const feePerMarlaRate = ref(r.fee_config?.rate ?? 1000);
const feeStrict = ref(Boolean(r.fee_config?.strict));
const feeStrictMessage = ref(r.fee_config?.strict_message || 'Not Allowed!');
const feeOverrides = ref(
    Array.isArray(r.fee_config?.overrides)
        ? r.fee_config.overrides.map(o => ({ ...o }))
        : []
);

// Size validation state
const checkToLteFrom = ref(r.size_validation_config?.check_to_lte_from ?? true);
const allowedToSizesText = ref(
    Array.isArray(r.size_validation_config?.allowed_to_sizes)
        ? r.size_validation_config.allowed_to_sizes.join(', ')
        : ''
);

const form = useForm({
    block_id: r.block_id || '',
    file_type: r.file_type || '',
    file_type_label: r.file_type_label || '',
    merging_type: r.merging_type || '',
    merging_type_label: r.merging_type_label || '',
    uses_balance_mode: Boolean(r.uses_balance_mode),
    show_builder_fields: Boolean(r.show_builder_fields),
    use_plot_title_fields: Boolean(r.use_plot_title_fields),
    is_active: r.is_active ?? true,
    balance_config: null,
    max_files_config: null,
    fee_config: null,
    size_validation_config: null,
});

function submitForm() {
    // Build balance_config
    if (balanceType.value === 'none') {
        form.balance_config = null;
    } else if (balanceType.value === 'by_builder_type') {
        form.balance_config = { type: 'by_builder_type', rates: rowsToMap(balanceRows.value) };
    } else {
        form.balance_config = { type: balanceType.value, map: rowsToMap(balanceRows.value) };
    }

    // Build max_files_config
    if (maxFilesType.value === 'unlimited') {
        form.max_files_config = { type: 'unlimited' };
    } else if (maxFilesType.value === 'fixed') {
        form.max_files_config = {
            type: 'fixed',
            max: Number(maxFilesFixed.value || 1),
            ...(maxFilesMessage.value ? { message: maxFilesMessage.value } : {}),
        };
    } else {
        form.max_files_config = {
            type: 'by_from_marla',
            map: rowsToMap(maxFilesRows.value),
        };
    }

    // Build fee_config
    if (feeType.value === 'none') {
        form.fee_config = null;
    } else if (feeType.value === 'per_marla') {
        form.fee_config = { type: 'per_marla', rate: Number(feePerMarlaRate.value || 0) };
    } else if (feeType.value === 'dp_size_overrides') {
        form.fee_config = {
            type: 'dp_size_overrides',
            strict: feeStrict.value,
            ...(feeStrict.value && feeStrictMessage.value ? { strict_message: feeStrictMessage.value } : {}),
            overrides: feeOverrides.value
                .filter(o => o.dp || o.size)
                .map(o => ({
                    dp: String(o.dp || '').trim(),
                    size: String(o.size || '').trim(),
                    ledger_amount: Number(o.ledger_amount || 0),
                    merging_fee: Number(o.merging_fee || 0),
                })),
        };
    }

    // Build size_validation_config
    const parsedAllowedSizes = allowedToSizesText.value
        .split(',')
        .map(s => s.trim())
        .filter(Boolean)
        .map(Number)
        .filter(n => !isNaN(n) && n > 0);

    form.size_validation_config = {
        check_to_lte_from: checkToLteFrom.value,
        ...(parsedAllowedSizes.length ? { allowed_to_sizes: parsedAllowedSizes } : {}),
    };

    if (props.method === 'put') {
        form.put(props.submitRoute);
    } else {
        form.post(props.submitRoute);
    }
}
</script>

<template>
    <form @submit.prevent="submitForm" class="rule-form w-full space-y-4">
        <!-- Basic Identification -->
        <div class="bg-white border border-slate-200/90 rounded-xl shadow-sm overflow-visible">
            <div class="px-5 py-3 border-b border-slate-100 bg-slate-50/60 flex items-center justify-between rounded-t-xl">
                <div class="flex items-center gap-2">
                    <span class="h-5 w-1 rounded-full" style="background: var(--color-primary);"></span>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">Block &amp; Type Matching</h2>
                    <div class="relative group flex items-center">
                        <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-80 p-3 rounded-lg bg-slate-800 text-white text-xs leading-relaxed shadow-lg z-50 space-y-1">
                            <div><strong>Block:</strong> Which block this rule applies to.</div>
                            <div><strong>File Type (sub_option_1):</strong> Value &amp; label for the first dropdown (leave empty if the block has no File Type dropdown).</div>
                            <div><strong>Merging Type (sub_option_2):</strong> Value &amp; label for the second dropdown (leave empty if the block has no Merging Type dropdown).</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-4 sm:p-5 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
                    <div>
                        <InputLabel for="block_id" value="Block *" />
                        <select id="block_id" v-model="form.block_id" class="input" required>
                            <option value="" disabled>Select block...</option>
                            <option v-for="b in blocks" :key="b.id" :value="b.id">{{ b.name }}</option>
                        </select>
                        <InputError :message="form.errors.block_id" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel for="file_type" value="File Type Value (sub_option_1)" />
                        <TextInput id="file_type" v-model="form.file_type" placeholder="e.g. 1, 4, 5, 6 (optional)" />
                    </div>
                    <div>
                        <InputLabel for="file_type_label" value="File Type Label" />
                        <TextInput id="file_type_label" v-model="form.file_type_label" placeholder="e.g. Open, By-name, Form" />
                    </div>

                    <div>
                        <InputLabel for="merging_type" value="Merging Type Value (sub_option_2)" />
                        <TextInput id="merging_type" v-model="form.merging_type" placeholder="e.g. 1, 2, 3, 4 (optional)" />
                    </div>
                    <div>
                        <InputLabel for="merging_type_label" value="Merging Type Label" />
                        <TextInput id="merging_type_label" v-model="form.merging_type_label" placeholder="e.g. Commercial, Sector A" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-1">
                    <div class="flex items-center justify-between gap-2 rounded-lg bg-slate-50/80 border border-slate-200/80 px-3 py-2 text-xs font-medium text-slate-700 hover:border-indigo-200 transition">
                        <label class="flex items-center gap-2 cursor-pointer flex-1">
                            <input type="checkbox" v-model="form.uses_balance_mode" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                            Uses Balance Mode
                        </label>
                        <div class="relative group flex items-center">
                            <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-64 p-2.5 rounded-lg bg-slate-800 text-white text-xs font-normal leading-relaxed shadow-lg z-50">
                                Check this when the block tracks a Balance badge and blocks merging once balance reaches 0 (e.g. NAC-06, Down Town, Convenience Mall). Leave unchecked for blocks without balance limits (e.g. Awami Greens).
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 rounded-lg bg-slate-50/80 border border-slate-200/80 px-3 py-2 text-xs font-medium text-slate-700 hover:border-indigo-200 transition">
                        <label class="flex items-center gap-2 cursor-pointer flex-1">
                            <input type="checkbox" v-model="form.show_builder_fields" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                            Show Builder Fields
                        </label>
                        <div class="relative group flex items-center">
                            <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-64 p-2.5 rounded-lg bg-slate-800 text-white text-xs font-normal leading-relaxed shadow-lg z-50">
                                Check this for builder/mall blocks that have Shop or Apartment units (e.g. Convenience Mall). It displays the Sub Category and Builder Type fields on the Create Merger form.
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 rounded-lg bg-slate-50/80 border border-slate-200/80 px-3 py-2 text-xs font-medium text-slate-700 hover:border-indigo-200 transition">
                        <label class="flex items-center gap-2 cursor-pointer flex-1">
                            <input type="checkbox" v-model="form.use_plot_title_fields" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                            Use Plot Title Fields
                        </label>
                        <div class="relative group flex items-center">
                            <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-64 p-2.5 rounded-lg bg-slate-800 text-white text-xs font-normal leading-relaxed shadow-lg z-50">
                                Check this if the API returns plot_size_title, plot_price, and down_payment (e.g. NAC-06, Down Town). Leave unchecked if it returns size, payment_plan_plot_price, and legder_* fields (e.g. Awami Greens, Convenience Mall).
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 rounded-lg bg-slate-50/80 border border-slate-200/80 px-3 py-2 text-xs font-medium text-slate-700 hover:border-indigo-200 transition">
                        <label class="flex items-center gap-2 cursor-pointer flex-1">
                            <input type="checkbox" v-model="form.is_active" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                            Active
                        </label>
                        <div class="relative group flex items-center">
                            <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-60 p-2.5 rounded-lg bg-slate-800 text-white text-xs font-normal leading-relaxed shadow-lg z-50">
                                Uncheck to temporarily disable this rule without deleting it. Inactive rules will not appear in Create Merger.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2-Column Rule Configuration Grid -->
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4 items-start">
            <!-- Max Files Config -->
            <div class="bg-white border border-slate-200/90 rounded-xl shadow-sm overflow-visible">
                <div class="px-5 py-3 border-b border-slate-100 bg-slate-50/60 flex items-center gap-2 rounded-t-xl">
                    <span class="h-5 w-1 rounded-full" style="background: var(--color-primary);"></span>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">Total Files Limit (Max Merge Files)</h2>
                    <div class="relative group flex items-center">
                        <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-80 p-3 rounded-lg bg-slate-800 text-white text-xs leading-relaxed shadow-lg z-50 space-y-1">
                            <div><strong>By From Plot Marla:</strong> Sets max Merge-To rows based on From plot size (e.g. 5M → 2, 10M → 4, 20M → 6).</div>
                            <div><strong>Fixed Max Files:</strong> Always allows a fixed number of Merge-To files (e.g. 1 for DT Open Form Merging).</div>
                            <div><strong>Unlimited:</strong> No file count limit; users can keep adding files until Balance reaches 0.</div>
                        </div>
                    </div>
                </div>

                <div class="p-4 sm:p-5 space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <InputLabel value="Limit Type" />
                            <select v-model="maxFilesType" class="input">
                                <option value="by_from_marla">By From Plot Marla</option>
                                <option value="fixed">Fixed Max Files</option>
                                <option value="unlimited">Unlimited (Until Balance 0)</option>
                            </select>
                        </div>
                        <div v-if="maxFilesType === 'fixed'">
                            <InputLabel value="Max Files Allowed" />
                            <TextInput type="number" v-model="maxFilesFixed" min="1" />
                        </div>
                        <div v-if="maxFilesType === 'fixed'">
                            <InputLabel value="Custom Alert Message (Optional)" />
                            <TextInput v-model="maxFilesMessage" placeholder="Optional custom alert" />
                        </div>
                    </div>

                    <div v-if="maxFilesType === 'by_from_marla'" class="rounded-lg bg-slate-50/70 border border-slate-200/80 p-3 space-y-2">
                        <div class="flex items-center justify-between pb-1 border-b border-slate-200/60">
                            <span class="text-xs font-semibold text-slate-600">From Marla Size → Max Files</span>
                            <button type="button" @click="maxFilesRows.push({ key: '', value: '' })"
                                class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                                <span>+ Add Row</span>
                            </button>
                        </div>
                        <div v-for="(row, i) in maxFilesRows" :key="i" class="flex items-center gap-2">
                            <TextInput v-model="row.key" placeholder="Marla (e.g. 5)" class="flex-1" />
                            <span class="text-slate-400 text-xs font-bold">→</span>
                            <TextInput type="number" v-model="row.value" placeholder="Max files (e.g. 2)" class="flex-1" />
                            <button type="button" @click="maxFilesRows.splice(i, 1)"
                                class="text-xs font-medium text-red-500 hover:text-red-700 hover:bg-red-50 px-2 py-1 rounded transition">
                                Remove
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Initial Balance Config -->
            <div class="bg-white border border-slate-200/90 rounded-xl shadow-sm overflow-visible">
                <div class="px-5 py-3 border-b border-slate-100 bg-slate-50/60 flex items-center gap-2 rounded-t-xl">
                    <span class="h-5 w-1 rounded-full" style="background: var(--color-primary);"></span>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">Initial Balance Calculation</h2>
                    <div class="relative group flex items-center">
                        <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-80 p-3 rounded-lg bg-slate-800 text-white text-xs leading-relaxed shadow-lg z-50 space-y-1">
                            <div><strong>None:</strong> Balance stays 0 (no balance tracking).</div>
                            <div><strong>By Down Payment:</strong> Maps From App down payment to starting balance (e.g. 1400000 → 4000000).</div>
                            <div><strong>By Plot Marla:</strong> Maps From plot marla size to starting balance (e.g. 5 → 1100000; 1 Kanal = 20 Marla).</div>
                            <div><strong>By Builder Type:</strong> Multiplies unit size by builder type rate (e.g. shop × 11000, apartment × 3000).</div>
                        </div>
                    </div>
                </div>

                <div class="p-4 sm:p-5 space-y-3.5">
                    <div class="sm:w-1/2">
                        <InputLabel value="Balance Calculation Type" />
                        <select v-model="balanceType" class="input">
                            <option value="none">None</option>
                            <option value="by_downpayment">By Down Payment</option>
                            <option value="by_marla">By Plot Marla</option>
                            <option value="by_builder_type">By Builder Type (Rate × Size)</option>
                        </select>
                    </div>

                    <div v-if="balanceType !== 'none'" class="rounded-lg bg-slate-50/70 border border-slate-200/80 p-3 space-y-2">
                        <div class="flex items-center justify-between pb-1 border-b border-slate-200/60">
                            <span class="text-xs font-semibold text-slate-600">
                                {{ balanceType === 'by_downpayment' ? 'Down Payment → Balance' : balanceType === 'by_marla' ? 'Marla Size → Balance' : 'Builder Type (shop/apartment) → Rate' }}
                            </span>
                            <button type="button" @click="balanceRows.push({ key: '', value: '' })"
                                class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                                <span>+ Add Row</span>
                            </button>
                        </div>
                        <div v-for="(row, i) in balanceRows" :key="i" class="flex items-center gap-2">
                            <TextInput v-model="row.key" :placeholder="balanceType === 'by_builder_type' ? 'e.g. shop' : 'Key'" class="flex-1" />
                            <span class="text-slate-400 text-xs font-bold">→</span>
                            <TextInput type="number" v-model="row.value" placeholder="Amount / Rate" class="flex-1" />
                            <button type="button" @click="balanceRows.splice(i, 1)"
                                class="text-xs font-medium text-red-500 hover:text-red-700 hover:bg-red-50 px-2 py-1 rounded transition">
                                Remove
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Fee Config -->
            <div class="bg-white border border-slate-200/90 rounded-xl shadow-sm overflow-visible">
                <div class="px-5 py-3 border-b border-slate-100 bg-slate-50/60 flex items-center gap-2 rounded-t-xl">
                    <span class="h-5 w-1 rounded-full" style="background: var(--color-primary);"></span>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">Merging Fee &amp; Ledger Rules</h2>
                    <div class="relative group flex items-center">
                        <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-80 p-3 rounded-lg bg-slate-800 text-white text-xs leading-relaxed shadow-lg z-50 space-y-1">
                            <div><strong>None:</strong> No special merging fee; ledger amount = down payment - fee.</div>
                            <div><strong>Per Marla Rate:</strong> Merging fee = Merge-To size (in marla) × rate (e.g. 1000 per marla).</div>
                            <div><strong>DP + Size Overrides:</strong> Exact (Down Payment + Size) combinations that set fixed Ledger Amount &amp; Merging Fee.</div>
                        </div>
                    </div>
                </div>

                <div class="p-4 sm:p-5 space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                        <div>
                            <InputLabel value="Fee Type" />
                            <select v-model="feeType" class="input">
                                <option value="none">None (Default: DP - Fee)</option>
                                <option value="per_marla">Per Marla Rate</option>
                                <option value="dp_size_overrides">DP + Size Overrides</option>
                            </select>
                        </div>
                        <div v-if="feeType === 'per_marla'">
                            <InputLabel value="Rate Per Marla" />
                            <TextInput type="number" v-model="feePerMarlaRate" />
                        </div>
                        <div v-if="feeType === 'dp_size_overrides'" class="flex items-center justify-between gap-2 rounded-lg bg-slate-50/80 border border-slate-200/80 px-3 py-2 text-xs font-medium text-slate-700">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" v-model="feeStrict" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                                Strict (Block non-matching)
                            </label>
                            <div class="relative group flex items-center">
                                <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-64 p-2.5 rounded-lg bg-slate-800 text-white text-xs font-normal leading-relaxed shadow-lg z-50">
                                    If checked, any Merge-To file whose Down Payment + Size does not match an override row below will be rejected with the alert message.
                                </div>
                            </div>
                        </div>
                        <div v-if="feeType === 'dp_size_overrides' && feeStrict">
                            <InputLabel value="Strict Rejection Message" />
                            <TextInput v-model="feeStrictMessage" />
                        </div>
                    </div>

                    <div v-if="feeType === 'dp_size_overrides'" class="rounded-lg bg-slate-50/70 border border-slate-200/80 p-3 space-y-2">
                        <div class="flex items-center justify-between pb-1 border-b border-slate-200/60">
                            <span class="text-xs font-semibold text-slate-600">Down Payment + Size → Ledger Amount &amp; Merging Fee</span>
                            <button type="button" @click="feeOverrides.push({ dp: '', size: '', ledger_amount: '', merging_fee: '' })"
                                class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                                <span>+ Add Override</span>
                            </button>
                        </div>
                        <div v-for="(ov, i) in feeOverrides" :key="i" class="grid grid-cols-1 sm:grid-cols-[1fr_1fr_1fr_1fr_auto] gap-2 items-center">
                            <TextInput v-model="ov.dp" placeholder="Down Payment (e.g. 1400000)" />
                            <TextInput v-model="ov.size" placeholder="Size (e.g. 5marla)" />
                            <TextInput type="number" v-model="ov.ledger_amount" placeholder="Ledger Amount" />
                            <TextInput type="number" v-model="ov.merging_fee" placeholder="Merging Fee" />
                            <button type="button" @click="feeOverrides.splice(i, 1)"
                                class="text-xs font-medium text-red-500 hover:text-red-700 hover:bg-red-50 px-2 py-1 rounded transition">
                                Remove
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Size Validation -->
            <div class="bg-white border border-slate-200/90 rounded-xl shadow-sm overflow-visible">
                <div class="px-5 py-3 border-b border-slate-100 bg-slate-50/60 flex items-center gap-2 rounded-t-xl">
                    <span class="h-5 w-1 rounded-full" style="background: var(--color-primary);"></span>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">Plot / File Size Validation</h2>
                    <div class="relative group flex items-center">
                        <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-80 p-3 rounded-lg bg-slate-800 text-white text-xs leading-relaxed shadow-lg z-50 space-y-1">
                            <div><strong>Merge To ≤ From:</strong> Blocks merging a larger file into a smaller From plot (1 Kanal = 20 Marla).</div>
                            <div><strong>Allowed Marla Sizes:</strong> Restricts Merge To files to specific marla sizes (e.g. 5, 8, 10). Leave empty to allow any size.</div>
                        </div>
                    </div>
                </div>

                <div class="p-4 sm:p-5 space-y-3.5">
                    <label class="flex items-center gap-2.5 rounded-lg bg-slate-50/80 border border-slate-200/80 px-3 py-2.5 text-xs font-medium text-slate-700 cursor-pointer hover:border-indigo-200 transition">
                        <input type="checkbox" v-model="checkToLteFrom" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                        <span>Merge To size cannot be greater than From size</span>
                    </label>
                    <div>
                        <InputLabel value="Allowed Merge-To Marla Sizes (comma-separated, optional)" />
                        <TextInput v-model="allowedToSizesText" placeholder="e.g. 5, 8, 10 (leave empty for any)" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Action Bar -->
        <div class="bg-white border border-slate-200/90 rounded-xl px-5 py-3 shadow-sm flex items-center justify-between gap-3">
            <span class="text-xs text-slate-500 hidden sm:inline">Review rule configuration before saving changes</span>
            <div class="flex items-center gap-2.5 ml-auto">
                <Link :href="route('block-merger-rules.index')" class="btn btn-secondary">Cancel</Link>
                <PrimaryButton :disabled="form.processing">
                    {{ rule ? 'Update Rule' : 'Save Rule' }}
                </PrimaryButton>
            </div>
        </div>
    </form>
</template>

<style scoped>
.rule-form :deep(.label) {
    margin-bottom: 0.25rem;
    font-size: 0.7rem;
    line-height: 1rem;
    font-weight: 600;
    letter-spacing: 0.03em;
    color: #475569;
}

.rule-form :deep(.input) {
    height: 2.35rem;
    padding: 0.375rem 0.75rem;
    font-size: 0.8125rem;
    line-height: 1.25rem;
    border-radius: 0.5rem;
    border-color: #cbd5e1;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
}

.rule-form :deep(.input:hover:not(:disabled)) {
    transform: none;
    border-color: #94a3b8;
}

.rule-form :deep(.input:focus) {
    transform: none;
    border-color: var(--color-primary, #3b71ca);
    box-shadow: 0 0 0 3px rgba(var(--color-primary-rgb), 0.14);
}
</style>
