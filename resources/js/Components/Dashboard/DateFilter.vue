<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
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
    
    <div class="mt-4 flex flex-wrap gap-3">
        <button
            type="button"
            class="rounded-lg px-4 py-2 text-sm font-medium transition"
            :class="
                props.filters.period === 'today'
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
                props.filters.period === '7_days'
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
                props.filters.period === '30_days'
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
    
</template>           