<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    restaurant_name: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Create account" />

    <main class="flex min-h-screen items-center justify-center bg-gray-50 px-4 py-10">
        <div class="w-full max-w-md">
            <div class="mb-8 text-center">
                <h1 class="text-3xl font-bold text-blue-600">
                    PlateProfit
                </h1>

                <p class="mt-2 text-gray-600">
                    Restaurant analytics made simple.
                </p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-8 shadow-sm">
                <h2 class="text-xl font-semibold text-gray-900">
                    Create your account
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Register your restaurant to get started.
                </p>

                <form class="mt-6 space-y-5" @submit.prevent="submit">
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700">
                            Your Name
                        </label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            autocomplete="name"
                            required
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2"
                        />
                        <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700">
                            Email
                        </label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            autocomplete="email"
                            required
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2"
                        />
                        <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div>
                        <label for="restaurant" class="block text-sm font-medium text-gray-700">
                            Restaurant Name
                        </label>
                        <input
                            id="restaurant"
                            v-model="form.restaurant_name"
                            type="text"
                            required
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2"
                        />
                        <p v-if="form.errors.restaurant_name" class="mt-1 text-sm text-red-600">
                            {{ form.errors.restaurant_name }}
                        </p>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700">
                            Password
                        </label>
                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            autocomplete="new-password"
                            required
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2"
                        />
                        <p v-if="form.errors.password" class="mt-1 text-sm text-red-600">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-gray-700">
                            Confirm Password
                        </label>
                        <input
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            required
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2"
                        />
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full rounded-lg bg-blue-600 px-4 py-2.5 font-semibold text-white transition hover:bg-blue-700 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Creating account...' : 'Create Account' }}
                    </button>
                </form>

                <p class="mt-6 text-center text-sm text-gray-600">
                    Already have an account?

                    <Link href="/login" class="font-semibold text-blue-600 hover:text-blue-700">
                        Sign in
                    </Link>
                </p>
            </div>
        </div>
    </main>
</template>