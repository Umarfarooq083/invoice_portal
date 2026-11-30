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
    <form @submit.prevent="submitForm" class="space-y-6">
        <!-- Basic Identification -->
        <div class="card p-6 space-y-4">
            <div class="flex items-center gap-2 border-b pb-2">
                <h2 class="text-base font-semibold text-slate-800">Block & Type Matching</h2>
                <div class="relative group flex items-center">
                    <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-80 p-3 rounded-lg bg-slate-800 text-white text-xs leading-relaxed shadow-lg z-50 space-y-1">
                        <div><strong>Block:</strong> Which block this rule applies to.</div>
                        <div><strong>File Type (sub_option_1):</strong> Value & label for the first dropdown (leave empty if the block has no File Type dropdown).</div>
                        <div><strong>Merging Type (sub_option_2):</strong> Value & label for the second dropdown (leave empty if the block has no Merging Type dropdown).</div>
                    </div>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <InputLabel for="block_id" value="Block *" class="label" />
                    <select id="block_id" v-model="form.block_id" class="input mt-1" required>
                        <option value="" disabled>Select block...</option>
                        <option v-for="b in blocks" :key="b.id" :value="b.id">{{ b.name }}</option>
                    </select>
                    <InputError :message="form.errors.block_id" class="mt-1" />
                </div>

                <div>
                    <InputLabel for="file_type" value="File Type Value (sub_option_1)" class="label" />
                    <TextInput id="file_type" v-model="form.file_type" class="mt-1" placeholder="e.g. 1, 4, 5, 6 (optional)" />
                </div>
                <div>
                    <InputLabel for="file_type_label" value="File Type Label" class="label" />
                    <TextInput id="file_type_label" v-model="form.file_type_label" class="mt-1" placeholder="e.g. Open, By-name, Form" />
                </div>

                <div>
                    <InputLabel for="merging_type" value="Merging Type Value (sub_option_2)" class="label" />
                    <TextInput id="merging_type" v-model="form.merging_type" class="mt-1" placeholder="e.g. 1, 2, 3, 4 (optional)" />
                </div>
                <div>
                    <InputLabel for="merging_type_label" value="Merging Type Label" class="label" />
                    <TextInput id="merging_type_label" v-model="form.merging_type_label" class="mt-1" placeholder="e.g. Commercial, Sector A" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 pt-2">
                <div class="flex items-center gap-2 text-sm text-slate-700">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" v-model="form.uses_balance_mode" class="rounded border-slate-300" />
                        Uses Balance Mode
                    </label>
                    <div class="relative group flex items-center">
                        <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-64 p-2.5 rounded-lg bg-slate-800 text-white text-xs leading-relaxed shadow-lg z-50">
                            Check this when the block tracks a Balance badge and blocks merging once balance reaches 0 (e.g. NAC-06, Down Town, Convenience Mall). Leave unchecked for blocks without balance limits (e.g. Awami Greens).
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 text-sm text-slate-700">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" v-model="form.show_builder_fields" class="rounded border-slate-300" />
                        Show Builder Fields
                    </label>
                    <div class="relative group flex items-center">
                        <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-64 p-2.5 rounded-lg bg-slate-800 text-white text-xs leading-relaxed shadow-lg z-50">
                            Check this for builder/mall blocks that have Shop or Apartment units (e.g. Convenience Mall). It displays the Sub Category and Builder Type fields on the Create Merger form.
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 text-sm text-slate-700">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" v-model="form.use_plot_title_fields" class="rounded border-slate-300" />
                        Use Plot Title Fields
                    </label>
                    <div class="relative group flex items-center">
                        <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-64 p-2.5 rounded-lg bg-slate-800 text-white text-xs leading-relaxed shadow-lg z-50">
                            Check this if the API returns plot_size_title, plot_price, and down_payment (e.g. NAC-06, Down Town). Leave unchecked if it returns size, payment_plan_plot_price, and legder_* fields (e.g. Awami Greens, Convenience Mall).
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 text-sm text-slate-700">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" v-model="form.is_active" class="rounded border-slate-300" />
                        Active
                    </label>
                    <div class="relative group flex items-center">
                        <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-60 p-2.5 rounded-lg bg-slate-800 text-white text-xs leading-relaxed shadow-lg z-50">
                            Uncheck to temporarily disable this rule without deleting it. Inactive rules will not appear in Create Merger.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Max Files Config -->
        <div class="card p-6 space-y-4">
            <div class="flex items-center gap-2 border-b pb-2">
                <h2 class="text-base font-semibold text-slate-800">Total Files Limit (Max Merge Files)</h2>
                <div class="relative group flex items-center">
                    <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-80 p-3 rounded-lg bg-slate-800 text-white text-xs leading-relaxed shadow-lg z-50 space-y-1">
                        <div><strong>By From Plot Marla:</strong> Sets max Merge-To rows based on From plot size (e.g. 5M → 2, 10M → 4, 20M → 6).</div>
                        <div><strong>Fixed Max Files:</strong> Always allows a fixed number of Merge-To files (e.g. 1 for DT Open Form Merging).</div>
                        <div><strong>Unlimited:</strong> No file count limit; users can keep adding files until Balance reaches 0.</div>
                    </div>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <InputLabel value="Limit Type" class="label" />
                    <select v-model="maxFilesType" class="input mt-1">
                        <option value="by_from_marla">By From Plot Marla</option>
                        <option value="fixed">Fixed Max Files</option>
                        <option value="unlimited">Unlimited (Until Balance 0)</option>
                    </select>
                </div>
                <div v-if="maxFilesType === 'fixed'">
                    <InputLabel value="Max Files Allowed" class="label" />
                    <TextInput type="number" v-model="maxFilesFixed" class="mt-1" min="1" />
                </div>
                <div v-if="maxFilesType === 'fixed'">
                    <InputLabel value="Custom Alert Message (Optional)" class="label" />
                    <TextInput v-model="maxFilesMessage" class="mt-1" placeholder="Optional custom alert" />
                </div>
            </div>

            <div v-if="maxFilesType === 'by_from_marla'" class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-600">From Marla Size → Max Files</span>
                    <button type="button" @click="maxFilesRows.push({ key: '', value: '' })" class="text-xs text-indigo-600 hover:underline">+ Add Row</button>
                </div>
                <div v-for="(row, i) in maxFilesRows" :key="i" class="flex items-center gap-2">
                    <TextInput v-model="row.key" placeholder="Marla (e.g. 5)" class="w-40" />
                    <span class="text-slate-400">→</span>
                    <TextInput type="number" v-model="row.value" placeholder="Max files (e.g. 2)" class="w-40" />
                    <button type="button" @click="maxFilesRows.splice(i, 1)" class="text-xs text-red-500">Remove</button>
                </div>
            </div>
        </div>

        <!-- Initial Balance Config -->
        <div class="card p-6 space-y-4">
            <div class="flex items-center gap-2 border-b pb-2">
                <h2 class="text-base font-semibold text-slate-800">Initial Balance Calculation</h2>
                <div class="relative group flex items-center">
                    <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
            <div class="w-full md:w-1/3">
                <InputLabel value="Balance Calculation Type" class="label" />
                <select v-model="balanceType" class="input mt-1">
                    <option value="none">None</option>
                    <option value="by_downpayment">By Down Payment</option>
                    <option value="by_marla">By Plot Marla</option>
                    <option value="by_builder_type">By Builder Type (Rate × Size)</option>
                </select>
            </div>

            <div v-if="balanceType !== 'none'" class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-600">
                        {{ balanceType === 'by_downpayment' ? 'Down Payment → Balance' : balanceType === 'by_marla' ? 'Marla Size → Balance' : 'Builder Type (shop/apartment) → Rate' }}
                    </span>
                    <button type="button" @click="balanceRows.push({ key: '', value: '' })" class="text-xs text-indigo-600 hover:underline">+ Add Row</button>
                </div>
                <div v-for="(row, i) in balanceRows" :key="i" class="flex items-center gap-2">
                    <TextInput v-model="row.key" :placeholder="balanceType === 'by_builder_type' ? 'e.g. shop' : 'Key'" class="w-48" />
                    <span class="text-slate-400">→</span>
                    <TextInput type="number" v-model="row.value" placeholder="Amount / Rate" class="w-48" />
                    <button type="button" @click="balanceRows.splice(i, 1)" class="text-xs text-red-500">Remove</button>
                </div>
            </div>
        </div>

        <!-- Fee Config -->
        <div class="card p-6 space-y-4">
            <div class="flex items-center gap-2 border-b pb-2">
                <h2 class="text-base font-semibold text-slate-800">Merging Fee & Ledger Rules</h2>
                <div class="relative group flex items-center">
                    <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-80 p-3 rounded-lg bg-slate-800 text-white text-xs leading-relaxed shadow-lg z-50 space-y-1">
                        <div><strong>None:</strong> No special merging fee; ledger amount = down payment - fee.</div>
                        <div><strong>Per Marla Rate:</strong> Merging fee = Merge-To size (in marla) × rate (e.g. 1000 per marla).</div>
                        <div><strong>DP + Size Overrides:</strong> Exact (Down Payment + Size) combinations that set fixed Ledger Amount & Merging Fee.</div>
                    </div>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <InputLabel value="Fee Type" class="label" />
                    <select v-model="feeType" class="input mt-1">
                        <option value="none">None (Default: DP - Fee)</option>
                        <option value="per_marla">Per Marla Rate</option>
                        <option value="dp_size_overrides">DP + Size Overrides</option>
                    </select>
                </div>
                <div v-if="feeType === 'per_marla'">
                    <InputLabel value="Rate Per Marla" class="label" />
                    <TextInput type="number" v-model="feePerMarlaRate" class="mt-1" />
                </div>
                <div v-if="feeType === 'dp_size_overrides'" class="flex items-center gap-2 pt-6">
                    <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="checkbox" v-model="feeStrict" class="rounded border-slate-300" />
                        Strict (Block non-matching)
                    </label>
                    <div class="relative group flex items-center">
                        <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-64 p-2.5 rounded-lg bg-slate-800 text-white text-xs leading-relaxed shadow-lg z-50">
                            If checked, any Merge-To file whose Down Payment + Size does not match an override row below will be rejected with the alert message.
                        </div>
                    </div>
                </div>
                <div v-if="feeType === 'dp_size_overrides' && feeStrict">
                    <InputLabel value="Strict Rejection Message" class="label" />
                    <TextInput v-model="feeStrictMessage" class="mt-1" />
                </div>
            </div>

            <div v-if="feeType === 'dp_size_overrides'" class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-600">Down Payment + Size → Ledger Amount & Merging Fee</span>
                    <button type="button" @click="feeOverrides.push({ dp: '', size: '', ledger_amount: '', merging_fee: '' })" class="text-xs text-indigo-600 hover:underline">+ Add Override</button>
                </div>
                <div v-for="(ov, i) in feeOverrides" :key="i" class="grid grid-cols-5 gap-2 items-center">
                    <TextInput v-model="ov.dp" placeholder="Down Payment (e.g. 1400000)" />
                    <TextInput v-model="ov.size" placeholder="Size (e.g. 5marla)" />
                    <TextInput type="number" v-model="ov.ledger_amount" placeholder="Ledger Amount" />
                    <TextInput type="number" v-model="ov.merging_fee" placeholder="Merging Fee" />
                    <button type="button" @click="feeOverrides.splice(i, 1)" class="text-xs text-red-500 text-left">Remove</button>
                </div>
            </div>
        </div>

        <!-- Size Validation -->
        <div class="card p-6 space-y-4">
            <div class="flex items-center gap-2 border-b pb-2">
                <h2 class="text-base font-semibold text-slate-800">Plot / File Size Validation</h2>
                <div class="relative group flex items-center">
                    <svg class="h-4 w-4 text-slate-400 hover:text-indigo-600 cursor-help" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-80 p-3 rounded-lg bg-slate-800 text-white text-xs leading-relaxed shadow-lg z-50 space-y-1">
                        <div><strong>Merge To ≤ From:</strong> Blocks merging a larger file into a smaller From plot (1 Kanal = 20 Marla).</div>
                        <div><strong>Allowed Marla Sizes:</strong> Restricts Merge To files to specific marla sizes (e.g. 5, 8, 10). Leave empty to allow any size.</div>
                    </div>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
                <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" v-model="checkToLteFrom" class="rounded border-slate-300" />
                    Merge To size cannot be greater than From size
                </label>
                <div>
                    <InputLabel value="Allowed Merge-To Marla Sizes (comma-separated, optional)" class="label" />
                    <TextInput v-model="allowedToSizesText" class="mt-1" placeholder="e.g. 5, 8, 10 (leave empty for any)" />
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3">
            <Link :href="route('block-merger-rules.index')" class="btn btn-secondary">Cancel</Link>
            <PrimaryButton :disabled="form.processing">
                {{ rule ? 'Update Rule' : 'Save Rule' }}
            </PrimaryButton>
        </div>
    </form>
</template>
