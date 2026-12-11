<script setup>
import { Head, Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

defineProps({
    canLogin: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
    laravelVersion: {
        type: String,
        required: true,
    },
    phpVersion: {
        type: String,
        required: true,
    },
});
</script>

<template>
    <Head title="Welcome" />

    <div class="min-h-screen bg-gradient-to-br from-primary-50 via-white to-secondary-50">
        <div class="relative overflow-hidden">
            <!-- Decorative background elements -->
            <div class="absolute -top-40 -right-40 h-80 w-80 rounded-full bg-primary-200/30 blur-3xl" />
            <div class="absolute -bottom-40 -left-40 h-80 w-80 rounded-full bg-secondary-200/30 blur-3xl" />
            <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 h-96 w-96 rounded-full bg-accent-200/20 blur-3xl" />

            <!-- Header -->
            <header class="relative z-10 px-6 py-8 sm:px-8">
                <div class="flex items-center justify-between max-w-7xl mx-auto">
                    <div class="flex items-center gap-3">
                        <ApplicationLogo class="h-10 w-10 shrink-0" />
                        <span class="text-xl font-bold text-dark-900">InvoicePortal</span>
                    </div>

                    <nav v-if="canLogin" class="flex items-center gap-3">
                        <Link
                            v-if="$page.props.auth.user"
                            :href="route('dashboard')"
                            class="px-4 py-2 rounded-xl text-sm font-medium text-dark-700 hover:text-primary-700 transition-colors"
                        >
                            Dashboard
                        </Link>
                        <template v-else>
                            <Link
                                :href="route('login')"
                                class="px-4 py-2 rounded-xl text-sm font-medium text-dark-600 hover:text-primary-700 transition-colors"
                            >
                                Log in
                            </Link>
                            <Link
                                v-if="canRegister"
                                :href="route('register')"
                                class="px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-primary-600 to-primary-700 hover:from-primary-700 hover:to-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition-all shadow-soft hover:shadow-card-hover"
                            >
                                Register
                            </Link>
                        </template>
                    </nav>
                </div>
            </header>

            <!-- Hero Section -->
            <div class="relative z-10 mx-auto max-w-7xl px-6 py-20 sm:px-8">
                <div class="text-center max-w-3xl mx-auto">
                    <h1 class="text-5xl sm:text-6xl font-extrabold text-dark-900 mb-6 leading-tight">
                        <span class="gradient-text">Professional Invoicing</span>
                        <br />
                        Made Simple
                    </h1>
                    <p class="text-lg text-dark-500 mb-10 max-w-2xl mx-auto">
                        Create, send, and track invoices effortlessly. Get paid faster with our 
                        intuitive platform designed for modern businesses.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-4 justify-center">
                        <PrimaryButton
                            v-if="canRegister"
                            :href="route('register')"
                            class="btn-lg btn-primary"
                        >
                            Get Started
                        </PrimaryButton>
                        <Link
                            v-if="canLogin && !$page.props.auth.user"
                            :href="route('login')"
                            class="px-6 py-3 rounded-xl text-sm font-semibold text-dark-700 bg-dark-100 hover:bg-dark-200 transition-colors"
                        >
                            Sign in
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Features Section -->
            <div class="relative z-10 mx-auto max-w-7xl px-6 py-12 sm:px-8">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <FeatureCard 
                        icon="shield" 
                        title="Secure" 
                        description="Military-grade encryption and secure payment processing."
                        color="primary"
                        delay="0"
                    />
                    <FeatureCard 
                        icon="lightning" 
                        title="Fast" 
                        description="Create and send invoices in seconds with smart templates."
                        color="success"
                        delay="100"
                    />
                    <FeatureCard 
                        icon="support" 
                        title="Support" 
                        description="24/7 dedicated support from our expert team."
                        color="secondary"
                        delay="200"
                    />
                </div>
            </div>
        </div>

        <!-- Stats Section -->
        <div class="relative z-10 mx-auto max-w-7xl px-6 py-16 sm:px-8 border-t border-dark-200">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
                <StatItem value="10K+" label="Happy Customers" />
                <StatItem value="50K+" label="Invoices Sent" />
                <StatItem value="98%" label="Uptime" />
                <StatItem value="4.9" label="Rating" />
            </div>
        </div>

        <footer class="relative z-10 py-12 text-center text-sm text-dark-500 border-t border-dark-200">
            Laravel v{{ laravelVersion }} (PHP v{{ phpVersion }})
        </footer>
    </div>
</template>

<script>
const FeatureCard = {
    props: {
        icon: String,
        title: String,
        description: String,
        color: { type: String, default: 'primary' },
        delay: { type: String, default: '0' },
    },
    template: `
        <div class="card p-6 text-center animate-fade-in" :style="{ animationDelay: delay + 'ms' }">
            <div class="flex justify-center mb-4">
                <div class="h-14 w-14 rounded-xl bg-primary-50 flex items-center justify-center">
                    <svg v-if="icon === 'shield'" class="h-7 w-7 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.616-2.868L9 21.132a2 2 0 01-2.828 0L1.17 10.784a2 2 0 010-2.828l4.838-4.838a2 2 0 012.828 0L12 4a2 2 0 012.828 0l4.838 4.838a2 2 0 010 2.828z" />
                    </svg>
                    <svg v-else-if="icon === 'lightning'" class="h-7 w-7 text-success-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <svg v-else-if="icon === 'support'" class="h-7 w-7 text-secondary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m-4.242 4.242L9 17l-5-5 3.536-3.536m0 0L9 9l1.414-1.414M7.05 10.95L9 12.9l1.414-1.414" />
                    </svg>
                </div>
            </div>
            <h3 class="text-xl font-bold text-dark-900 mb-2">{{ title }}</h3>
            <p class="text-sm text-dark-500">{{ description }}</p>
        </div>
    `
};

const StatItem = {
    props: ['value', 'label'],
    template: `
        <div>
            <p class="text-3xl font-bold gradient-text mb-1">{{ value }}</p>
            <p class="text-sm text-dark-500">{{ label }}</p>
        </div>
    `
};
</script>
