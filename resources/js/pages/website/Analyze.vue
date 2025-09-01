<script setup lang="ts">
import PageLayout from '@/layouts/PageLayout.vue';
import VehicleSelector from '@/pages/website/components/VehicleSelector.vue';
import ValueSnapshotCard from '@/pages/website/components/ValueSnapshotCard.vue';
import AnalyzeResults from '@/pages/website/components/AnalyzeResults.vue';
import InfoTooltip from '@/pages/website/components/InfoTooltip.vue';
import { ref, watch, reactive, computed } from 'vue';

const loanTerms = ref<number[]>([24, 36, 48, 60, 72, 84]);

// Form state
const make = ref<string | number | ''>('');
const model = ref<string | number | ''>('');
const year = ref<number | ''>('');
const trim = ref<string | number | ''>('');

// Multi-step form state
const currentStep = ref<1 | 2>(1);

// Human-readable labels emitted by VehicleSelector
const makeLabel = ref<string>('');
const modelLabel = ref<string>('');
const trimLabel = ref<string>('');

const mileage = ref<number | ''>(''); // optional
const loanAmount = ref<number | ''>('');
const downPayment = ref<number | ''>('');
const apr = ref<number | ''>('');
const loanTerm = ref<number | ''>(''); // select
const condition = ref<'new' | 'used' | ''>('');
const monthlyPayment = ref<number | ''>(''); // optional
const tradeInOrNegative = ref<number | ''>('');
const yearlyMiles = ref<number | ''>(''); // optional yearly miles

// Credit score selection and dynamic suggestions
const creditScore = ref<'excellent' | 'good' | 'fair' | 'rebuilding' | ''>('');

type Range = [number, number];
const creditConfig: Record<'excellent' | 'good' | 'fair' | 'rebuilding', { apr: Range; years: Range }> = {
  excellent: { apr: [2.5, 4.0], years: [5, 7] },
  good: { apr: [3.5, 5.0], years: [6, 8] },
  fair: { apr: [5.5, 7.5], years: [7, 9] },
  rebuilding: { apr: [7.5, 10.0], years: [7, 10] },
};

const suggestedAprRange = computed<Range | null>(() => {
  const cs = creditScore.value as keyof typeof creditConfig;
  return cs ? creditConfig[cs].apr : null;
});

const suggestedTermYears = computed<Range | null>(() => {
  const cs = creditScore.value as keyof typeof creditConfig;
  return cs ? creditConfig[cs].years : null;
});

const suggestedAprText = computed(() => {
  if (!suggestedAprRange.value) return '';
  const [min, max] = suggestedAprRange.value;
  return `${min}% - ${max}%`;
});

const suggestedTermText = computed(() => {
  if (!suggestedTermYears.value) return '';
  const [min, max] = suggestedTermYears.value;
  return `${min}-${max} years`;
});

// If APR is empty when credit score is chosen, default to lower bound as a starting suggestion
watch(creditScore, (cs) => {
  if (cs && (apr.value === '' || apr.value === null || apr.value === undefined)) {
    const range = creditConfig[cs as keyof typeof creditConfig].apr;
    apr.value = Number(range[0].toFixed(2));
  }
});

// Legal acceptance state
const acceptedTerms = ref(false);
const acceptedDisclaimer = ref(false);
const showTermsModal = ref(false);
const showDisclaimerModal = ref(false);

// Analysis trigger (shows results after submit on Step 2)
const analysisTriggered = ref(false);

// Step 1 validation state
const step1Errors = reactive({
    year: '' as string,
    condition: '' as string,
    make: '' as string,
    model: '' as string,
    trim: '' as string,
    loanAmount: '' as string,
    apr: '' as string,
    loanTerm: '' as string,
});
const attemptedStep1 = ref(false);
const currentYear = new Date().getFullYear();

const yearlyMilesSuggestion = computed<number | null>(() => {
  const y = year.value;
  const m = mileage.value as any;
  const now = new Date().getFullYear();
  // Need both a valid past/present year and a mileage value
  if (typeof y !== 'number' || y > now) return null;
  if (m === '' || m === null || m === undefined) return null;
  const milesTotal = Number(m) || 0;
  if (milesTotal <= 0) return null;
  // Approximate vehicle age in years. Use +1 to avoid zero for current-year cars.
  const ageYears = Math.max(1, now - y + 1);
  const perYear = milesTotal / ageYears;
  if (!isFinite(perYear) || perYear <= 0) return null;
  return Math.round(perYear);
});

