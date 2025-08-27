<script setup lang="ts">
import { computed } from 'vue';
import InfoTooltip from '@/pages/website/components/InfoTooltip.vue';

interface Snapshot {
  avg_price?: number | null;
  avg_prive_low?: number | null; // note: backend key has a typo
  avg_price_lower?: number | null;
  avg_price_average?: number | null;
  avg_price_high?: number | null;
  msrp_price?: number | null;
  delta_vs_msrp?: number | null;
  estimated_value?: number | null;
}

const props = defineProps<{
  snapshot: Snapshot | null | undefined;
  loading?: boolean;
  error?: string | null;
  // Vehicle summary
  year?: number | '';
  makeLabel?: string;
  modelLabel?: string;
  trimLabel?: string;
  mileage?: number | '';
  // Loan details
  loanAmount?: number | '';
  downPayment?: number | '';
  tradeInOrNegative?: number | '';
  apr?: number | '';
  loanTerm?: number | '';
  condition?: 'new' | 'used' | '';
}>();

const fmt = (n?: number | null) =>
  n === null || n === undefined ? '—' : n.toLocaleString(undefined, { style: 'currency', currency: 'USD', maximumFractionDigits: 0 });

const deltaLabel = computed(() => {
  const d = props.snapshot?.delta_vs_msrp ?? null;
  if (d === null) return '—';
  const sign = d > 0 ? '+' : '';
  return `${sign}${fmt(d)}`;
});

const hasAny = computed(() => {
  const s = props.snapshot || ({} as Snapshot);
  return (
    s.avg_price != null ||
    s.avg_prive_low != null ||
    s.avg_price_lower != null ||
    s.avg_price_average != null ||
    s.avg_price_high != null ||
    s.msrp_price != null ||
    s.delta_vs_msrp != null ||
    s.estimated_value != null
  );
});

const asNumber = (v: unknown): number | null => {
  if (v === '' || v === null || v === undefined) return null;
  const n = Number(v);
  return isNaN(n) ? null : n;
};

const totalLoanAmount = computed(() => {
  const loan = asNumber(props.loanAmount) ?? 0;
  const down = asNumber(props.downPayment) ?? 0;
  const trade = asNumber(props.tradeInOrNegative) ?? 0;
  // Net financed amount: loan - down - trade (positive trade reduces, negative trade increases)
  return loan - down - trade;
});

const hasLoanSection = computed(() => {
  return (
    asNumber(props.loanAmount) !== null ||
    asNumber(props.downPayment) !== null ||
    asNumber(props.tradeInOrNegative) !== null ||
    asNumber(props.apr) !== null ||
    asNumber(props.loanTerm) !== null
  );
});

const percentFmt = (v?: number | '' | null) => {
  const n = asNumber(v);
  if (n === null) return '—';
  return `${n.toFixed(1)}%`;
};

// Effective down payment: includes trade-in (positive) or negative equity (negative)
const effectiveDown = computed(() => {
  const down = asNumber(props.downPayment) ?? 0;
  const trade = asNumber(props.tradeInOrNegative) ?? 0;
  return down + trade;
});

// Price base for percent: prefer MSRP for new, otherwise used market average; fallback to derived loan+down
const priceBase = computed<number | null>(() => {
  const cond = props.condition;
  const msrp = props.snapshot?.msrp_price ?? null;
  const avg = props.snapshot?.avg_price_average ?? props.snapshot?.avg_price ?? null;
  if (cond === 'new' && msrp) return msrp;
  if (avg) return avg;
  const loan = asNumber(props.loanAmount);
  if (loan !== null) return loan + (effectiveDown.value ?? 0);
  return null;
});

const downPct = computed<number | null>(() => {
  const base = priceBase.value;
  if (!base || base <= 0) return null;
  return (effectiveDown.value / base) * 100;
});

// Determine highlight class per rules
const downPctClass = computed(() => {
  const pct = downPct.value;
  if (pct === null) return 'text-zinc-500';
  // Thresholds
  const isNew = props.condition === 'new';
  const goodThreshold = isNew ? 20 : 10; // Good ~20% for new, ~10% for used
  if (pct > 20) return 'text-emerald-700 dark:text-emerald-300'; // Best >20%
  if (pct <= 5) return 'text-red-700 dark:text-red-300'; // Bad 0–5%
  if (pct >= goodThreshold && pct <= 20) return 'text-amber-600 dark:text-amber-400'; // Good zone
  // Neutral between 5 and goodThreshold
  return 'text-zinc-600 dark:text-zinc-400';
});

