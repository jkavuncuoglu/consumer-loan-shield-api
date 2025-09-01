<script setup lang="ts">
import { computed, ref } from 'vue';

type LoanType = 'Personal' | 'Auto' | 'Student' | 'Home Improvement' | 'Debt Consolidation';

interface Offer {
  id: number;
  lender: string;
  type: LoanType;
  apr: number; // annual percent rate
  termMonths: number;
  minCredit: number;
}

const loanAmount = ref<number>(10000);
const creditScore = ref<number>(700);
const term = ref<number>(36);

// Filters
const maxRate = ref<number | null>(null);
const typeFilter = ref<LoanType | 'All'>('All');
const lenderSearch = ref<string>('');

const mockOffers = ref<Offer[]>([
  { id: 1, lender: 'Green Capital', type: 'Personal', apr: 7.9, termMonths: 36, minCredit: 680 },
  { id: 2, lender: 'EverLend', type: 'Debt Consolidation', apr: 9.2, termMonths: 48, minCredit: 660 },
  { id: 3, lender: 'AutoSure Bank', type: 'Auto', apr: 6.5, termMonths: 60, minCredit: 640 },
  { id: 4, lender: 'Clarity Finance', type: 'Home Improvement', apr: 8.4, termMonths: 24, minCredit: 700 },
  { id: 5, lender: 'LearnFund', type: 'Student', apr: 5.9, termMonths: 120, minCredit: 720 },
]);

const filteredOffers = computed(() => {
  return mockOffers.value
    .filter(o => creditScore.value >= o.minCredit)
    .filter(o => (maxRate.value == null ? true : o.apr <= maxRate.value))
    .filter(o => (typeFilter.value === 'All' ? true : o.type === typeFilter.value))
    .filter(o => (lenderSearch.value ? o.lender.toLowerCase().includes(lenderSearch.value.toLowerCase()) : true))
    .sort((a, b) => a.apr - b.apr);
});

function monthlyPayment(amount: number, apr: number, months: number) {
  const r = apr / 100 / 12;
  if (!months) return 0;
  if (r === 0) return amount / months;
  return (amount * r) / (1 - Math.pow(1 + r, -months));
}
</script>

<template>
  <section id="compare" class="bg-white py-14 md:py-20 dark:bg-[#1A1A1A]">
    <div class="mx-auto max-w-7xl px-4 lg:px-8">
      <div class="mb-8 flex items-end justify-between gap-4">
        <div>
          <h2 class="text-2xl font-bold text-zinc-900 md:text-3xl dark:text-zinc-50">Interactive Loan Comparison</h2>
          <p class="mt-2 text-zinc-700 dark:text-zinc-300">Enter your details to see tailored recommendations and filter by what matters to you.</p>
        </div>
        <a href="#calculators" class="hidden rounded-md px-4 py-2 text-sm font-medium text-white md:inline-flex bg-emerald-700 hover:bg-emerald-600">Try calculators</a>
      </div>

      <div class="grid gap-8 md:grid-cols-3">
        <!-- Inputs -->
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
          <div class="grid gap-4">
            <label class="block">
              <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Loan amount ($)</span>
              <input v-model.number="loanAmount" type="number" min="0" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-[#50C878] outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" />
            </label>

            <label class="block">
              <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Credit score</span>
              <input v-model.number="creditScore" type="number" min="300" max="850" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-[#50C878] outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" />
            </label>

            <label class="block">
              <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Desired term (months)</span>
              <input v-model.number="term" type="number" min="6" step="6" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-[#50C878] outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" />
            </label>

            <div class="rounded-md bg-[#F4F4F4] p-3 text-xs text-zinc-700 dark:bg-zinc-900 dark:text-zinc-300">
              We never run a credit check. Results are estimates to help you compare responsibly.
            </div>
          </div>
        </div>

        <!-- Filters -->
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
          <div class="grid gap-4">
            <label class="block">
              <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Max interest rate (APR %)</span>
              <input v-model.number="maxRate" type="number" min="0" step="0.1" placeholder="e.g. 9.0" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-[#50C878] outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" />
            </label>

            <label class="block">
              <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Loan type</span>
              <select v-model="typeFilter" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-[#50C878] outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100">
                <option>All</option>
                <option>Personal</option>
                <option>Auto</option>
                <option>Student</option>
                <option>Home Improvement</option>
                <option>Debt Consolidation</option>
              </select>
            </label>

            <label class="block">
              <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Lender name</span>
              <input v-model.trim="lenderSearch" type="text" placeholder="Search" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-[#50C878] outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" />
            </label>
          </div>
        </div>

        <!-- Results -->
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
          <p class="mb-3 text-sm text-zinc-500 dark:text-zinc-400">{{ filteredOffers.length }} result(s) for your profile</p>
          <div class="flex flex-col gap-3">
            <div v-for="o in filteredOffers" :key="o.id" class="flex items-center justify-between rounded-lg border border-zinc-200 p-4 dark:border-zinc-800">
              <div>
                <p class="font-semibold text-zinc-900 dark:text-zinc-100">{{ o.lender }}</p>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ o.type }} • {{ o.termMonths }} mo</p>
              </div>
              <div class="text-right">
                <p class="text-xl font-bold text-zinc-900 dark:text-zinc-50">{{ o.apr.toFixed(2) }}%</p>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">~ ${{ monthlyPayment(loanAmount, o.apr, Math.min(term, o.termMonths)).toFixed(0) }}/mo</p>
              </div>
            </div>
            <div v-if="filteredOffers.length === 0" class="rounded-md bg-zinc-50 p-4 text-sm text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300">No offers match your filters.</div>
          </div>
          <a href="#cta" class="mt-5 inline-flex w-full items-center justify-center rounded-md px-4 py-2 font-medium text-white bg-emerald-700 hover:bg-emerald-600">Compare loans now</a>
        </div>
      </div>
    </div>
  </section>
</template>
