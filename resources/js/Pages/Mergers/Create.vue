<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import { useCreateMerger } from '../composables/useCreateMerger';

const props = defineProps({
    blocks: Array,
    box_no: String,
    dealers: Array,
});

const {
    form,
    isFetching,
    isFetchingMergeTo,
    selectedBlockName,
    usesBalanceMode,
    showBuilderFields,
    showOneExtraDropdown,
    showTwoExtraDropdowns,
    fileTypeOptions,
    mergingTypeOptions,
    fetchFromAppData,
    onSearchFromKeydown,
    onSearchToKeydown,
    addMergeToDetail,
    removeMergeToDetail,
    formatCnic,
    submit
} = useCreateMerger(props);
</script>

<template>
    <AuthenticatedLayout>

        <Head title="Create Merger" />
        <div class="merger-form w-full">
            <!-- Top Header Bar -->
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5 animate-fade-in">
                <div class="flex items-center gap-3">
                    <Link :href="route('mergers.index')"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-white border border-slate-200 text-slate-500 hover:text-slate-900 hover:bg-slate-50 shadow-sm transition">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </Link>
                    <div>
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight leading-tight">Create Merger</h1>
                        <p class="text-xs text-slate-500">Select block, load source application &amp; configure merge targets</p>
                    </div>
                </div>

                <div class="flex items-center gap-2.5">
                    <div v-if="usesBalanceMode"
                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        <span>Balance: <strong class="font-mono">{{ form.balance }}</strong></span>
                    </div>

                    <Link :href="route('mergers.index')" class="btn-secondary">
                        Cancel
                    </Link>
                    <button v-if="form.society_id" type="button" @click="submit" :disabled="form.processing"
                        class="btn-primary min-w-[130px]">
                        <svg v-if="form.processing" class="animate-spin h-4 w-4 text-white" fill="none"
                            viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                            </circle>
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                            </path>
                        </svg>
                        <span>{{ form.processing ? 'Saving...' : 'Save Merger' }}</span>
                    </button>
                </div>
            </div>

            <form @submit.prevent="submit" class="space-y-4 animate-slide-up stagger-1">
                <div v-if="form.errors.balance || form.errors.merge_to_details || form.errors.error"
                    class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700 space-y-1">
                    <div v-if="form.errors.balance">{{ form.errors.balance }}</div>
                    <div v-if="form.errors.merge_to_details">{{ form.errors.merge_to_details }}</div>
                    <div v-if="form.errors.error">{{ form.errors.error }}</div>
                </div>

                <!-- Step 1: Block & Type Selection -->
                <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <InputLabel for="block" value="Select Block *" />
                            <select id="block" class="input" v-model="form.society_id" required>
                                <option value="" disabled>Select a block...</option>
                                <option v-for="block in blocks" :key="block.id" :value="block.id">
                                    {{ block.name }}
                                </option>
                            </select>
                            <InputError class="mt-1" :message="form.errors.society_id" />
                        </div>

                        <div v-if="showOneExtraDropdown || showTwoExtraDropdowns">
                            <InputLabel for="sub_option_1" value="Select File Type *" />
                            <select id="sub_option_1" class="input" v-model="form.sub_option_1" required>
                                <option value="" disabled>Select File Type</option>
                                <option v-for="option in fileTypeOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                            <InputError class="mt-1" :message="form.errors.sub_option_1" />
                        </div>

                        <div v-if="showTwoExtraDropdowns">
                            <InputLabel for="sub_option_2" value="Select Merging Type" />
                            <select id="sub_option_2" class="input" v-model="form.sub_option_2">
                                <option value="" disabled>Select option...</option>
                                <option v-for="option in mergingTypeOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                            <InputError class="mt-1" :message="form.errors.sub_option_2" />
                        </div>
                    </div>
                </div>

                <!-- Main 2-Column Workspace -->
                <div v-if="form.society_id" class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-start">

                    <!-- Left Column: Source App + Client & Submission -->
                    <div class="xl:col-span-5 space-y-4">
                        <!-- Source App Card -->
                        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full" style="background: var(--color-primary);"></span>
                                    <h2 class="text-sm font-semibold text-slate-800">Source Application (From)</h2>
                                </div>
                                <span v-if="form.app_type"
                                    class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-100">
                                    {{ form.app_type }}
                                </span>
                            </div>

                            <div class="p-4 space-y-4">
                                <!-- Active Inputs -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <InputLabel for="registration_no" value="App *" />
                                        <div class="relative">
                                            <span
                                                class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                                </svg>
                                            </span>
                                            <TextInput id="registration_no" type="text"
                                                style="padding-left: 2.2rem; padding-right: 2.2rem;"
                                                v-model="form.registration_no" @keydown="onSearchFromKeydown"
                                                :disabled="isFetching" placeholder="Search &amp; Enter..." required />
                                            <button v-if="!isFetching" type="button" @click="fetchFromAppData"
                                                class="absolute right-2.5 top-1/2 -translate-y-1/2 flex items-center text-slate-400 hover:text-indigo-600 transition"
                                                title="Search App">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                                </svg>
                                            </button>
                                            <span v-else class="absolute right-2.5 top-1/2 -translate-y-1/2 flex items-center">
                                                <svg class="animate-spin h-4 w-4 text-indigo-500"
                                                    xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                    stroke="currentColor" stroke-width="2">
                                                    <path d="M21 12a9 9 0 1 1-6.219-8.56" />
                                                </svg>
                                            </span>
                                        </div>
                                        <InputError class="mt-1" :message="form.errors.registration_no" />
                                    </div>

                                    <div>
                                        <InputLabel for="from_app_no" value="From App No *" />
                                        <TextInput id="from_app_no" type="text" v-model="form.from_app_no"
                                            placeholder="Form No" required />
                                        <InputError class="mt-1" :message="form.errors.from_app_no" />
                                    </div>
                                </div>

                                <!-- Fetched Summary Tiles -->
                                <div class="rounded-lg bg-slate-50/80 border border-slate-200/70 p-3">
                                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-4 gap-y-2.5">
                                        <div class="col-span-2 sm:col-span-2">
                                            <span class="info-label">Client Name</span>
                                            <div class="info-value truncate">{{ form.client_name || '—' }}</div>
                                        </div>
                                        <div>
                                            <span class="info-label">Client CNIC</span>
                                            <div class="info-value font-mono">{{ form.client_cnic || '—' }}</div>
                                        </div>
                                        <div>
                                            <span class="info-label">Security Code</span>
                                            <div class="info-value">{{ form.from_security_code || '—' }}</div>
                                        </div>
                                        <div>
                                            <span class="info-label">Size</span>
                                            <div class="info-value">{{ form.from_size || '—' }}</div>
                                        </div>
                                        <div>
                                            <span class="info-label">Plan Live ID</span>
                                            <div class="info-value">{{ form.payment_plan_live_id || '—' }}</div>
                                        </div>
                                        <div>
                                            <span class="info-label">Plan Plot Price</span>
                                            <div class="info-value">{{ form.payment_plan_plot_price || '—' }}</div>
                                        </div>
                                        <div>
                                            <span class="info-label">Plan Down Payment</span>
                                            <div class="info-value">{{ form.payment_plan_down_payment || '—' }}</div>
                                        </div>
                                        <div>
                                            <span class="info-label">Ledger Plot Price</span>
                                            <div class="info-value">{{ form.ledger_plot_price || '—' }}</div>
                                        </div>
                                        <div>
                                            <span class="info-label">Ledger Down Payment</span>
                                            <div class="info-value">{{ form.ledger_down_payment || '—' }}</div>
                                        </div>
                                        <div>
                                            <span class="info-label">Sum Payment</span>
                                            <div class="info-value text-emerald-700">{{ form.sum_payment || '—' }}</div>
                                        </div>
                                        <div>
                                            <span class="info-label">Received Downpayment</span>
                                            <div class="info-value text-emerald-700">{{ form.received_downpayment || '—' }}</div>
                                        </div>
                                        <template v-if="showBuilderFields">
                                            <div>
                                                <span class="info-label">Sub Category</span>
                                                <div class="info-value">{{ form.sub_category || '—' }}</div>
                                            </div>
                                            <div>
                                                <span class="info-label">Builder Type</span>
                                                <div class="info-value">{{ form.builder_type || '—' }}</div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Client & Submission Card -->
                        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full" style="background: var(--color-primary);"></span>
                                    <h2 class="text-sm font-semibold text-slate-800">Client &amp; Submission</h2>
                                </div>
                                <div class="flex items-center gap-2 text-xs">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold">
                                        Box No: {{ form.box_no || '—' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold">
                                        Tracking Code: <span class="font-mono">{{ form.tracking_code || '—' }}</span>
                                    </span>
                                </div>
                            </div>

                            <div class="p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <InputLabel for="dealer_id" value="Dealer Name *" />
                                    <select id="dealer_id" class="input" v-model="form.dealer_id" required>
                                        <option value="" disabled>Select Dealer</option>
                                        <option v-for="dealer in dealers" :key="dealer.id" :value="dealer.id">
                                            {{ dealer.name }}
                                        </option>
                                    </select>
                                    <InputError class="mt-1" :message="form.errors.dealer_id" />
                                </div>

                                <div>
                                    <InputLabel for="dealer_phone" value="Dealer Phone" />
                                    <TextInput id="dealer_phone" type="text" v-model="form.dealer_phone"
                                        placeholder="03XX-XXXXXXX" />
                                </div>

                                <div>
                                    <InputLabel for="submitter_cnic" value="Submitter CNIC" />
                                    <TextInput id="submitter_cnic" type="text" class="font-mono"
                                        v-model="form.submitter_cnic" @input="formatCnic($event, 'submitter_cnic')"
                                        placeholder="00000-0000000-0" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Merge To Details -->
                    <div class="xl:col-span-7">
                        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full" style="background: var(--color-primary);"></span>
                                    <h2 class="text-sm font-semibold text-slate-800">Merge To Destinations</h2>
                                    <span
                                        class="px-2 py-0.5 text-[11px] rounded-full bg-slate-100 text-slate-700 font-semibold">
                                        {{ form.merge_to_details.length }}
                                    </span>
                                </div>

                                <button type="button" @click="addMergeToDetail"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-white shadow-sm transition hover:opacity-90"
                                    style="background-color: #378737;">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 4v16m8-8H4"></path>
                                    </svg>
                                    <span>Add Target</span>
                                </button>
                            </div>

                            <div class="p-4 space-y-3 bg-slate-50/50">
                                <div v-for="(detail, index) in form.merge_to_details" :key="index"
                                    class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm space-y-3">

                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <span
                                                class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">
                                                Target #{{ index + 1 }}
                                            </span>
                                            <span v-if="detail.merge_app_type"
                                                class="text-xs font-medium text-slate-500">
                                                {{ detail.merge_app_type }}
                                            </span>
                                        </div>
                                        <button v-if="form.merge_to_details.length > 1" type="button"
                                            @click="removeMergeToDetail(index)"
                                            class="inline-flex items-center gap-1 text-xs font-medium text-red-600 hover:text-red-700 hover:bg-red-50 px-2 py-1 rounded-md transition"
                                            title="Remove Detail">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                            <span>Remove</span>
                                        </button>
                                    </div>

                                    <!-- Target Inputs -->
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <InputLabel :for="'merge_to_' + index" value="Merge To *" />
                                            <div class="relative">
                                                <span
                                                    class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                                    </svg>
                                                </span>
                                                <TextInput :id="'merge_to_' + index" type="text"
                                                    style="padding-left: 2.2rem; padding-right: 2rem;"
                                                    v-model="detail.merge_to" @keydown="onSearchToKeydown($event, index)"
                                                    :disabled="isFetchingMergeTo[index] || form.from_size === ''"
                                                    placeholder="Type &amp; press Enter..." required />
                                                <span v-if="isFetchingMergeTo[index]"
                                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 flex items-center">
                                                    <svg class="animate-spin h-4 w-4 text-indigo-500"
                                                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                        stroke="currentColor" stroke-width="2">
                                                        <path d="M21 12a9 9 0 1 1-6.219-8.56" />
                                                    </svg>
                                                </span>
                                            </div>
                                            <InputError class="mt-1"
                                                :message="form.errors[`merge_to_details.${index}.merge_to`]" />
                                        </div>

                                        <div>
                                            <InputLabel :for="'merge_to_no_' + index" value="Merge To No *" />
                                            <TextInput :id="'merge_to_no_' + index" type="text"
                                                v-model="detail.merge_to_no" placeholder="Form No" required />
                                            <InputError class="mt-1"
                                                :message="form.errors[`merge_to_details.${index}.merge_to_no`]" />
                                        </div>
                                    </div>

                                    <!-- Target Fetched Summary -->
                                    <div class="rounded-lg bg-slate-50/80 border border-slate-200/70 p-3">
                                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-x-4 gap-y-2.5">
                                            <div>
                                                <span class="info-label">Security Code</span>
                                                <div class="info-value">{{ detail.to_security_code || '—' }}</div>
                                            </div>
                                            <div>
                                                <span class="info-label">Size</span>
                                                <div class="info-value">{{ detail.to_size || '—' }}</div>
                                            </div>
                                            <div>
                                                <span class="info-label">Ledger Amount</span>
                                                <div class="info-value text-emerald-700">{{ detail.ledger_amount || '—' }}</div>
                                            </div>
                                            <div>
                                                <span class="info-label">Merging Fee</span>
                                                <div class="info-value">{{ detail.merging_fee || '—' }}</div>
                                            </div>
                                            <div>
                                                <span class="info-label">Plan Live ID</span>
                                                <div class="info-value">{{ detail.to_payment_plan_live_id || '—' }}</div>
                                            </div>
                                            <div>
                                                <span class="info-label">Plan Plot Price</span>
                                                <div class="info-value">{{ detail.to_payment_plan_plot_price || '—' }}</div>
                                            </div>
                                            <div>
                                                <span class="info-label">Plan Down Payment</span>
                                                <div class="info-value">{{ detail.to_payment_plan_down_payment || '—' }}</div>
                                            </div>
                                            <div>
                                                <span class="info-label">Merge App Type</span>
                                                <div class="info-value">{{ detail.merge_app_type || '—' }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Bottom Action Footer -->
                            <div
                                class="px-4 py-3 bg-slate-50/70 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                <Link :href="route('mergers.index')" class="btn-secondary">
                                    Cancel
                                </Link>
                                <button type="submit" :disabled="form.processing" class="btn-primary min-w-[140px]">
                                    <svg v-if="form.processing" class="animate-spin -ml-0.5 mr-1.5 h-4 w-4 text-white"
                                        fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                            stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor"
                                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                        </path>
                                    </svg>
                                    <span>{{ form.processing ? 'Saving...' : 'Save Merger' }}</span>
                                </button>
                            </div>
                        </div>
                    </div>

                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.merger-form :deep(.label) {
    margin-bottom: 0.25rem;
    font-size: 0.7rem;
    line-height: 1rem;
    font-weight: 600;
    letter-spacing: 0.03em;
    color: #475569;
}

.merger-form :deep(.input) {
    height: 2.35rem;
    padding: 0.375rem 0.75rem;
    font-size: 0.8125rem;
    line-height: 1.25rem;
    border-radius: 0.5rem;
    border-color: #cbd5e1;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
}

.merger-form :deep(.input:hover:not(:disabled)) {
    transform: none;
    border-color: #94a3b8;
}

.merger-form :deep(.input:focus) {
    transform: none;
    border-color: var(--color-primary, #3b71ca);
    box-shadow: 0 0 0 3px rgba(var(--color-primary-rgb), 0.14);
}

.info-label {
    display: block;
    font-size: 0.65rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    color: #64748b;
    line-height: 1rem;
}

.info-value {
    font-size: 0.8125rem;
    font-weight: 600;
    color: #0f172a;
    line-height: 1.25rem;
}
</style>