const downPctLabel = computed(() => {
  const pct = downPct.value;
  return pct === null ? '—' : `${pct.toFixed(1)}%`;
});
</script>

<template>
  <div class="mt-8 rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
    <!-- Vehicle summary at the top -->
    <div class="mb-3 flex items-center justify-between">
      <h3 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Car Details</h3>
    </div>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-5">
      <div class="rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800/60">
        <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Year</p>
        <p class="mt-1 text-base font-medium text-zinc-900 dark:text-zinc-100">{{ (year ?? '') || '—' }}</p>
      </div>
      <div class="rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800/60">
        <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Make</p>
        <p class="mt-1 text-base font-medium text-zinc-900 dark:text-zinc-100">{{ makeLabel || '—' }}</p>
      </div>
      <div class="rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800/60">
        <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Model</p>
        <p class="mt-1 text-base font-medium text-zinc-900 dark:text-zinc-100">{{ modelLabel || '—' }}</p>
      </div>
      <div class="rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800/60">
        <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Trim</p>
        <p class="mt-1 text-base font-medium text-zinc-900 dark:text-zinc-100">{{ trimLabel || '—' }}</p>
      </div>
      <div class="rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800/60">
        <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Mileage</p>
        <p class="mt-1 text-base font-medium text-zinc-900 dark:text-zinc-100">{{ asNumber(mileage) !== null ? asNumber(mileage)?.toLocaleString() + ' mi' : '—' }}</p>
      </div>
    </div>

    <!-- Divider between make/model/trim and Current Market Snapshot -->
    <div class="my-5 border-t border-zinc-200 dark:border-zinc-800"></div>

    <div class="mb-3 flex items-center justify-between">
      <h3 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">
        Current Market Snapshot
        <InfoTooltip label="What these values mean">
          <div class="space-y-2">
            <p><strong>Average Used Price:</strong> Typical market price based on listings for similar vehicles.</p>
            <p><strong>Lower/Upper Range:</strong> Approximate range where many listings fall. Condition, mileage, and region affect this.</p>
            <p><strong>Market Average:</strong> Smoothed average; useful as a reference point.</p>
            <p><strong>MSRP:</strong> Manufacturer’s suggested retail price for new vehicles.</p>
            <p><strong>Delta vs MSRP:</strong> How far current market is from MSRP (negative = below MSRP, positive = above).</p>
          </div>
        </InfoTooltip>
      </h3>
      <span v-if="loading" class="text-sm text-zinc-500 dark:text-zinc-400">Loading…</span>
    </div>
    <p class="-mt-2 mb-3 text-xs text-zinc-500 dark:text-zinc-400">Estimates only — not exact or fully accurate. Actual market prices vary.</p>

    <p v-if="error" class="mb-3 text-sm text-red-600 dark:text-red-400">{{ error }}</p>

    <div v-if="snapshot && hasAny" class="grid grid-cols-1 gap-4 sm:[grid-template-columns:repeat(auto-fit,minmax(14rem,1fr))]">
      <div v-if="snapshot.avg_price != null" class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
        <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Average Used Price</p>
        <p class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-zinc-100">{{ fmt(snapshot.avg_price) }}</p>
      </div>
      <div v-if="(snapshot.avg_price_lower ?? snapshot.avg_prive_low) != null" class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
        <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Lower Range</p>
        <p class="mt-1 text-xl font-semibold text-zinc-900 dark:text-zinc-100">{{ fmt(snapshot.avg_price_lower ?? snapshot.avg_prive_low) }}</p>
      </div>
      <div v-if="snapshot.avg_price_high != null" class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
        <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Upper Range</p>
        <p class="mt-1 text-xl font-semibold text-zinc-900 dark:text-zinc-100">{{ fmt(snapshot.avg_price_high) }}</p>
      </div>

      <div v-if="snapshot.avg_price_average != null" class="rounded-lg bg-emerald-50 p-4 dark:bg-emerald-900/20">
        <p class="text-xs uppercase tracking-wide text-emerald-700 dark:text-emerald-300">Market Average</p>
        <p class="mt-1 text-xl font-semibold text-emerald-900 dark:text-emerald-200">{{ fmt(snapshot.avg_price_average) }}</p>
      </div>

      <div v-if="snapshot.estimated_value != null" class="rounded-lg bg-indigo-50 p-4 dark:bg-indigo-900/20">
        <p class="text-xs uppercase tracking-wide text-indigo-700 dark:text-indigo-300">Estimated Value</p>
        <p class="mt-1 text-xl font-semibold text-indigo-900 dark:text-indigo-200">{{ fmt(snapshot.estimated_value) }}</p>
      </div>

      <div v-if="snapshot.msrp_price != null" class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
        <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">MSRP</p>
        <p class="mt-1 text-xl font-semibold text-zinc-900 dark:text-zinc-100">{{ fmt(snapshot.msrp_price) }}</p>
      </div>

      <div v-if="snapshot.delta_vs_msrp != null" class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
        <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Delta vs MSRP
          <InfoTooltip label="Delta vs MSRP info">
            <div class="space-y-2">
              <p>Shows how the current market compares to MSRP.</p>
              <ul class="list-disc pl-5">
                <li>Negative value: market is below MSRP (potential savings).</li>
                <li>Positive value: market is above MSRP (higher demand/markup).</li>
                <li>Zero: roughly at MSRP.</li>
              </ul>
            </div>
          </InfoTooltip>
        </p>
        <p class="mt-1 text-xl font-semibold" :class="{
          'text-emerald-700 dark:text-emerald-300': (snapshot?.delta_vs_msrp ?? 0) < 0,
          'text-red-700 dark:text-red-300': (snapshot?.delta_vs_msrp ?? 0) > 0,
          'text-zinc-900 dark:text-zinc-100': (snapshot?.delta_vs_msrp ?? 0) === 0,
        }">{{ deltaLabel }}</p>
      </div>
    </div>

    <div v-else-if="!loading && !error" class="text-sm text-zinc-600 dark:text-zinc-400">
      No value data available for the selected trim yet.
    </div>

    <!-- Divider between current market snapshot and Interest Rate / Loan Details -->
    <div class="my-5 border-t border-zinc-200 dark:border-zinc-800" v-if="hasLoanSection"></div>

    <!-- Loan details section -->
    <div class="space-y-4" v-if="hasLoanSection">
      <div class="mb-2 flex items-center justify-between">
        <h3 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">
          Loan Details
          <InfoTooltip label="How we calculate these">
            <div class="space-y-2">
              <p><strong>Total Loan Amount:</strong> Loan Amount − Down Payment − Trade-In/Negative Equity.</p>
              <p><strong>Down Payment:</strong> We show your effective down payment, which includes trade-in (positive) or negative equity (negative).</p>
              <p><strong>APR & Term:</strong> Provided by you; used downstream to estimate payments.</p>
            </div>
          </InfoTooltip>
        </h3>
      </div>
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
        <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
          <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Loan Amount</p>
          <p class="mt-1 text-xl font-semibold text-zinc-900 dark:text-zinc-100">{{ fmt(asNumber(loanAmount)) }}</p>
        </div>
        <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
          <div class="flex items-center justify-between">
            <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Down Payment
              <InfoTooltip label="Down payment percent">
                <div class="space-y-1">
                  <p>Effective down payment includes your trade-in (positive) or negative equity (negative).</p>
                  <p>Percent is relative to MSRP (new) or market average/price when available.</p>
                </div>
              </InfoTooltip>
            </p>
            <p class="text-xs font-semibold" :class="downPctClass">{{ downPctLabel }}</p>
          </div>
          <p class="mt-1 text-xl font-semibold text-zinc-900 dark:text-zinc-100">{{ fmt(effectiveDown) }}</p>
        </div>
        <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
          <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Total Loan Amount</p>
          <p class="mt-1 text-xl font-semibold text-zinc-900 dark:text-zinc-100">{{ fmt(totalLoanAmount) }}</p>
        </div>
        <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
          <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Trade-In / Negative Equity</p>
          <p class="mt-1 text-xl font-semibold text-zinc-900 dark:text-zinc-100">{{ fmt(asNumber(tradeInOrNegative)) }}</p>
        </div>
      </div>

      <!-- Interest Rate and Loan Term below Loan Amount -->
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
          <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Interest Rate (APR)
            <InfoTooltip label="APR info">
              <div class="space-y-1">
                <p>APR is your yearly interest rate. Higher APR increases the total cost of borrowing.</p>
              </div>
            </InfoTooltip>
          </p>
          <p class="mt-1 text-xl font-semibold text-zinc-900 dark:text-zinc-100">{{ percentFmt(apr) }}</p>
        </div>
        <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
          <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Loan Term
            <InfoTooltip label="Loan term info">
              <div class="space-y-1">
                <p>Term is the length of your loan in months. Longer terms lower monthly payments but may increase total interest.</p>
              </div>
            </InfoTooltip>
          </p>
          <p class="mt-1 text-xl font-semibold text-zinc-900 dark:text-zinc-100">{{ asNumber(loanTerm) !== null ? asNumber(loanTerm) + ' months' : '—' }}</p>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Tailwind utility classes used for styling */
</style>
