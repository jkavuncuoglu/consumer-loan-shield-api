<script setup lang="ts">
import { computed, ref } from 'vue';

type TabKey = 'repayment' | 'consolidation' | 'maintenance';
const tab = ref<TabKey>('repayment');

// Repayment calculator
const amount = ref<number>(15000);
const apr = ref<number>(8.5);
const months = ref<number>(36);
const repayMonthly = computed(() => {
  const r = apr.value / 100 / 12;
  if (!months.value) return 0;
  if (r === 0) return amount.value / months.value;
  return (amount.value * r) / (1 - Math.pow(1 + r, -months.value));
});
const repayTotal = computed(() => repayMonthly.value * months.value);
const repayInterest = computed(() => repayTotal.value - amount.value);

// Debt consolidation estimator (simple weighted average APR and payment)
const debts = ref<Array<{ balance: number; apr: number }>>([
  { balance: 3000, apr: 19.9 },
  { balance: 1500, apr: 23.5 },
  { balance: 2500, apr: 16.0 },
]);
const consolidateMonths = ref<number>(24);
const newApr = ref<number>(9.5);
const totalDebt = computed(() => debts.value.reduce((s, d) => s + (d.balance || 0), 0));
const currentMonthly = computed(() => debts.value.reduce((s, d) => {
  const r = (d.apr || 0) / 100 / 12;
  const m = consolidateMonths.value || 1;
  if (r === 0) return s + (d.balance || 0) / m;
  return s + ((d.balance || 0) * r) / (1 - Math.pow(1 + r, -m));
}, 0));
const consolidatedMonthly = computed(() => {
  const r = newApr.value / 100 / 12;
  const m = consolidateMonths.value || 1;
  if (r === 0) return totalDebt.value / m;
  return (totalDebt.value * r) / (1 - Math.pow(1 + r, -m));
});
const monthlySavings = computed(() => Math.max(0, currentMonthly.value - consolidatedMonthly.value));

// Maintenance cost estimator (simple rule-of-thumb)
const purchasePrice = ref<number>(20000);
const years = ref<number>(5);
const annualMaintenancePct = ref<number>(2.5); // percent of price per year
const annualInsurance = ref<number>(1200);
const annualMisc = ref<number>(400);
const totalMaintenance = computed(() => {
  const maint = (purchasePrice.value * (annualMaintenancePct.value / 100)) * years.value;
  const ins = annualInsurance.value * years.value;
  const misc = annualMisc.value * years.value;
  return maint + ins + misc;
});
</script>

