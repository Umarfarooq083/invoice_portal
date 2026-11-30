<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import RuleForm from './RuleForm.vue';

defineProps({
    rule: Object,
    blocks: Array,
});
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Edit Merger Rule" />

        <div class="flex items-center gap-3 mb-6">
            <Link :href="route('block-merger-rules.index')"
                class="btn-icon rounded-full bg-white border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-50 shadow-sm transition">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </Link>
            <h1 class="text-2xl font-bold text-slate-900">Edit Block Merger Rule</h1>
        </div>

        <RuleForm :blocks="blocks" :rule="rule" :submit-route="route('block-merger-rules.update', rule.id)" method="put" />
    </AuthenticatedLayout>
</template>