const yearlyMilesPlaceholder = computed<string>(() => {
  const suggestion = yearlyMilesSuggestion.value;
  if (suggestion !== null) return suggestion.toLocaleString();
  return 'Defaults to 12,000';
});

const requireCondition = computed(() => {
    const y = year.value;
    return typeof y === 'number' && (y === currentYear || y === currentYear + 1);
});

const canProceedStep1 = computed(() => {
    // presence-only check for enabling the button
    const hasYear = !!year.value;
    const hasMake = !!make.value;
    const hasModel = !!model.value;
    const hasTrim = !!trim.value;
    const hasLoanAmount = loanAmount.value !== '' && loanAmount.value !== null && loanAmount.value !== undefined;
    const hasApr = apr.value !== '' && apr.value !== null && apr.value !== undefined;
    const hasLoanTerm = !!loanTerm.value;
    const hasConditionOk = requireCondition.value ? !!condition.value : true;
    return hasYear && hasConditionOk && hasMake && hasModel && hasTrim && hasLoanAmount && hasApr && hasLoanTerm;
});

function validateStep1() {
    attemptedStep1.value = true;
    // Clear prior
    step1Errors.year = '';
    step1Errors.condition = '';
    step1Errors.make = '';
    step1Errors.model = '';
    step1Errors.trim = '';
    step1Errors.loanAmount = '';
    step1Errors.apr = '';
    step1Errors.loanTerm = '';

    if (!year.value) step1Errors.year = 'Year is required.';
    if (requireCondition.value && !condition.value) step1Errors.condition = 'Condition is required for current/new model years.';
    if (!make.value) step1Errors.make = 'Make is required.';
    if (!model.value) step1Errors.model = 'Model is required.';
    if (!trim.value) step1Errors.trim = 'Trim is required.';
    if (loanAmount.value === '' || loanAmount.value === null || loanAmount.value === undefined) step1Errors.loanAmount = 'Loan amount is required.';
    if (apr.value === '' || apr.value === null || apr.value === undefined) step1Errors.apr = 'APR is required.';
    if (!loanTerm.value) step1Errors.loanTerm = 'Loan term is required.';

    return Object.values(step1Errors).every(v => !v);
}

function onNextClick() {
    const ok = validateStep1();
    if (ok) currentStep.value = 2;
}

// Value snapshot state
const valueSnapshot = ref<any | null>(null);
const valueLoading = ref(false);
const valueError = ref<string | null>(null);

async function fetchValueSnapshot(trimId: number | string) {
    valueLoading.value = true;
    valueError.value = null;
    valueSnapshot.value = null;
    try {
        const res = await fetch(`/api/vehicles/trims/${encodeURIComponent(String(trimId))}`, {
            headers: { Accept: 'application/json' },
        });
        if (!res.ok) {
            throw new Error(`Failed to load values (${res.status})`);
        }
        const data = await res.json();
        valueSnapshot.value = data;
    } catch (e: any) {
        valueError.value = e?.message || 'Failed to load values.';
    } finally {
        valueLoading.value = false;
    }
}

watch([year, trim], ([y, t]) => {
    if (y && t) {
        fetchValueSnapshot(t);
    } else {
        valueSnapshot.value = null;
        valueError.value = null;
        valueLoading.value = false;
    }
});

// Clear mileage when condition is set to 'new' so hidden value doesn't persist
watch(condition, (c) => {
    if (c === 'new') {
        mileage.value = '';
    }
});

