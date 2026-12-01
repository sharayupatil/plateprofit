<script setup>
import { computed } from 'vue';
import {
    CategoryScale,
    Chart as ChartJS,
    Filler,
    Legend,
    LineElement,
    LinearScale,
    PointElement,
    Title,
    Tooltip,
} from 'chart.js';
import { Line } from 'vue-chartjs';

ChartJS.register(
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Title,
    Tooltip,
    Legend,
    Filler,
);

const props = defineProps({
    salesTrend: {
        type: Array,
        required: true,
    },
});

const chartData = computed(() => ({
    labels: props.salesTrend.map((item) => item.date),
    datasets: [
        {
            label: 'Revenue',
            data: props.salesTrend.map((item) => item.revenue),
            borderColor: '#2563eb',
            backgroundColor: 'rgba(37, 99, 235, 0.1)',
            fill: true,
            tension: 0.3,
        },
    ],
}));

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            display: false,
        },
    },
    scales: {
        y: {
            beginAtZero: true,
        },
    },
};
</script>

<template>
    <section
        class="mt-8 rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
    >
        <h3 class="text-lg font-semibold text-gray-800">
            Sales Trend
        </h3>

        <p class="mt-1 text-sm text-gray-500">
            Revenue over the selected period.
        </p>

        <div
            v-if="salesTrend.length > 0"
            class="mt-6 h-80"
        >
            <Line
                :data="chartData"
                :options="chartOptions"
            />
        </div>

        <p
            v-else
            class="mt-6 text-sm text-gray-500"
        >
            No sales data is available for this period.
        </p>
    </section>
</template>