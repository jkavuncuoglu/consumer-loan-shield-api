<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import PageLayout from '@/layouts/PageLayout.vue';

// Simple catalog data (can be replaced with API later)
interface TrimOption { id: string; name: string }
interface ModelOption { id: string; name: string; trims: TrimOption[] }
interface MakeOption { id: string; name: string; models: ModelOption[] }

const makes = ref<MakeOption[]>([
  {
    id: 'toyota',
    name: 'Toyota',
    models: [
      { id: 'camry', name: 'Camry', trims: [
        { id: 'le', name: 'LE' },
        { id: 'se', name: 'SE' },
        { id: 'xle', name: 'XLE' },
      ] },
      { id: 'corolla', name: 'Corolla', trims: [
        { id: 'l', name: 'L' },
        { id: 'se', name: 'SE' },
        { id: 'xse', name: 'XSE' },
      ] },
      { id: 'rav4', name: 'RAV4', trims: [
        { id: 'le', name: 'LE' },
        { id: 'xle', name: 'XLE' },
        { id: 'limited', name: 'Limited' },
      ] },
    ],
  },
  {
    id: 'honda',
    name: 'Honda',
    models: [
      { id: 'civic', name: 'Civic', trims: [
        { id: 'lx', name: 'LX' },
        { id: 'sport', name: 'Sport' },
        { id: 'touring', name: 'Touring' },
      ] },
      { id: 'accord', name: 'Accord', trims: [
        { id: 'lx', name: 'LX' },
        { id: 'ex', name: 'EX' },
        { id: 'touring', name: 'Touring' },
      ] },
      { id: 'crv', name: 'CR-V', trims: [
        { id: 'lx', name: 'LX' },
        { id: 'ex', name: 'EX' },
        { id: 'sport', name: 'Sport' },
      ] },
    ],
  },
  {
    id: 'ford',
    name: 'Ford',
    models: [
      { id: 'focus', name: 'Focus', trims: [
        { id: 's', name: 'S' },
        { id: 'se', name: 'SE' },
        { id: 'titanium', name: 'Titanium' },
      ] },
      { id: 'f150', name: 'F-150', trims: [
        { id: 'xl', name: 'XL' },
        { id: 'xlt', name: 'XLT' },
        { id: 'lariat', name: 'Lariat' },
      ] },
      { id: 'escape', name: 'Escape', trims: [
        { id: 's', name: 'S' },
        { id: 'se', name: 'SE' },
        { id: 'titanium', name: 'Titanium' },
      ] },
    ],
  },
]);

const currentYear = new Date().getFullYear();
const years = ref<number[]>(Array.from({ length: 31 }, (_, i) => currentYear - i));
const loanTerms = ref<number[]>([24, 36, 48, 60, 72, 84]);

// Form state
const make = ref<string>('');
const model = ref<string>('');
const year = ref<number | ''>('');
const trim = ref<string>('');

const mileage = ref<number | ''>(''); // optional
const loanAmount = ref<number | ''>('');
const downPayment = ref<number | ''>('');
const apr = ref<number | ''>('');
const loanTerm = ref<number | ''>(''); // select
const monthlyPayment = ref<number | ''>(''); // optional
const tradeInOrNegative = ref<number | ''>('');

const filteredModels = computed<ModelOption[]>(() => {
  const mk = makes.value.find(m => m.id === make.value);
  return mk ? mk.models : [];
});
const filteredTrims = computed<TrimOption[]>(() => {
  const mdl = filteredModels.value.find(m => m.id === model.value);
  return mdl ? mdl.trims : [];
});

