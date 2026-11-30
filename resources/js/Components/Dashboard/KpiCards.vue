<script setup>
defineProps({
    analytics: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
        <div
            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
        >
            <p class="text-sm font-medium text-gray-500">
                Total Sales
            </p>

            <p class="mt-2 text-3xl font-bold text-gray-900">
                £{{ analytics.totalSales }}
            </p>
        </div>

        <div
            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
        >
            <p class="text-sm font-medium text-gray-500">
                Total Orders
            </p>

            <p class="mt-2 text-3xl font-bold text-gray-900">
                {{ analytics.totalOrders }}
            </p>
        </div>

        <div
            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
        >
            <p class="text-sm font-medium text-gray-500">
                Average Order Value
            </p>

            <p class="mt-2 text-3xl font-bold text-gray-900">
                £{{ analytics.averageOrderValue }}
            </p>
        </div>

        <div
            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
        >
            <p class="text-sm font-medium text-gray-500">
                Unique Customers
            </p>

            <p class="mt-2 text-3xl font-bold text-gray-900">
                {{ analytics.uniqueCustomers }}
            </p>
        </div>
    </div>
</template>