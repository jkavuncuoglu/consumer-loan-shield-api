<script setup lang="ts">
import PageLayout from '@/layouts/PageLayout.vue';
import { computed, ref } from 'vue';

// Multi-step state (mirror car loan layout)
const currentStep = ref<1 | 2>(1);
const analysisTriggered = ref(false);

// Legal acceptance state
const acceptedTerms = ref(false);
const acceptedDisclaimer = ref(false);
const showTermsModal = ref(false);
const showDisclaimerModal = ref(false);

// Basic inputs for a housing loan calculator
const homePrice = ref<number | ''>('');
const downPayment = ref<number | ''>('');
const loanAmount = computed<number>(() => {
  const price = Number(homePrice.value || 0);
  const down = Number(downPayment.value || 0);
  const result = Math.max(0, price - down);
  return isFinite(result) ? result : 0;
});

const annualRate = ref<number | ''>(''); // APR percentage
const termYears = ref<number | ''>('');

// Optional monthly extras
const propertyTaxAnnual = ref<number | ''>('');
const insuranceAnnual = ref<number | ''>('');
const hoaMonthly = ref<number | ''>('');
const pmiMonthly = ref<number | ''>('');

// Helpers
function toNumber(val: number | '' | null | undefined): number {
  if (val === '' || val === null || val === undefined) return 0;
  const n = Number(val);
  return isFinite(n) ? n : 0;
}

function calcMonthlyPayment(principal: number, aprPercent: number, years: number): number {
  const n = years * 12;
  if (principal <= 0 || aprPercent < 0 || years <= 0) return 0;
  const r = aprPercent / 100 / 12; // monthly rate
  if (r === 0) return principal / n;
  return (principal * r) / (1 - Math.pow(1 + r, -n));
}

const principal = computed(() => loanAmount.value);

const monthlyPrincipalInterest = computed<number>(() => {
  return calcMonthlyPayment(principal.value, toNumber(annualRate.value), toNumber(termYears.value));
});

const monthlyTaxes = computed<number>(() => toNumber(propertyTaxAnnual.value) / 12);
const monthlyInsurance = computed<number>(() => toNumber(insuranceAnnual.value) / 12);
const monthlyHoa = computed<number>(() => toNumber(hoaMonthly.value));
const monthlyPmi = computed<number>(() => toNumber(pmiMonthly.value));

const monthlyTotal = computed<number>(() => {
  return (
    monthlyPrincipalInterest.value + monthlyTaxes.value + monthlyInsurance.value + monthlyHoa.value + monthlyPmi.value
  );
});

const totalPaidOverLoan = computed<number>(() => monthlyPrincipalInterest.value * toNumber(termYears.value) * 12);
const totalInterest = computed<number>(() => Math.max(0, totalPaidOverLoan.value - principal.value));

// Simple validation to proceed to Step 2
const canProceedStep1 = computed(() => principal.value > 0 && toNumber(annualRate.value) >= 0 && toNumber(termYears.value) > 0);

function resetAll() {
  homePrice.value = '';
  downPayment.value = '';
  annualRate.value = '';
  termYears.value = '';
  propertyTaxAnnual.value = '';
  insuranceAnnual.value = '';
  hoaMonthly.value = '';
  pmiMonthly.value = '';
  acceptedTerms.value = false;
  acceptedDisclaimer.value = false;
  showTermsModal.value = false;
  showDisclaimerModal.value = false;
  currentStep.value = 1;
  analysisTriggered.value = false;
}

function onNextClick() {
  if (canProceedStep1.value) currentStep.value = 2;
}

function onSubmit(e: Event) {
  e.preventDefault();
  if (!acceptedTerms.value || !acceptedDisclaimer.value) return;
  analysisTriggered.value = true;
}

// Amortization schedule (principal & interest only)
interface AmRow { month: number; payment: number; interest: number; principal: number; balance: number; }