watch(make, () => {
  model.value = '';
  trim.value = '';
});
watch(model, () => {
  trim.value = '';
});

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
    <!-- Hero-like header matching Welcome style -->
    <section class="relative overflow-hidden bg-[#FDFDFC] dark:bg-[#0a0a0a]">
      <div class="mx-auto grid max-w-7xl grid-cols-1 items-center gap-10 px-4 py-14 md:grid-cols-2 md:py-20 lg:px-8">
        <div>
          <h1 class="text-4xl font-extrabold leading-tight text-zinc-900 md:text-5xl dark:text-zinc-50">
            Analyze your auto loan
          </h1>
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
          <div class="rounded-2xl border border-zinc-200 bg-gradient-to-b from-zinc-900 to-zinc-800 p-4 text-white shadow-xl dark:border-zinc-800">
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
    <section id="analyze" class="bg-[#F8FAFC] py-14 dark:bg-zinc-900 md:py-20">
      <div class="mx-auto max-w-7xl px-4 lg:px-8">
        <div class="mb-8">
          <h2 class="text-2xl font-bold text-zinc-900 md:text-3xl dark:text-white">Vehicle and Loan Details</h2>
          <p class="mt-2 text-zinc-700 dark:text-zinc-300">Fields marked optional can be left blank.</p>
        </div>

        <form @submit="onSubmit" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
          <!-- Car details -->
          <label class="block">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Car Make</span>
            <select v-model="make" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 outline-none ring-emerald-400 focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100">
              <option value="" disabled>Select make</option>
              <option v-for="m in makes" :key="m.id" :value="m.id">{{ m.name }}</option>
            </select>
          </label>

          <label class="block">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Model</span>
            <select v-model="model" :disabled="!make" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 outline-none ring-emerald-400 focus:ring disabled:cursor-not-allowed disabled:opacity-70 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100">
              <option value="" disabled>Select model</option>
              <option v-for="mdl in filteredModels" :key="mdl.id" :value="mdl.id">{{ mdl.name }}</option>
            </select>
          </label>

          <label class="block">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Year</span>
            <select v-model="year" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 outline-none ring-emerald-400 focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100">
              <option value="" disabled>Select year</option>
              <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
            </select>
          </label>

          <label class="block">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Trim</span>
            <select v-model="trim" :disabled="!model" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 outline-none ring-emerald-400 focus:ring disabled:cursor-not-allowed disabled:opacity-70 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100">
              <option value="" disabled>Select trim</option>
              <option v-for="t in filteredTrims" :key="t.id" :value="t.id">{{ t.name }}</option>
            </select>
          </label>

          <label class="block">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Mileage (optional)</span>
            <input v-model.number="mileage" type="number" min="0" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 outline-none ring-emerald-400 focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" placeholder="e.g. 35000" />
          </label>

          <!-- Loan details -->
          <label class="block">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Loan Amount</span>
            <input v-model.number="loanAmount" type="number" min="0" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 outline-none ring-emerald-400 focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" placeholder="e.g. 18000" />
          </label>

          <label class="block">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Down Payment</span>
            <input v-model.number="downPayment" type="number" min="0" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 outline-none ring-emerald-400 focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" placeholder="e.g. 2000" />
          </label>

          <label class="block">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Interest Rate (APR %)</span>
            <input v-model.number="apr" type="number" min="0" step="0.01" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 outline-none ring-emerald-400 focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" placeholder="e.g. 6.9" />
          </label>

          <label class="block">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Loan Term (months)</span>
            <select v-model.number="loanTerm" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 outline-none ring-emerald-400 focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100">
              <option value="" disabled>Select term</option>
              <option v-for="term in loanTerms" :key="term" :value="term">{{ term }}</option>
            </select>
          </label>

          <label class="block">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Monthly Payment (optional)</span>
            <input v-model.number="monthlyPayment" type="number" min="0" step="0.01" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 outline-none ring-emerald-400 focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" placeholder="If known" />
          </label>

          <label class="block sm:col-span-2">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Trade-In Value or Rolled-In Negative Equity</span>
            <input v-model.number="tradeInOrNegative" type="number" step="0.01" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 outline-none ring-emerald-400 focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100" placeholder="Enter positive (trade-in) or negative (rolled-in) amount" />
          </label>

          <div class="sm:col-span-2 mt-2">
            <button type="submit" class="inline-flex items-center justify-center rounded-md bg-blue-600 px-5 py-3 font-medium text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-400">
              Analyze Now
            </button>
          </div>
        </form>
      </div>
    </section>
  </PageLayout>
</template>

<style scoped>
/* All styling handled with Tailwind classes for consistency */
</style>
