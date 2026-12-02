<script setup>
defineProps({
    topProducts: {
        type: Array,
        required: true,
    },
});

const formatCurrency = (value) => {
    return new Intl.NumberFormat('en-GB', {
        style: 'currency',
        currency: 'GBP',
    }).format(value);
};
</script>

<template>
    <div class="mt-8 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <h3 class="text-lg font-semibold text-gray-800">
            Top 5 Selling Products
        </h3>

        <p class="mt-2 text-sm text-gray-500">
            Your best-selling products for the selected period.
        </p>

        <div v-if="topProducts.length === 0" class="mt-6 text-gray-500">
            No product sales found for this period.
        </div>

        <div v-else class="mt-6 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-gray-600">
                    <tr>
                        <th class="py-3 pr-4">Product</th>
                        <th class="px-4 py-3 text-right">Quantity Sold</th>
                        <th class="py-3 pl-4 text-right">Revenue</th>
                    </tr>
                </thead>

                <tbody>
                    <tr
                        v-for="product in topProducts"
                        :key="product.name"
                        class="border-b border-gray-100 last:border-0"
                    >
                        <td class="py-3 pr-4 font-medium text-gray-800">
                            {{ product.name }}
                        </td>

                        <td class="px-4 py-3 text-right text-gray-600">
                            {{ product.quantitySold }}
                        </td>

                        <td class="py-3 pl-4 text-right text-gray-600">
                            {{ formatCurrency(product.revenue) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>