const amortization = computed<AmRow[]>(() => {
  const rows: AmRow[] = [];
  const P = principal.value;
  const years = toNumber(termYears.value);
  const n = Math.max(0, Math.floor(years * 12));
  const apr = toNumber(annualRate.value);
  const r = apr / 100 / 12;
  const pay = monthlyPrincipalInterest.value;
  if (P <= 0 || n <= 0 || pay <= 0) return rows;
  let bal = P;
  for (let m = 1; m <= n; m++) {
    const interest = r === 0 ? 0 : bal * r;
    let prin = Math.max(0, pay - interest);
    if (prin > bal) prin = bal;
    bal = Math.max(0, bal - prin);
    rows.push({ month: m, payment: pay, interest, principal: prin, balance: bal });
  }
  return rows;
});

const totalInterestOverSchedule = computed(() => amortization.value.reduce((sum, r) => sum + r.interest, 0));
const totalPrincipalOverSchedule = computed(() => amortization.value.reduce((sum, r) => sum + r.principal, 0));

// Printing support (mirror car loan analyze)
const printRoot = ref<HTMLDivElement | null>(null);
function printPage() {
  const root = printRoot.value as HTMLElement | null;
  if (!root) { window.print(); return; }
  const details = root.querySelector('details');
  const scrollBox = details?.querySelector('div');
  const priorOpen = details ? (details as HTMLDetailsElement).open : false;
  const priorMaxHeight = scrollBox ? (scrollBox as HTMLElement).style.maxHeight : '';
  const priorOverflow = scrollBox ? (scrollBox as HTMLElement).style.overflow : '';
  if (details) (details as HTMLDetailsElement).open = true;
  if (scrollBox) {
    (scrollBox as HTMLElement).style.maxHeight = 'none';
    (scrollBox as HTMLElement).style.overflow = 'visible';
  }
  window.onafterprint = () => {
    if (details && !priorOpen) (details as HTMLDetailsElement).open = false;
    if (scrollBox) {
      (scrollBox as HTMLElement).style.maxHeight = priorMaxHeight;
      (scrollBox as HTMLElement).style.overflow = priorOverflow;
    }
    window.onafterprint = null;
  };
  window.print();
}

function formatCurrency(n: number): string {
  return new Intl.NumberFormat(undefined, { style: 'currency', currency: 'USD', maximumFractionDigits: 2 }).format(n || 0);
}
</script>