function onSubmit(e: Event) {
    e.preventDefault();

    if (!acceptedTerms.value || !acceptedDisclaimer.value) {
        // Soft-guard; UI also disables button.
        return;
    }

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
        acceptedTerms: acceptedTerms.value,
        acceptedDisclaimer: acceptedDisclaimer.value,
    };

    console.log('Analyze submit:', payload);
        analysisTriggered.value = true;
}
function resetAll() {
    // Reset multi-step
    currentStep.value = 1;
    analysisTriggered.value = false;

    // Reset vehicle selections and labels
    year.value = '';
    make.value = '';
    model.value = '';
    trim.value = '';
    condition.value = '';
    mileage.value = '';
    yearlyMiles.value = '';
    makeLabel.value = '';
    modelLabel.value = '';
    trimLabel.value = '';

    // Reset loan inputs
    loanAmount.value = '';
    downPayment.value = '';
    apr.value = '';
    loanTerm.value = '';
    monthlyPayment.value = '';
    tradeInOrNegative.value = '';
    creditScore.value = '';

    // Reset legal
    acceptedTerms.value = false;
    acceptedDisclaimer.value = false;
    showTermsModal.value = false;
    showDisclaimerModal.value = false;

    // Reset validation state
    attemptedStep1.value = false;
    step1Errors.year = '';
    step1Errors.condition = '';
    step1Errors.make = '';
    step1Errors.model = '';
    step1Errors.trim = '';
    step1Errors.loanAmount = '';
    step1Errors.apr = '';
    step1Errors.loanTerm = '';

    // Reset fetched snapshot
    valueSnapshot.value = null;
    valueLoading.value = false;
    valueError.value = null;
}
</script>

