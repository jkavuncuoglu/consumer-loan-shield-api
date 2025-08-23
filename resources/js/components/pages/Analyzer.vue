<script setup lang="ts">
import { computed, ref } from 'vue';

defineOptions({ name: 'Analyzer' });

// Simple loan calculator state (self-contained)
const loanAmount = ref<number>(18000);
const apr = ref<number>(6.9); // Annual Percentage Rate
const termMonths = ref<number>(48);

const monthlyRate = computed(() => apr.value / 100 / 12);
const monthlyPayment = computed(() => {
    const r = monthlyRate.value;
    const n = termMonths.value;
    const p = loanAmount.value;
    if (r === 0 || n === 0) return p / Math.max(n, 1);
    return (p * r) / (1 - Math.pow(1 + r, -n));
});
const totalPaid = computed(() => monthlyPayment.value * termMonths.value);
const totalInterest = computed(() => totalPaid.value - loanAmount.value);
</script>

<template>
    <section id="analyze" class="bg-[#F8FAFC] py-14 md:py-20 dark:bg-zinc-900">
        <div class="mx-auto grid max-w-7xl grid-cols-1 gap-10 px-4 lg:grid-cols-2 lg:px-8">
            <div>
                <h3 class="text-2xl font-bold text-zinc-900 md:text-3xl dark:text-white">Analyze your loan offer in seconds</h3>
                <p class="mt-2 text-zinc-700 dark:text-zinc-300">
                    Try our quick calculator. See your monthly payment and total interest before you sign.
                </p>

                <form class="mt-6 grid gap-4 sm:grid-cols-2">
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
                        <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">APR (%)</span>
                        <input
                            v-model.number="apr"
                            type="number"
                            min="0"
                            step="0.01"
                            class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                            placeholder="e.g. 6.9"
                        />
                    </label>

                    <label class="block sm:col-span-2">
                        <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Term (months)</span>
                        <input
                            v-model.number="termMonths"
                            type="number"
                            min="1"
                            class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                            placeholder="e.g. 48"
                        />
                    </label>
                </form>
            </div>

            <div class="flex items-center">
                <div class="w-full rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-950">
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Estimated monthly payment</p>
                    <p class="mt-1 text-4xl font-extrabold tracking-tight text-zinc-900 dark:text-zinc-100">${{ monthlyPayment.toFixed(2) }}</p>
                    <div class="mt-6 grid grid-cols-2 gap-4 text-sm">
                        <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-800">
                            <p class="text-zinc-500 dark:text-zinc-400">Total Paid</p>
                            <p class="mt-1 font-semibold text-zinc-900 dark:text-zinc-100">${{ totalPaid.toFixed(2) }}</p>
                        </div>
                        <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-800">
                            <p class="text-zinc-500 dark:text-zinc-400">Total Interest</p>
                            <p class="mt-1 font-semibold text-zinc-900 dark:text-zinc-100">${{ totalInterest.toFixed(2) }}</p>
                        </div>
                    </div>
                    <a
                        href="#cta"
                        class="mt-6 inline-flex w-full items-center justify-center rounded-md bg-emerald-600 px-4 py-2.5 font-medium text-white hover:bg-emerald-700"
                        >Compare real offers</a
                    >
                    <p class="mt-3 text-xs text-zinc-500 dark:text-zinc-500">
                        This tool is for estimates only. <b>Our tools do not run a credit check.</b>*
                    </p>
                </div>
            </div>
        </div>
    </section>
</template>
