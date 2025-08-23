<script setup lang="ts">
import PageLayout from '@/layouts/PageLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';

const name = ref('');
const email = ref('');
const agree = ref(false);
const submitting = ref(false);
const status = ref<'idle' | 'success' | 'error'>('idle');

const canSubmit = () => !!name.value.trim() && !!email.value.trim() && agree.value && !submitting.value;

async function onSubmit() {
    submitting.value = true;
    try {
        // Placeholder: simulate submission. Replace with real request if desired.
        await new Promise((r) => setTimeout(r, 400));
        status.value = 'success';
        name.value = '';
        email.value = '';
        agree.value = false;
    } catch (e) {
        status.value = 'error';
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <PageLayout>
        <Head title="Consumer Loan Shield – Newsletter" />

        <div class="bg-white text-gray-800">
            <!-- Hero Section -->
            <section class="bg-emerald-50">
                <div class="mx-auto grid max-w-7xl grid-cols-1 items-center gap-8 px-6 py-16 md:grid-cols-2">
                    <!-- Left: Headline & form -->
                    <div>
                        <h1 class="text-4xl leading-tight font-extrabold text-gray-900">
                            Get monthly tips <span class="text-emerald-600">and more</span>
                        </h1>
                        <p class="mt-4 text-lg text-gray-600 mb-6">
                            Sign up for our newsletter to get the latest articles and insights that protect your financial future.
                        </p>

                        <a
                            href="#form"
                            class="rounded-lg bg-emerald-600 px-6 py-3 font-semibold text-white shadow transition duration-200 hover:bg-emerald-700"
                        >
                            FILL OUT THE FORM
                        </a>



                    </div>

                    <!-- Right: Hero Image -->
                    <div class="flex justify-center">
                        <img src="https://via.placeholder.com/400x400" alt="Happy users" class="rounded-xl shadow-lg" />
                    </div>
                </div>
            </section>

            <!-- Steps Section -->
            <section class="mx-auto max-w-5xl px-6 py-12">
                <h2 class="mb-6 text-2xl font-bold text-gray-800">Show the next steps</h2>
                <div class="space-y-4">
                    <div class="flex items-start">
                        <span class="mr-4 flex h-8 w-8 items-center justify-center rounded-full bg-emerald-600 font-bold text-white">1</span>
                        <p class="text-gray-700"><strong>Fill out the form</strong></p>
                    </div>
                    <div class="flex items-start">
                        <span class="mr-4 flex h-8 w-8 items-center justify-center rounded-full bg-emerald-600 font-bold text-white">2</span>
                        <p class="text-gray-700">Get the latest articles and tips</p>
                    </div>
                </div>
            </section>

            <!-- Value Proposition Section -->
            <section class="bg-emerald-50 py-16">
                <div class="mx-auto max-w-6xl px-6 text-center">
                    <h2 class="mb-10 text-2xl font-bold text-gray-800">Your Value Proposition</h2>
                    <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 md:grid-cols-4">
                        <div class="p-6">
                            <div class="mb-4 text-4xl text-emerald-600">💡</div>
                            <p class="font-semibold">First benefit</p>
                        </div>
                        <div class="p-6">
                            <div class="mb-4 text-4xl text-emerald-600">📅</div>
                            <p class="font-semibold">Second benefit</p>
                        </div>
                        <div class="p-6">
                            <div class="mb-4 text-4xl text-emerald-600">📊</div>
                            <p class="font-semibold">Third benefit</p>
                        </div>
                        <div class="p-6">
                            <div class="mb-4 text-4xl text-emerald-600">📘</div>
                            <p class="font-semibold">Fourth benefit</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Bottom CTA -->
            <section class="bg-gray-100 py-8">
                <div class="mx-auto flex max-w-6xl flex-col items-center justify-between px-6 md:flex-row">
                    <p class="mb-4 text-lg font-medium text-gray-800 md:mb-0">
                        Sign up for <span class="font-bold text-emerald-600">free</span> and get the latest news
                    </p>

                    <!-- Form Box -->
                    <div id="form" class="mt-8 max-w-md rounded-xl bg-white p-6 shadow-lg">
                        <h2 class="mb-4 text-lg font-semibold text-gray-800">Fill out the form now</h2>
                        <!-- Success / Error messages -->
                        <div v-if="status === 'success'" class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">
                            Thanks for subscribing! Please check your inbox to confirm.
                        </div>
                        <div v-else-if="status === 'error'" class="mt-6 rounded-lg border border-red-200 bg-red-50 p-4 text-red-800">
                            Something went wrong. Please try again.
                        </div>

                        <form class="space-y-4" @submit.prevent="onSubmit">
                            <input
                                v-model="name"
                                type="text"
                                placeholder="Full name"
                                class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500"
                                required
                            />
                            <input
                                v-model="email"
                                type="email"
                                placeholder="Email"
                                class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500"
                                required
                            />
                            <label class="flex items-center text-sm text-gray-600">
                                <input
                                    v-model="agree"
                                    type="checkbox"
                                    class="mr-2 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500"
                                />
                                I agree to receive information from Consumer Loan Shield
                            </label>
                            <button
                                type="submit"
                                :disabled="!canSubmit()"
                                class="w-full rounded-lg bg-emerald-600 px-6 py-3 font-semibold text-white shadow transition duration-200 hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {{ submitting ? 'SENDING…' : 'SEND NOW' }}
                            </button>
                        </form>
                    </div>
                </div>
            </section>
        </div>
    </PageLayout>
</template>