<template>
    <PageLayout>
        <div class="mx-auto items-center">
            <!-- Hero-like header matching Welcome style -->
            <section v-if="!(currentStep === 2 && analysisTriggered)" class="relative overflow-hidden bg-[#FDFDFC] dark:bg-[#0a0a0a]">
                <div class="mx-auto grid max-w-7xl grid-cols-1 items-center gap-10 px-4 py-14 md:grid-cols-2 md:py-20 lg:px-8">
                    <div>
                        <h1 class="text-4xl leading-tight font-extrabold text-zinc-900 md:text-5xl dark:text-zinc-50">Analyze your auto loan</h1>
                        <p class="mt-4 text-lg leading-relaxed text-zinc-700 dark:text-zinc-300">
                            Enter your vehicle details and loan terms to estimate payments and understand your options before you sign.
                        </p>
                        <ul class="mt-6 grid grid-cols-1 gap-3 text-sm text-zinc-600 sm:grid-cols-3 dark:text-zinc-400">
                            <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-700 hover:bg-emerald-600"></span>No credit checks</li>
                            <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-700 hover:bg-emerald-600"></span>Bank‑level security</li>
                            <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-700 hover:bg-emerald-600"></span>Free to get started</li>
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
            <section v-if="!(currentStep === 2 && analysisTriggered)" id="analyze" class="bg-[#F8FAFC] py-14 md:py-20 dark:bg-zinc-900">
                <div class="mx-auto max-w-7xl px-4 lg:px-8">
                    <div class="mb-8">
                        <h2 class="text-2xl font-bold text-zinc-900 md:text-3xl dark:text-white">Vehicle and Loan Details</h2>
                        <p class="mt-2 text-zinc-700 dark:text-zinc-300">Fields marked optional can be left blank.</p>
                    </div>

                    <form @submit="onSubmit" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <template v-if="currentStep === 1">
                        <!-- Vehicle selection (Year -> Make -> Model -> Trim) -->
                        <VehicleSelector
                            v-model:modelValueYear="year"
                            v-model:modelValueMake="make"
                            v-model:modelValueModel="model"
                            v-model:modelValueTrim="trim"
                            v-model:modelValueCondition="condition"
                            :error-year="attemptedStep1 ? step1Errors.year : ''"
                            :error-condition="attemptedStep1 ? step1Errors.condition : ''"
                            :error-make="attemptedStep1 ? step1Errors.make : ''"
                            :error-model="attemptedStep1 ? step1Errors.model : ''"
                            :error-trim="attemptedStep1 ? step1Errors.trim : ''"
                            @make-label="makeLabel = $event"
                            @model-label="modelLabel = $event"
                            @trim-label="trimLabel = $event"
                        />

                        <label class="block" v-if="condition !== 'new'">
                            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Mileage (optional)</span>
                            <input
                                v-model.number="mileage"
                                type="number"
                                min="0"
                                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                                placeholder="e.g. 35000"
                            />
                        </label>

                        <label class="block">
                            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Yearly Miles Driven (optional)
                                <InfoTooltip label="Yearly miles info">
                                  <div class="space-y-2">
                                    <p><strong>Why this is important:</strong> The number of miles driven affects the depreciation of your vehicle. More miles generally mean more wear and tear, which can lower your vehicle’s value.</p>
                                    <p><strong>What’s considered good mileage:</strong> An average car accumulates about 12,000 to 15,000 miles per year. A car with low mileage (under 10,000 miles per year) is considered a better investment in terms of resale value. For optimal car value retention, aim for a vehicle with lower mileage and consider selling or trading it before reaching high mileage thresholds (e.g., 100,000 miles).</p>
                                    <div class="divider"></div>
                                    <ul class="list-disc pl-5">
                                      <li>"A car with fewer than 12,000 miles per year is typically in high demand in the market."</li>
                                      <li>"Cars with mileage under 60,000 miles usually maintain a higher resale value."</li>
                                    </ul>
                                  </div>
                                </InfoTooltip>
                            </span>
                            <input
                                v-model.number="yearlyMiles"
                                type="number"
                                min="0"
                                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                                :placeholder="yearlyMilesPlaceholder"
                            />
                        </label>

                        <!-- Loan details -->
                        <label class="block">
                            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Loan Amount  <span class="text-red-500 text-xxs">*</span></span>
                            <input
                                v-model.number="loanAmount"
                                type="number"
                                min="0"
                                required
                                :aria-invalid="attemptedStep1 && !!step1Errors.loanAmount"
                                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                                placeholder="e.g. 18000"
                            />
                            <p v-if="attemptedStep1 && step1Errors.loanAmount" class="mt-1 text-xs text-red-600">{{ step1Errors.loanAmount }}</p>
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

                        <!-- Credit Score Selection -->
                        <label class="block">
                            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Credit Score
                                <InfoTooltip label="Credit score info">
                                  <div class="space-y-2">
                                    <p><strong>Why this is important:</strong> Your credit score affects the interest rate you qualify for and may influence available loan terms. Higher scores typically mean lower rates.</p>
                                    <div class="divider"></div>
                                    <ul class="list-disc pl-5">
                                      <li>Excellent (750+): ~2.5% - 4% APR; common terms 5-7 years</li>
                                      <li>Good (700-749): ~3.5% - 5% APR; common terms 6-8 years</li>
                                      <li>Fair (650-699): ~5.5% - 7.5% APR; common terms 7-9 years</li>
                                      <li>Rebuilding (&lt;650): ~7.5% - 10%+ APR; common terms 7-10 years</li>
                                    </ul>
                                    <p class="mt-2">Tip: Selecting a credit score here will show suggested APR and term ranges below relevant fields.</p>
                                  </div>
                                </InfoTooltip>
                            </span>
                            <select
                                v-model="creditScore"
                                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                            >
                                <option value="">Select your credit score</option>
                                <option value="excellent">Excellent (750+)</option>
                                <option value="good">Good (700-749)</option>
                                <option value="fair">Fair (650-699)</option>
                                <option value="rebuilding">Rebuilding (below 650)</option>
                            </select>
                        </label>

                        <label class="block">
                            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Interest Rate (APR %)  <span class="text-red-500 text-xxs">*</span>
                                <InfoTooltip label="APR info">
                                  <div class="space-y-2">
                                    <p><strong>Why this is important:</strong> The interest rate determines how much you pay for the loan over time. A higher rate can significantly increase the total cost of the loan.</p>
                                    <p><strong>What a good interest rate is:</strong> A "good" interest rate is typically based on your credit score and the market conditions. Lower rates are available for borrowers with excellent credit.</p>
                                    <div class="divider"></div>
                                    <ul class="list-disc pl-5">
                                      <li>Excellent Credit Score (750+): Average interest rate is around 2.5% to 4%.</li>
                                      <li>Good Credit Score (700-749): Average interest rate is around 3.5% to 5%.</li>
                                      <li>Fair Credit Score (650-699): Average interest rate is around 5.5% to 7.5%.</li>
                                      <li>Rebuilding Credit (below 650): Average interest rate is around 7.5% to 10%+.</li>
                                    </ul>
                                    <p class="mt-2">"The lower your credit score, the higher the interest rate."</p>
                                  </div>
                                </InfoTooltip>
                            </span>
                            <input
                                v-model.number="apr"
                                type="number"
                                min="0"
                                step="0.01"
                                required
                                :aria-invalid="attemptedStep1 && !!step1Errors.apr"
                                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                                placeholder="e.g. 6.9"
                            />
                            <p v-if="attemptedStep1 && step1Errors.apr" class="mt-1 text-xs text-red-600">{{ step1Errors.apr }}</p>
                            <p v-if="suggestedAprRange" class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Suggested by credit score: {{ suggestedAprText }}</p>
                        </label>

                        <label class="block">
                            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Loan Term (months) <span class="text-red-500 text-xxs">*</span>
                                <InfoTooltip label="Loan term info">
                                  <div class="space-y-2">
                                    <p><strong>Why this is important:</strong> Loan terms affect your monthly payment and the overall cost of the loan. Longer terms mean lower monthly payments but higher total interest paid.</p>
                                    <p><strong>What’s a good loan term:</strong> A typical loan term is 60 to 72 months (5 to 6 years). Shorter terms reduce total interest paid if affordable.</p>
                                    <div class="divider"></div>
                                    <ul class="list-disc pl-5">
                                      <li>"Shorter loan terms (36-48 months) generally have lower interest rates but higher monthly payments."</li>
                                      <li>"Longer loan terms (60-72 months) offer lower monthly payments but increase the total interest paid over time."</li>
                                      <li>"Most car loans range from 36 to 72 months."</li>
                                    </ul>
                                  </div>
                                </InfoTooltip>
                            </span>
                            <select
                                v-model.number="loanTerm"
                                required
                                :aria-invalid="attemptedStep1 && !!step1Errors.loanTerm"
                                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                            >
                                <option value="" disabled>Select term</option>
                                <option v-for="term in loanTerms" :key="term" :value="term">{{ term }}</option>
                            </select>
                            <p v-if="attemptedStep1 && step1Errors.loanTerm" class="mt-1 text-xs text-red-600">{{ step1Errors.loanTerm }}</p>
                            <p v-if="suggestedTermYears" class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Suggested by credit score: {{ suggestedTermText }}</p>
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
                            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Trade-In Value or Rolled-In Negative Equity
                                <InfoTooltip label="Trade-in & negative equity info">
                                  <div class="space-y-2">
                                    <p><strong>Why this is important:</strong> The trade-in value of your current vehicle will reduce the amount you need to finance. Negative equity occurs if your car is worth less than the loan balance remaining, which means you'll owe more than the car is worth.</p>
                                    <div class="divider"></div>
                                    <ul class="list-disc pl-5">
                                      <li>"If your car is worth less than your loan balance, you are in negative equity."</li>
                                      <li>"The higher the trade-in value, the less you need to borrow, which can help keep your monthly payments lower."</li>
                                    </ul>
                                    <p class="mt-2">Negative Equity Example: If your car is worth $10,000 but you owe $12,000, you have $2,000 in negative equity, which could be rolled into your new loan.</p>
                                  </div>
                                </InfoTooltip>
                            </span>
                            <input
                                v-model.number="tradeInOrNegative"
                                type="number"
                                step="0.01"
                                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                                placeholder="Enter positive (trade-in) or negative (rolled-in) amount"
                            />
                        </label>

                        <!-- Step 1 navigation -->
                        <div class="mt-2 sm:col-span-2 flex items-center justify-between">
                            <button type="button"
                                    @click="resetAll()"
                                    class="inline-flex items-center justify-center rounded-md border border-zinc-300 bg-white px-5 py-3 font-medium text-zinc-800 shadow-sm transition hover:bg-zinc-50 focus:ring-2 focus:ring-emerald-400 focus:outline-none dark:bg-zinc-800 dark:text-zinc-100 dark:border-zinc-700">
                                Reset
                            </button>
                            <button type="button"
                                    @click="onNextClick"
                                    :disabled="!canProceedStep1"
                                    class="inline-flex items-center justify-center rounded-md px-5 py-3 font-medium text-white shadow-sm transition focus:ring-2 focus:ring-emerald-400 focus:outline-none"
                                    :class="{
                                        'bg-emerald-600 hover:bg-emerald-700 hover:bg-emerald-600': canProceedStep1,
                                        'bg-emerald-600/60 cursor-not-allowed': !canProceedStep1
                                    }">
                                Next
                            </button>
                        </div>
                        </template>

                        <template v-else>

                        <ValueSnapshotCard
                            v-if="year && trim && !analysisTriggered"
                            :snapshot="valueSnapshot"
                            :loading="valueLoading"
                            :error="valueError"
                            :year="year"
                            :make-label="makeLabel"
                            :model-label="modelLabel"
                            :trim-label="trimLabel"
                            :mileage="mileage"
                            :loan-amount="loanAmount"
                            :down-payment="downPayment"
                            :trade-in-or-negative="tradeInOrNegative"
                            :apr="apr"
                            :loan-term="loanTerm"
                            :condition="condition"
                            class="mb-8 col-span-2"
                        />

                        <!-- Legal acceptance checkboxes -->
                        <div class="sm:col-span-2 space-y-3">
                            <label class="flex items-start gap-3">
                                <input
                                    v-model="acceptedTerms"
                                    type="checkbox"
                                    class="mt-1 h-4 w-4 rounded border-zinc-300 accent-emerald-600 focus:ring-emerald-400 dark:border-zinc-700 dark:bg-zinc-800"
                                />
                                <span class="text-sm text-zinc-700 dark:text-zinc-300">
                                    I have read and agree to the
                                    <button type="button" class="underline decoration-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-300" @click="showTermsModal = true">
                                        Terms and Conditions
                                    </button>.
                                </span>
                            </label>
                            <label class="flex items-start gap-3">
                                <input
                                    v-model="acceptedDisclaimer"
                                    type="checkbox"
                                    class="mt-1 h-4 w-4 rounded border-zinc-300 accent-emerald-600 focus:ring-emerald-400 dark:border-zinc-700 dark:bg-zinc-800"
                                />
                                <span class="text-sm text-zinc-700 dark:text-zinc-300">
                                    I have read and understand the
                                    <button type="button" class="underline decoration-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-300" @click="showDisclaimerModal = true">
                                        Legal Disclaimer
                                    </button>.
                                </span>
                            </label>
                        </div>

                        <div class="mt-2 sm:col-span-2 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <button type="button" @click="currentStep = 1" class="inline-flex items-center justify-center rounded-md border border-zinc-300 bg-white px-5 py-3 font-medium text-zinc-800 shadow-sm transition hover:bg-zinc-50 focus:ring-2 focus:ring-emerald-400 focus:outline-none dark:bg-zinc-800 dark:text-zinc-100 dark:border-zinc-700">
                                    Back
                                </button>
                                <button type="button" @click="resetAll()" class="inline-flex items-center justify-center rounded-md border border-zinc-300 bg-white px-5 py-3 font-medium text-zinc-800 shadow-sm transition hover:bg-zinc-50 focus:ring-2 focus:ring-emerald-400 focus:outline-none dark:bg-zinc-800 dark:text-zinc-100 dark:border-zinc-700">
                                    Reset
                                </button>
                            </div>
                            <button
                                type="submit"
                                :disabled="!acceptedTerms || !acceptedDisclaimer"
                                class="inline-flex items-center justify-center rounded-md px-5 py-3 font-medium text-white shadow-sm transition focus:ring-2 focus:ring-emerald-400 focus:outline-none"
                                :class="{
                                    'bg-emerald-600 hover:bg-emerald-700 hover:bg-emerald-600': acceptedTerms && acceptedDisclaimer,
                                    'bg-emerald-600/60 cursor-not-allowed': !acceptedTerms || !acceptedDisclaimer
                                }"
                            >
                                Analyze Now
                            </button>
                        </div>
                        </template>
                    </form>


                    <!-- Terms and Conditions Modal -->
                    <div v-if="showTermsModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                        <div class="absolute inset-0 bg-black/50" @click="showTermsModal = false" aria-hidden="true"></div>
                        <div role="dialog" aria-modal="true" aria-label="Terms and Conditions"
                             class="relative z-10 w-full max-w-2xl overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-2xl dark:border-zinc-800 dark:bg-zinc-900">
                            <div class="flex items-center justify-between border-b border-zinc-200 p-4 dark:border-zinc-800">
                                <h3 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Terms and Conditions</h3>
                                <button @click="showTermsModal = false" class="rounded p-1 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800" aria-label="Close">
                                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M6 18L18 6"/></svg>
                                </button>
                            </div>
                            <div class="max-h-[70vh] space-y-3 overflow-y-auto p-4 text-sm text-zinc-700 dark:text-zinc-300">
                                <p>These Terms and Conditions govern your use of the Loan Shield Car Analyzer. By using this service, you agree that the estimates provided are for informational purposes only and do not constitute financial advice. Values are based on aggregated market data and may not reflect the exact price offered by sellers or lenders.</p>
                                <p>You are responsible for verifying all information before entering into any agreement. We may update these terms from time to time. Continued use of the service signifies acceptance of the updated terms.</p>
                                <p>Do not submit any sensitive personal information beyond what is requested in the form fields.</p>
                            </div>
                            <div class="flex items-center justify-end gap-2 border-t border-zinc-200 p-4 dark:border-zinc-800">
                                <button @click="acceptedTerms = true; showTermsModal = false" class="rounded-md bg-emerald-700 hover:bg-emerald-600 px-4 py-2 text-white hover:bg-emerald-700 hover:bg-emerald-600">I understand</button>
                            </div>
                        </div>
                    </div>

                    <!-- Legal Disclaimer Modal -->
                    <div v-if="showDisclaimerModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                        <div class="absolute inset-0 bg-black/50" @click="showDisclaimerModal = false" aria-hidden="true"></div>
                        <div role="dialog" aria-modal="true" aria-label="Legal Disclaimer"
                             class="relative z-10 w-full max-w-2xl overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-2xl dark:border-zinc-800 dark:bg-zinc-900">
                            <div class="flex items-center justify-between border-b border-zinc-200 p-4 dark:border-zinc-800">
                                <h3 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Legal Disclaimer</h3>
                                <button @click="showDisclaimerModal = false" class="rounded p-1 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800" aria-label="Close">
                                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M6 18L18 6"/></svg>
                                </button>
                            </div>
                            <div class="max-h-[70vh] space-y-3 overflow-y-auto p-4 text-sm text-zinc-700 dark:text-zinc-300">
                                <p>The information provided by Loan Shield is not a commitment to lend, an offer of credit, or an insurance policy. Calculations and estimates are based on user input and third-party data sources and may vary. Actual terms from lenders and dealers may differ.</p>
                                <p>Loan Shield is not liable for decisions made based on the information provided. Use of the service is at your own risk. This site and its content are provided "as is" without warranties of any kind, either express or implied.</p>
                                <p>By continuing, you acknowledge that you have read and understood this disclaimer.</p>
                            </div>
                            <div class="flex items-center justify-end gap-2 border-t border-zinc-200 p-4 dark:border-zinc-800">
                                <button @click="acceptedDisclaimer = true; showDisclaimerModal = false" class="rounded-md bg-emerald-700 hover:bg-emerald-600 px-4 py-2 text-white hover:bg-emerald-700 hover:bg-emerald-600">I understand</button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Analysis Results -->
            <section v-if="currentStep === 2 && analysisTriggered" class="bg-[#F8FAFC] py-6 md:py-10 dark:bg-zinc-900">
                <div class="mx-auto max-w-7xl px-4 lg:px-8">
                    <AnalyzeResults
                        v-if="loanAmount && apr && loanTerm"
                        class="mt-6"
                        :snapshot="valueSnapshot"
                        :condition="condition"
                        :loan-amount="loanAmount"
                        :down-payment="downPayment"
                        :trade-in-or-negative="tradeInOrNegative"
                        :apr="apr"
                        :loan-term="loanTerm"
                        :yearly-miles="yearlyMiles"
                        :mileage="mileage"
                        @reset="resetAll()"
                    />
                </div>
            </section>
        </div>
    </PageLayout>
</template>

<style scoped>
/* All styling handled with Tailwind classes for consistency */
</style>