<template>
  <section id="calculators" class="py-14 md:py-20 dark:bg-zinc-950">
    <div class="mx-auto max-w-7xl px-4 lg:px-8">
      <h2 class="text-2xl font-bold text-zinc-900 md:text-3xl dark:text-zinc-50">Financial Calculators</h2>

      <div class="mt-6 flex flex-wrap gap-2">
        <button @click="tab='repayment'" :class="['rounded-md px-4 py-2 text-sm', tab==='repayment' ? 'text-white' : 'text-zinc-700 dark:text-zinc-300']" :style="tab==='repayment' ? 'background-color:#007a55;' : ''">Loan repayment</button>
        <button @click="tab='consolidation'" :class="['rounded-md px-4 py-2 text-sm', tab==='consolidation' ? 'text-white' : 'text-zinc-700 dark:text-zinc-300']" :style="tab==='consolidation' ? 'background-color:#007a55;' : ''">Debt consolidation</button>
        <button @click="tab='maintenance'" :class="['rounded-md px-4 py-2 text-sm', tab==='maintenance' ? 'text-white' : 'text-zinc-700 dark:text-zinc-300']" :style="tab==='maintenance' ? 'background-color:#007a55;' : ''">Maintenance costs</button>
      </div>

      <div class="mt-8 grid gap-8 md:grid-cols-2">
        <!-- Left side inputs -->
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
          <div v-if="tab==='repayment'" class="grid gap-4">
            <label>
              <span class="mb-1 block text-sm">Loan amount ($)</span>
              <input v-model.number="amount" type="number" min="0" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-[#50C878] outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" />
            </label>
            <label>
              <span class="mb-1 block text-sm">APR (%)</span>
              <input v-model.number="apr" type="number" min="0" step="0.01" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-[#50C878] outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" />
            </label>
            <label>
              <span class="mb-1 block text-sm">Term (months)</span>
              <input v-model.number="months" type="number" min="1" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-[#50C878] outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" />
            </label>
          </div>

          <div v-else-if="tab==='consolidation'" class="grid gap-4">
            <div v-for="(d,i) in debts" :key="i" class="grid grid-cols-2 gap-3">
              <label>
                <span class="mb-1 block text-xs">Balance ($)</span>
                <input v-model.number="d.balance" type="number" min="0" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-[#50C878] outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" />
              </label>
              <label>
                <span class="mb-1 block text-xs">APR (%)</span>
                <input v-model.number="d.apr" type="number" min="0" step="0.1" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-[#50C878] outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" />
              </label>
            </div>
            <label>
              <span class="mb-1 block text-sm">New loan APR (%)</span>
              <input v-model.number="newApr" type="number" min="0" step="0.1" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-[#50C878] outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" />
            </label>
            <label>
              <span class="mb-1 block text-sm">Term (months)</span>
              <input v-model.number="consolidateMonths" type="number" min="1" step="1" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-[#50C878] outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" />
            </label>
          </div>

          <div v-else class="grid gap-4">
            <label>
              <span class="mb-1 block text-sm">Purchase price ($)</span>
              <input v-model.number="purchasePrice" type="number" min="0" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-[#50C878] outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" />
            </label>
            <div class="grid grid-cols-3 gap-3">
              <label>
                <span class="mb-1 block text-sm">Years</span>
                <input v-model.number="years" type="number" min="1" step="1" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-[#50C878] outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" />
              </label>
              <label>
                <span class="mb-1 block text-sm">Maint. %/yr</span>
                <input v-model.number="annualMaintenancePct" type="number" min="0" step="0.1" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-[#50C878] outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" />
              </label>
              <label>
                <span class="mb-1 block text-sm">Insurance/yr ($)</span>
                <input v-model.number="annualInsurance" type="number" min="0" step="1" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-[#50C878] outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" />
              </label>
            </div>
            <label>
              <span class="mb-1 block text-sm">Misc/yr ($)</span>
              <input v-model.number="annualMisc" type="number" min="0" step="1" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-[#50C878] outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" />
            </label>
          </div>
        </div>

        <!-- Right side results -->
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
          <div v-if="tab==='repayment'">
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Estimated monthly payment</p>
            <p class="mt-1 text-4xl font-extrabold tracking-tight text-zinc-900 dark:text-zinc-100">${{ repayMonthly.toFixed(2) }}</p>
            <div class="mt-6 grid grid-cols-2 gap-4 text-sm">
              <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-800">
                <p class="text-zinc-500 dark:text-zinc-400">Total Paid</p>
                <p class="mt-1 font-semibold text-zinc-900 dark:text-zinc-100">${{ repayTotal.toFixed(2) }}</p>
              </div>
              <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-800">
                <p class="text-zinc-500 dark:text-zinc-400">Total Interest</p>
                <p class="mt-1 font-semibold text-zinc-900 dark:text-zinc-100">${{ repayInterest.toFixed(2) }}</p>
              </div>
            </div>
          </div>

          <div v-else-if="tab==='consolidation'">
            <div class="grid grid-cols-2 gap-4">
              <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-800">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Current monthly</p>
                <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-zinc-100">${{ currentMonthly.toFixed(2) }}</p>
              </div>
              <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-800">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Consolidated monthly</p>
                <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-zinc-100">${{ consolidatedMonthly.toFixed(2) }}</p>
              </div>
            </div>
            <p class="mt-4 text-sm text-zinc-600 dark:text-zinc-300">Potential monthly savings</p>
            <p class="text-3xl font-extrabold text-emerald-600">${{ monthlySavings.toFixed(2) }}</p>
          </div>

          <div v-else>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Estimated total over {{ years }} years</p>
            <p class="mt-1 text-3xl font-bold text-zinc-900 dark:text-zinc-100">${{ totalMaintenance.toFixed(2) }}</p>
            <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">Includes maintenance ({{ annualMaintenancePct }}%/yr), insurance, and misc.</p>
          </div>

          <a href="#compare" class="mt-6 inline-flex w-full items-center justify-center rounded-md px-4 py-2.5 font-medium text-white bg-emerald-700 hover:bg-emerald-600">Compare loan options</a>
        </div>
      </div>
    </div>
  </section>
</template>
