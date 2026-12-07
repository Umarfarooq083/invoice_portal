<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    rule: Object,
    blocks: Array,
});

const form = useForm({
    block_id: props.rule.block_id,
    percentage: props.rule.percentage,
});

function submit() {
    form.put(route('apr-rules.update', props.rule.id));
}
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Edit APR Rule" />

        <div class="max-w-5xl mx-auto py-10 px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-8 animate-fade-in">
                <div>
                    <div class="flex items-center gap-3">
                        <Link :href="route('apr-rules.index')"
                            class="btn-icon rounded-full bg-white border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-50 shadow-sm transition">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                        </Link>
                        <h1 class="text-3xl font-bold text-slate-900 tracking-tight">Edit APR Rule</h1>
                    </div>
                    <p class="mt-2 text-sm text-slate-500 ml-12">
                        Updating APR rule for <span class="font-medium text-slate-700">{{ props.rule.block?.name }}</span>.
                    </p>
                </div>

                <div class="flex items-center gap-3 mt-4 sm:mt-0">
                    <div class="flex flex-col items-end px-4 py-2 rounded-xl bg-white shadow-sm border border-slate-100">
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-widest">Rule ID</span>
                        <span class="text-lg font-bold text-slate-800">#{{ props.rule.id }}</span>
                    </div>
                </div>
            </div>

            <form @submit.prevent="submit" class="space-y-8 animate-slide-up stagger-1">
                <div class="card overflow-hidden">
                    <div class="px-8 py-5 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="h-8 w-8 rounded-lg flex items-center justify-center text-white"
                                style="background: var(--color-primary);">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                            <h2 class="text-base font-semibold text-slate-800">APR Rule Details</h2>
                        </div>
                    </div>

                    <div class="p-8 grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <InputLabel for="block_id" value="Block *" class="label" />
                            <div class="relative mt-1">
                                <select
                                    id="block_id"
                                    v-model="form.block_id"
                                    class="input appearance-none pr-8 cursor-pointer w-full"
                                    required
                                >
                                    <option value="" disabled>Select a block</option>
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
                            <InputError class="mt-1.5" :message="form.errors.block_id" />
                        </div>

                        <div>
                            <InputLabel for="percentage" value="Percentage (%) *" class="label" />
                            <TextInput
                                id="percentage"
                                v-model="form.percentage"
                                type="number"
                                step="0.01"
                                min="0"
                                max="100"
                                class="mt-1"
                                placeholder="e.g. 5.00"
                                required
                            />
                            <InputError class="mt-1.5" :message="form.errors.percentage" />
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3">
                    <Link :href="route('apr-rules.index')" class="btn btn-secondary">Cancel</Link>
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        Update Rule
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
