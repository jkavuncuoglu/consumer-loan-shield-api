<script setup lang="ts">
import PageLayout from '@/layouts/PageLayout.vue';
import VehicleSelector from '@/pages/website/components/VehicleSelector.vue';
import { ref } from 'vue';

const loanTerms = ref<number[]>([24, 36, 48, 60, 72, 84]);

// Form state
const make = ref<number | ''>('');
const model = ref<number | ''>('');
const year = ref<number | ''>('');
const trim = ref<number | ''>('');

const mileage = ref<number | ''>(''); // optional
const loanAmount = ref<number | ''>('');
const downPayment = ref<number | ''>('');
const apr = ref<number | ''>('');
const loanTerm = ref<number | ''>(''); // select
const monthlyPayment = ref<number | ''>(''); // optional
const tradeInOrNegative = ref<number | ''>('');

function onSubmit(e: Event) {
    e.preventDefault();
    // For now, just log the payload; could be replaced with navigation or API call.
    const payload = {
        make: make.value,
        model: model.value,
        year: year.value,
        trim: trim.value,
        mileage: mileage.value || null,
        loanAmount: loanAmount.value,
        downPayment: downPayment.value,
        apr: apr.value,
        loanTerm: loanTerm.value,
        monthlyPayment: monthlyPayment.value || null,
        tradeInOrNegative: tradeInOrNegative.value || 0,
    };

    console.log('Analyze submit:', payload);
}
</script>

<template>
    <PageLayout>
        <div class="mx-auto items-center">
            <!-- Hero-like header matching Welcome style -->
            <section class="relative overflow-hidden bg-[#FDFDFC] dark:bg-[#0a0a0a]">
                <div class="mx-auto grid max-w-7xl grid-cols-1 items-center gap-10 px-4 py-14 md:grid-cols-2 md:py-20 lg:px-8">
                    <div>
                        <h1 class="text-4xl leading-tight font-extrabold text-zinc-900 md:text-5xl dark:text-zinc-50">Analyze your auto loan</h1>
                        <p class="mt-4 text-lg leading-relaxed text-zinc-700 dark:text-zinc-300">
                            Enter your vehicle details and loan terms to estimate payments and understand your options before you sign.
                        </p>
                        <ul class="mt-6 grid grid-cols-1 gap-3 text-sm text-zinc-600 sm:grid-cols-3 dark:text-zinc-400">
                            <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>No credit checks</li>
                            <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>Bank‑level security</li>
                            <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>Free to get started</li>
                        </ul>
                    </div>
                    <!-- Decorative card on the right, mirroring Welcome style -->
                    <div class="mx-auto w-full max-w-md">
                        <div
                            class="rounded-2xl border border-zinc-200 bg-gradient-to-b from-zinc-900 to-zinc-800 p-4 text-white shadow-xl dark:border-zinc-800"
                        >
                            <div class="rounded-xl bg-zinc-900/40 p-4">
                                <div class="mb-3 flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-white/10">
                                            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.7">
                                                <path d="M12 3l7 3v5c0 5-3.5 9-7 10-3.5-1-7-5-7-10V6l7-3z" />
                                            </svg>
                                        </span>
                                        <span class="text-sm text-zinc-300">Analyzer</span>
                                    </div>
                                </div>
                                <p class="text-lg font-semibold">Ready when you are</p>
                                <div class="mt-4 grid grid-cols-2 gap-3">
                                    <div class="rounded-lg bg-white/5 p-3">
                                        <p class="text-xs text-zinc-400">Average APR</p>
                                        <p class="mt-1 text-2xl font-semibold">6.9%</p>
                                    </div>
                                    <div class="rounded-lg bg-white/5 p-3">
                                        <p class="text-xs text-zinc-400">Popular Term</p>
                                        <p class="mt-1 text-2xl font-semibold">60 mo</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Analyze form section -->
            <section id="analyze" class="bg-[#F8FAFC] py-14 md:py-20 dark:bg-zinc-900">
                <div class="mx-auto max-w-7xl px-4 lg:px-8">
                    <div class="mb-8">
                        <h2 class="text-2xl font-bold text-zinc-900 md:text-3xl dark:text-white">Vehicle and Loan Details</h2>
                        <p class="mt-2 text-zinc-700 dark:text-zinc-300">Fields marked optional can be left blank.</p>
                    </div>

                    <form @submit="onSubmit" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <!-- Vehicle selection (Year -> Make -> Model -> Trim) -->
                        <VehicleSelector
                            v-model:modelValueYear="year"
                            v-model:modelValueMake="make"
                            v-model:modelValueModel="model"
                            v-model:modelValueTrim="trim"
                        />

                        <label class="block">
                            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Mileage (optional)</span>
                            <input
                                v-model.number="mileage"
                                type="number"
                                min="0"
                                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                                placeholder="e.g. 35000"
                            />
                        </label>

                        <!-- Loan details -->
                        <label class="block">
                            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Loan Amount</span>
                            <input
                                v-model.number="loanAmount"
                                type="number"
                                min="0"
                                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                                placeholder="e.g. 18000"
                            />
                        </label>

                        <label class="block">
                            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Down Payment</span>
                            <input
                                v-model.number="downPayment"
                                type="number"
                                min="0"
                                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                                placeholder="e.g. 2000"
                            />
                        </label>

                        <label class="block">
                            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Interest Rate (APR %)</span>
                            <input
                                v-model.number="apr"
                                type="number"
                                min="0"
                                step="0.01"
                                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                                placeholder="e.g. 6.9"
                            />
                        </label>

                        <label class="block">
                            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Loan Term (months)</span>
                            <select
                                v-model.number="loanTerm"
                                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                            >
                                <option value="" disabled>Select term</option>
                                <option v-for="term in loanTerms" :key="term" :value="term">{{ term }}</option>
                            </select>
                        </label>

                        <label class="block">
                            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Monthly Payment (optional)</span>
                            <input
                                v-model.number="monthlyPayment"
                                type="number"
                                min="0"
                                step="0.01"
                                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                                placeholder="If known"
                            />
                        </label>

                        <label class="block sm:col-span-2">
                            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Trade-In Value or Rolled-In Negative Equity</span>
                            <input
                                v-model.number="tradeInOrNegative"
                                type="number"
                                step="0.01"
                                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                                placeholder="Enter positive (trade-in) or negative (rolled-in) amount"
                            />
                        </label>

                        <div class="mt-2 sm:col-span-2">
                            <button
                                type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-emerald-600 px-5 py-3 font-medium text-white shadow-sm transition hover:bg-emerald-700 focus:ring-2 focus:ring-emerald-400 focus:outline-none"
                            >
                                Analyze Now
                            </button>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </PageLayout>
</template>

<style scoped>
/* All styling handled with Tailwind classes for consistency */
</style>