<template>
  <PageLayout>
    <div class="mx-auto w-full max-w-5xl py-8">
      <h1 class="text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">Analyze Housing Loan</h1>
      <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Estimate your monthly mortgage payment and costs.</p>

      <!-- Step 1/2 and snapshot are hidden when results are shown -->
      <section v-if="!(currentStep === 2 && analysisTriggered)" class="mt-6">
        <form @submit="onSubmit" class="grid grid-cols-1 gap-5">
          <template v-if="currentStep === 1">
            <section class="rounded-lg border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
              <h2 class="mb-4 text-sm font-medium text-zinc-700 dark:text-zinc-300">Loan Details</h2>
              <div class="space-y-4">
                <div>
                  <label class="block text-xs font-medium text-zinc-600 dark:text-zinc-400">Home Price</label>
                  <input type="number" min="0" step="1000" v-model.number="homePrice" class="mt-1 w-full rounded-md border border-zinc-300 bg-white p-2 text-sm outline-none ring-0 focus:border-zinc-500 dark:border-zinc-700 dark:bg-zinc-950" placeholder="e.g., 450000" />
                </div>
                <div>
                  <label class="block text-xs font-medium text-zinc-600 dark:text-zinc-400">Down Payment</label>
                  <input type="number" min="0" step="1000" v-model.number="downPayment" class="mt-1 w-full rounded-md border border-zinc-300 bg-white p-2 text-sm outline-none ring-0 focus:border-zinc-500 dark:border-zinc-700 dark:bg-zinc-950" placeholder="e.g., 90000" />
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                  <div>
                    <label class="block text-xs font-medium text-zinc-600 dark:text-zinc-400">APR (%)</label>
                    <input type="number" min="0" step="0.01" v-model.number="annualRate" class="mt-1 w-full rounded-md border border-zinc-300 bg-white p-2 text-sm outline-none ring-0 focus:border-zinc-500 dark:border-zinc-700 dark:bg-zinc-950" placeholder="e.g., 6.25" />
                  </div>
                  <div>
                    <label class="block text-xs font-medium text-zinc-600 dark:text-zinc-400">Term (years)</label>
                    <input type="number" min="1" step="1" v-model.number="termYears" class="mt-1 w-full rounded-md border border-zinc-300 bg-white p-2 text-sm outline-none ring-0 focus:border-zinc-500 dark:border-zinc-700 dark:bg-zinc-950" placeholder="e.g., 30" />
                  </div>
                </div>

                <h3 class="mt-4 text-xs font-medium uppercase tracking-wide text-zinc-500">Optional Monthly Costs</h3>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                  <div>
                    <label class="block text-xs font-medium text-zinc-600 dark:text-zinc-400">Property Tax (annual)</label>
                    <input type="number" min="0" step="100" v-model.number="propertyTaxAnnual" class="mt-1 w-full rounded-md border border-zinc-300 bg-white p-2 text-sm outline-none ring-0 focus:border-zinc-500 dark:border-zinc-700 dark:bg-zinc-950" placeholder="e.g., 5400" />
                  </div>
                  <div>
                    <label class="block text-xs font-medium text-zinc-600 dark:text-zinc-400">Home Insurance (annual)</label>
                    <input type="number" min="0" step="100" v-model.number="insuranceAnnual" class="mt-1 w-full rounded-md border border-zinc-300 bg-white p-2 text-sm outline-none ring-0 focus:border-zinc-500 dark:border-zinc-700 dark:bg-zinc-950" placeholder="e.g., 1800" />
                  </div>
                  <div>
                    <label class="block text-xs font-medium text-zinc-600 dark:text-zinc-400">HOA (monthly)</label>
                    <input type="number" min="0" step="10" v-model.number="hoaMonthly" class="mt-1 w-full rounded-md border border-zinc-300 bg-white p-2 text-sm outline-none ring-0 focus:border-zinc-500 dark:border-zinc-700 dark:bg-zinc-950" placeholder="e.g., 200" />
                  </div>
                  <div>
                    <label class="block text-xs font-medium text-zinc-600 dark:text-zinc-400">PMI (monthly)</label>
                    <input type="number" min="0" step="10" v-model.number="pmiMonthly" class="mt-1 w-full rounded-md border border-zinc-300 bg-white p-2 text-sm outline-none ring-0 focus:border-zinc-500 dark:border-zinc-700 dark:bg-zinc-950" placeholder="e.g., 150" />
                  </div>
                </div>
              </div>

              <!-- Step 1 navigation -->
              <div class="mt-2 flex items-center justify-between">
                <button type="button" @click="resetAll()" class="inline-flex items-center justify-center rounded-md border border-zinc-300 bg-white px-5 py-3 font-medium text-zinc-800 shadow-sm transition hover:bg-zinc-50 focus:ring-2 focus:ring-emerald-400 focus:outline-none dark:bg-zinc-800 dark:text-zinc-100 dark:border-zinc-700">Reset</button>
                <button type="button" @click="onNextClick" :disabled="!canProceedStep1" class="inline-flex items-center justify-center rounded-md px-5 py-3 font-medium text-white shadow-sm transition focus:ring-2 focus:ring-emerald-400 focus:outline-none" :class="{ 'bg-emerald-600 hover:bg-emerald-700 hover:bg-emerald-600': canProceedStep1, 'bg-emerald-600/60 cursor-not-allowed': !canProceedStep1 }">Next</button>
              </div>
            </section>
          </template>

          <template v-else>
            <!-- Value Snapshot (stacked vertically like car ValueSnapshotCard) -->
            <div class="mb-8 rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
              <h3 class="mb-3 text-sm font-medium text-zinc-800 dark:text-zinc-100">Summary Snapshot</h3>
              <dl class="space-y-3">
                <div class="flex items-center justify-between">
                  <dt class="text-sm text-zinc-600 dark:text-zinc-400">Loan Amount</dt>
                  <dd class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ formatCurrency(principal) }}</dd>
                </div>
                <div class="flex items-center justify-between">
                  <dt class="text-sm text-zinc-600 dark:text-zinc-400">Principal & Interest (mo)</dt>
                  <dd class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">{{ formatCurrency(monthlyPrincipalInterest) }}</dd>
                </div>
                <div class="flex items-center justify-between">
                  <dt class="text-sm text-zinc-600 dark:text-zinc-400">Estimated Total (mo)</dt>
                  <dd class="text-xl font-bold text-zinc-900 dark:text-zinc-100">{{ formatCurrency(monthlyTotal) }}</dd>
                </div>
              </dl>
            </div>

            <!-- Legal acceptance checkboxes -->
            <div class="space-y-3">
              <label class="flex items-start gap-3">
                <input v-model="acceptedTerms" type="checkbox" class="mt-1 h-4 w-4 rounded border-zinc-300 accent-emerald-600 focus:ring-emerald-400 dark:border-zinc-700 dark:bg-zinc-800" />
                <span class="text-sm text-zinc-700 dark:text-zinc-300">
                  I have read and agree to the
                  <button type="button" class="underline decoration-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-300" @click="showTermsModal = true">Terms and Conditions</button>.
                </span>
              </label>
              <label class="flex items-start gap-3">
                <input v-model="acceptedDisclaimer" type="checkbox" class="mt-1 h-4 w-4 rounded border-zinc-300 accent-emerald-600 focus:ring-emerald-400 dark:border-zinc-700 dark:bg-zinc-800" />
                <span class="text-sm text-zinc-700 dark:text-zinc-300">
                  I have read and understand the
                  <button type="button" class="underline decoration-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-300" @click="showDisclaimerModal = true">Legal Disclaimer</button>.
                </span>
              </label>
            </div>

            <div class="mt-2 flex items-center justify-between">
              <div class="flex items-center gap-2">
                <button type="button" @click="currentStep = 1" class="inline-flex items-center justify-center rounded-md border border-zinc-300 bg-white px-5 py-3 font-medium text-zinc-800 shadow-sm transition hover:bg-zinc-50 focus:ring-2 focus:ring-emerald-400 focus:outline-none dark:bg-zinc-800 dark:text-zinc-100 dark:border-zinc-700">Back</button>
                <button type="button" @click="resetAll()" class="inline-flex items-center justify-center rounded-md border border-zinc-300 bg-white px-5 py-3 font-medium text-zinc-800 shadow-sm transition hover:bg-zinc-50 focus:ring-2 focus:ring-emerald-400 focus:outline-none dark:bg-zinc-800 dark:text-zinc-100 dark:border-zinc-700">Reset</button>
              </div>
              <button type="submit" :disabled="!acceptedTerms || !acceptedDisclaimer" class="inline-flex items-center justify-center rounded-md px-5 py-3 font-medium text-white shadow-sm transition focus:ring-2 focus:ring-emerald-400 focus:outline-none" :class="{ 'bg-emerald-600 hover:bg-emerald-700 hover:bg-emerald-600': acceptedTerms && acceptedDisclaimer, 'bg-emerald-600/60 cursor-not-allowed': !acceptedTerms || !acceptedDisclaimer }">Analyze Now</button>
            </div>

            <!-- Terms Modal -->
            <div v-if="showTermsModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
              <div class="absolute inset-0 bg-black/50" @click="showTermsModal = false" aria-hidden="true"></div>
              <div role="dialog" aria-modal="true" aria-label="Terms and Conditions" class="relative z-10 w-full max-w-2xl overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-2xl dark:border-zinc-800 dark:bg-zinc-900">
                <div class="flex items-center justify-between border-b border-zinc-200 p-4 dark:border-zinc-800">
                  <h3 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Terms and Conditions</h3>
                  <button @click="showTermsModal = false" class="rounded p-1 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800" aria-label="Close">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M6 18L18 6"/></svg>
                  </button>
                </div>
                <div class="max-h-[70vh] space-y-3 overflow-y-auto p-4 text-sm text-zinc-700 dark:text-zinc-300">
                  <p>These Terms and Conditions govern your use of the Loan Shield Housing Analyzer. Estimates are informational and do not constitute financial advice.</p>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-zinc-200 p-4 dark:border-zinc-800">
                  <button @click="acceptedTerms = true; showTermsModal = false" class="rounded-md bg-emerald-700 hover:bg-emerald-600 px-4 py-2 text-white hover:bg-emerald-700 hover:bg-emerald-600">I understand</button>
                </div>
              </div>
            </div>

            <!-- Disclaimer Modal -->
            <div v-if="showDisclaimerModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
              <div class="absolute inset-0 bg-black/50" @click="showDisclaimerModal = false" aria-hidden="true"></div>
              <div role="dialog" aria-modal="true" aria-label="Legal Disclaimer" class="relative z-10 w-full max-w-2xl overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-2xl dark:border-zinc-800 dark:bg-zinc-900">
                <div class="flex items-center justify-between border-b border-zinc-200 p-4 dark:border-zinc-800">
                  <h3 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Legal Disclaimer</h3>
                  <button @click="showDisclaimerModal = false" class="rounded p-1 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800" aria-label="Close">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M6 18L18 6"/></svg>
                  </button>
                </div>
                <div class="max-h-[70vh] space-y-3 overflow-y-auto p-4 text-sm text-zinc-700 dark:text-zinc-300">
                  <p>The information provided by Loan Shield is not a commitment to lend, an offer of credit, or an insurance policy. Use at your own risk.</p>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-zinc-200 p-4 dark:border-zinc-800">
                  <button @click="acceptedDisclaimer = true; showDisclaimerModal = false" class="rounded-md bg-emerald-700 hover:bg-emerald-600 px-4 py-2 text-white hover:bg-emerald-700 hover:bg-emerald-600">I understand</button>
                </div>
              </div>
            </div>
          </template>
        </form>
      </section>

      <!-- Results section only -->
      <section v-if="currentStep === 2 && analysisTriggered" class="mt-6">
        <section class="rounded-lg border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
          <div class="mb-3 flex items-center justify-between">
            <h2 class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Results</h2>
            <div class="no-print">
              <button @click="printPage" type="button" class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-2.5 py-1.5 text-xs font-medium text-zinc-700 shadow-sm hover:bg-zinc-50 focus:outline-none focus:ring-2 focus:ring-emerald-400 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                <svg viewBox="0 0 24 24" class="mr-1.5 h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 9V4h12v5M6 14H4a2 2 0 01-2-2v-1a2 2 0 012-2h16a2 2 0 012 2v1a2 2 0 01-2 2h-2M7 14h10v6H7z"/></svg>
                Print
              </button>
            </div>
          </div>

          <div id="analyze-results-print" ref="printRoot" class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
            <dl class="space-y-3">
              <div class="flex items-center justify-between">
                <dt class="text-sm text-zinc-600 dark:text-zinc-400">Loan Amount</dt>
                <dd class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ formatCurrency(principal) }}</dd>
              </div>
              <div class="flex items-center justify-between">
                <dt class="text-sm text-zinc-600 dark:text-zinc-400">Principal & Interest (mo)</dt>
                <dd class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">{{ formatCurrency(monthlyPrincipalInterest) }}</dd>
              </div>
              <div class="flex items-center justify-between">
                <dt class="text-sm text-zinc-600 dark:text-zinc-400">Property Tax (mo)</dt>
                <dd class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ formatCurrency(monthlyTaxes) }}</dd>
              </div>
              <div class="flex items-center justify-between">
                <dt class="text-sm text-zinc-600 dark:text-zinc-400">Insurance (mo)</dt>
                <dd class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ formatCurrency(monthlyInsurance) }}</dd>
              </div>
              <div class="flex items-center justify-between">
                <dt class="text-sm text-zinc-600 dark:text-zinc-400">HOA (mo)</dt>
                <dd class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ formatCurrency(monthlyHoa) }}</dd>
              </div>
              <div class="flex items-center justify-between">
                <dt class="text-sm text-zinc-600 dark:text-zinc-400">PMI (mo)</dt>
                <dd class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ formatCurrency(monthlyPmi) }}</dd>
              </div>
              <div class="mt-3 flex items-center justify-between border-t border-zinc-200 pt-3 dark:border-zinc-800">
                <dt class="text-sm text-zinc-700 dark:text-zinc-300">Estimated Total (mo)</dt>
                <dd class="text-xl font-bold text-zinc-900 dark:text-zinc-100">{{ formatCurrency(monthlyTotal) }}</dd>
              </div>
            </dl>

            <div class="mt-6 grid grid-cols-2 gap-4">
              <div class="rounded-md bg-zinc-50 p-3 text-sm dark:bg-zinc-800/50">
                <div class="text-zinc-500">Total Paid Over Loan</div>
                <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ formatCurrency(totalPaidOverLoan) }}</div>
              </div>
              <div class="rounded-md bg-zinc-50 p-3 text-sm dark:bg-zinc-800/50">
                <div class="text-zinc-500">Total Interest</div>
                <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ formatCurrency(totalInterest) }}</div>
              </div>
            </div>

            <!-- Amortization schedule -->
            <details class="mt-6 rounded-lg border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
              <summary class="cursor-pointer select-none px-4 py-3 text-sm font-medium text-zinc-800 dark:text-zinc-100">Amortization Schedule</summary>
              <div class="max-h-80 overflow-auto">
                <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                  <thead class="sticky top-0 z-10 bg-zinc-50 dark:bg-zinc-800/60">
                    <tr>
                      <th class="px-4 py-2 text-left font-semibold dark:text-zinc-100">Month</th>
                      <th class="px-4 py-2 text-left font-semibold dark:text-zinc-100">Payment</th>
                      <th class="px-4 py-2 text-left font-semibold dark:text-zinc-100">Interest</th>
                      <th class="px-4 py-2 text-left font-semibold dark:text-zinc-100">Principal</th>
                      <th class="px-4 py-2 text-left font-semibold dark:text-zinc-100">Balance</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="row in amortization" :key="row.month" class="odd:bg-white even:bg-zinc-50 dark:odd:bg-zinc-900 dark:even:bg-zinc-800/40">
                      <td class="px-4 py-2 dark:text-zinc-100">{{ row.month }}</td>
                      <td class="px-4 py-2 dark:text-zinc-100">{{ formatCurrency(row.payment) }}</td>
                      <td class="px-4 py-2 dark:text-zinc-100">{{ formatCurrency(row.interest) }}</td>
                      <td class="px-4 py-2 dark:text-zinc-100">{{ formatCurrency(row.principal) }}</td>
                      <td class="px-4 py-2 dark:text-zinc-100">{{ formatCurrency(row.balance) }}</td>
                    </tr>
                  </tbody>
                  <tfoot class="bg-zinc-100 dark:bg-zinc-800/70">
                    <tr class="font-semibold">
                      <td class="px-4 py-2 text-zinc-700 dark:text-zinc-200">Totals</td>
                      <td class="px-4 py-2 text-zinc-700 dark:text-zinc-200">{{ formatCurrency(totalPaidOverLoan) }}</td>
                      <td class="px-4 py-2 text-zinc-700 dark:text-zinc-200">{{ formatCurrency(totalInterestOverSchedule) }}</td>
                      <td class="px-4 py-2 text-zinc-700 dark:text-zinc-200">{{ formatCurrency(totalPrincipalOverSchedule) }}</td>
                      <td class="px-4 py-2 text-zinc-700 dark:text-zinc-200">{{ formatCurrency(amortization.length ? amortization[amortization.length - 1].balance : principal) }}</td>
                    </tr>
                  </tfoot>
                </table>
              </div>
            </details>

            <p class="mt-4 text-xs text-zinc-500">This is an estimate based on your inputs. Actual mortgage payments may vary. Taxes, insurance, HOA, and PMI are optional fields and will be added to the monthly total if provided.</p>
          </div>
        </section>
      </section>
    </div>
  </PageLayout>
</template>

<style scoped>
@media print {
  /* Only print the results card */
  body * { visibility: hidden !important; }
  #analyze-results-print, #analyze-results-print * { visibility: visible !important; }
  #analyze-results-print { position: absolute; left: 0; top: 0; width: 100%; }
  .no-print { display: none !important; }
  /* Expand amortization in print */
  #analyze-results-print details { open: open; }
  #analyze-results-print details > div { max-height: none !important; overflow: visible !important; }
  /* Remove rounded corners and borders for print cleanliness */
  #analyze-results-print, #analyze-results-print * { border-radius: 0 !important; border: 0 none !important; box-shadow: none !important; }
}
</style>
