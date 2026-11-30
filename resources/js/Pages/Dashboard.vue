<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '../Layouts/AppLayout.vue';

const props = defineProps({
    analytics: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
});

const startDate = ref(props.filters.startDate);
const endDate = ref(props.filters.endDate);

const selectPeriod = (period) => {
    router.get(
        '/dashboard',
        { period },
        {
            preserveState: true,
            preserveScroll: true,
        },
    );
};

const applyCustomRange = () => {
    router.get(
        '/dashboard',
        {
            period: 'custom',
            start_date: startDate.value,
            end_date: endDate.value,
        },
        {
            preserveState: true,
            preserveScroll: true,
        },
    );
};
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout>

        <section>
            <h1 class="text-3xl font-bold text-gray-900">
                Restaurant Analytics Dashboard
            </h1>

            <p class="mt-3 text-gray-600">
                Welcome to PlateProfit.
            </p>

            <p class="mt-2 text-gray-600">
                Import your restaurant POS data and turn it into
                useful sales and profitability insights.
            </p>
        </section>

        <section class="mt-10">
            <h2 class="text-xl font-semibold text-gray-800">
                Sales Overview
            </h2>

            <div class="mt-4 flex flex-wrap gap-3">
                <button
                    type="button"
                    class="rounded-lg px-4 py-2 text-sm font-medium transition"
                    :class="
                        filters.period === 'today'
                            ? 'bg-blue-600 text-white'
                            : 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50'
                    "
                    @click="selectPeriod('today')"
                >
                    Today
                </button>

                <button
                    type="button"
                    class="rounded-lg px-4 py-2 text-sm font-medium transition"
                    :class="
                        filters.period === '7_days'
                            ? 'bg-blue-600 text-white'
                            : 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50'
                    "
                    @click="selectPeriod('7_days')"
                >
                    Last 7 Days
                </button>

                <button
                    type="button"
                    class="rounded-lg px-4 py-2 text-sm font-medium transition"
                    :class="
                        filters.period === '30_days'
                            ? 'bg-blue-600 text-white'
                            : 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50'
                    "
                    @click="selectPeriod('30_days')"
                >
                    Last 30 Days
                </button>
            </div>

            <div class="mt-4 flex flex-wrap items-end gap-4">
                <div>
                    <label
                        for="start-date"
                        class="block text-sm font-medium text-gray-700"
                    >
                        Start Date
                    </label>

                    <input
                        id="start-date"
                        v-model="startDate"
                        type="date"
                        class="mt-1 rounded-lg border border-gray-300 px-3 py-2"
                    />
                </div>

                <div>
                    <label
                        for="end-date"
                        class="block text-sm font-medium text-gray-700"
                    >
                        End Date
                    </label>

                    <input
                        id="end-date"
                        v-model="endDate"
                        type="date"
                        class="mt-1 rounded-lg border border-gray-300 px-3 py-2"
                    />
                </div>

                <button
                    type="button"
                    class="rounded-lg bg-gray-800 px-4 py-2 font-medium text-white transition hover:bg-gray-900"
                    @click="applyCustomRange"
                >
                    Apply Custom
                </button>
            </div>

            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">

                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">
                        Total Sales
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        £{{ analytics.totalSales }}
                    </p>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">
                        Total Orders
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ analytics.totalOrders }}
                    </p>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">
                        Average Order Value
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        £{{ analytics.averageOrderValue }}
                    </p>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">
                        Unique Customers
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ analytics.uniqueCustomers }}
                    </p>
                </div>

            </div>
        </section>

        <section
            class="mt-10 rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
        >
            <h2 class="text-xl font-semibold text-gray-800">
                POS Imports
            </h2>

            <p class="mt-2 text-gray-600">
                View your previous POS imports or upload new
                restaurant sales data.
            </p>

            <div class="mt-6 flex flex-wrap gap-4">

                <Link
                    href="/pos-imports"
                    class="rounded-lg bg-blue-600 px-5 py-2.5 font-semibold text-white transition hover:bg-blue-700"
                >
                    View POS Imports
                </Link>

                <Link
                    href="/pos-imports/create"
                    class="rounded-lg bg-green-600 px-5 py-2.5 font-semibold text-white transition hover:bg-green-700"
                >
                    Import New POS File
                </Link>

            </div>

        </section>

    </AppLayout>
</template>