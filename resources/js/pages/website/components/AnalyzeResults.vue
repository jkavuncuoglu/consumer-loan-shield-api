<script setup lang="ts">
import { computed, onMounted, onBeforeUnmount, ref, watch } from 'vue';
import * as echarts from 'echarts';

const emit = defineEmits<{ (e: 'reset'): void }>();

interface Snapshot {
  avg_price?: number | null;
  avg_prive_low?: number | null;
  avg_price_lower?: number | null;
  avg_price_average?: number | null;
  avg_price_high?: number | null;
  msrp_price?: number | null;
  delta_vs_msrp?: number | null;
  estimated_value?: number | null;
}

const props = defineProps<{
  snapshot: Snapshot | null | undefined;
  condition?: 'new' | 'used' | '';
  loanAmount?: number | '';
  downPayment?: number | '';
  tradeInOrNegative?: number | '';
  apr?: number | '';
  loanTerm?: number | '';
  yearlyMiles?: number | '';
  mileage?: number | '';
}>();

const asNumber = (v: unknown): number => {
  if (v === '' || v === null || v === undefined) return 0;
  const n = Number(v);
  return isNaN(n) ? 0 : n;
};

const fmtCurrency = (n: number) => n.toLocaleString(undefined, { style: 'currency', currency: 'USD', maximumFractionDigits: 2 });
const fmtPercent = (n: number) => `${n.toFixed(2)}%`;
const fmtMiles = (n: number) => `${Math.round(n).toLocaleString()} mi`;

const principal = computed(() => Math.max(0, asNumber(props.loanAmount) - asNumber(props.downPayment) - asNumber(props.tradeInOrNegative)));

const priceBase = computed<number>(() => {
  const est = props.snapshot?.estimated_value ?? null;
  const msrp = props.snapshot?.msrp_price ?? null;
  const avg = props.snapshot?.avg_price_average ?? props.snapshot?.avg_price ?? null;
  // Prefer estimated value if available; otherwise MSRP; otherwise average sale price; otherwise fallback
  if (est) return est;
  if (msrp) return msrp;
  if (avg) return avg;
  // fallback: inferred as loan + down (ignoring trade)
  const loan = asNumber(props.loanAmount);
  return loan + Math.max(0, asNumber(props.downPayment));
});

const ltv = computed(() => priceBase.value > 0 ? principal.value / priceBase.value : 0);

const n = computed(() => Math.max(1, Math.floor(asNumber(props.loanTerm))));
const r = computed(() => asNumber(props.apr) / 100 / 12);

// Monthly payment
const payment = computed(() => {
  const P = principal.value;
  const rr = r.value;
  const nn = n.value;
  if (P <= 0 || nn <= 0) return 0;
  if (rr === 0) return P / nn;
  const factor = Math.pow(1 + rr, nn);
  return P * rr * factor / (factor - 1);
});

// Amortization schedule and balances
interface Row { month: number; payment: number; interest: number; principal: number; balance: number; value: number; miles: number; }

function depreciationRate(month: number, condition?: 'new' | 'used' | '' ) {
  const mp: any = (props.yearlyMiles as any);
  const milesPerYear = (mp === '' || mp === null || mp === undefined) ? 12000 : (Number(mp) || 0);
  const factor = milesPerYear > 0 ? (milesPerYear / 12000) : 0;
  if (condition === 'new') {
    // Heavier in first year
    return (month <= 12 ? 0.015 : 0.008) * factor; // scale by yearly miles vs 12k baseline
  }
  return 0.008 * factor; // used ~0.8% per month baseline scaled by miles
}

const schedule = computed<Row[]>(() => {
  const rows: Row[] = [];
  const nn = n.value;
  let bal = principal.value;
  const rr = r.value;
  const pay = payment.value;
  let val = priceBase.value;
  const startMiles = asNumber(props.mileage);
  const milesPerYearRaw: any = (props.yearlyMiles as any);
  const milesPerYear = (milesPerYearRaw === '' || milesPerYearRaw === null || milesPerYearRaw === undefined) ? 12000 : (Number(milesPerYearRaw) || 0);
  const milesPerMonth = milesPerYear > 0 ? (milesPerYear / 12) : 0;
  for (let m = 1; m <= nn; m++) {
    const interest = rr === 0 ? 0 : bal * rr;
    let prin = Math.max(0, pay - interest);
    if (prin > bal) prin = bal; // last payment cap
    bal = Math.max(0, bal - prin);

    // Depreciate value
    const dep = depreciationRate(m, props.condition);
    val = val * (1 - dep);

    const miles = startMiles + m * milesPerMonth;
    rows.push({ month: m, payment: pay, interest, principal: prin, balance: bal, value: val, miles });
  }
  return rows;
});

const breakEvenMonth = computed<number | null>(() => {
  for (const row of schedule.value) {
    if (row.value >= row.balance) return row.month;
  }
  return null;
});

const totalPaid = computed(() => payment.value * n.value);

const endMiles = computed(() => {
  const rows = schedule.value;
  if (rows.length > 0) return rows[rows.length - 1].miles;
  return asNumber(props.mileage);
});

// Totals and end-of-term summary
const totalPrincipal = computed(() => principal.value);
const totalInterest = computed(() => Math.max(0, totalPaid.value - principal.value));
const lastBalance = computed(() => {
  const rows = schedule.value;
  return rows.length > 0 ? rows[rows.length - 1].balance : principal.value;
});
const lastValue = computed(() => {
  const rows = schedule.value;
  return rows.length > 0 ? rows[rows.length - 1].value : priceBase.value;
});
const lastEquity = computed(() => lastValue.value - lastBalance.value);

// Series for charting
const balanceSeries = computed(() => [principal.value, ...schedule.value.map(r => r.balance)]);
const valueSeries = computed(() => [priceBase.value, ...schedule.value.map(r => r.value)]);

// Amortization color logic
const NEAR_POS_THRESHOLD = 500; // USD distance to zero considered "near positive"
const equityClass = (eq: number) => {
  if (eq >= 0) return 'text-emerald-600 dark:text-emerald-400';
  if (Math.abs(eq) <= NEAR_POS_THRESHOLD) return 'text-yellow-600 dark:text-yellow-400';
  return 'text-red-600 dark:text-red-400';
};

// ECharts setup
const chartEl = ref<HTMLDivElement | null>(null);
const printRoot = ref<HTMLDivElement | null>(null);
let chart: echarts.ECharts | null = null;

// Local popups for Terms and Disclaimer within results
const showTermsModal = ref(false);
const showDisclaimerModal = ref(false);

function printPage() {
  const root = printRoot.value as HTMLElement | null;
  if (!root) { window.print(); return; }
  const details = root.querySelector('details');
  const scrollBox = details?.querySelector('div');
  // Save prior state
  const priorOpen = (details ? (details as HTMLDetailsElement).open : false);
  const priorMaxHeight = scrollBox ? (scrollBox as HTMLElement).style.maxHeight : '';
  const priorOverflow = scrollBox ? (scrollBox as HTMLElement).style.overflow : '';
  if (details) (details as HTMLDetailsElement).open = true;
  if (scrollBox) {
    (scrollBox as HTMLElement).style.maxHeight = 'none';
    (scrollBox as HTMLElement).style.overflow = 'visible';
  }
  // Trigger print
  window.onafterprint = () => {
    // restore
    if (details && !priorOpen) (details as HTMLDetailsElement).open = false;
    if (scrollBox) {
      (scrollBox as HTMLElement).style.maxHeight = priorMaxHeight;
      (scrollBox as HTMLElement).style.overflow = priorOverflow;
    }
    window.onafterprint = null;
  };
  window.print();
}

async function downloadPdf() {
  const el = printRoot.value as HTMLElement | null;
  if (!el) return;
  // Prepare: expand amortization and mark no-print items
  const details = el.querySelector('details');
  const scrollBox = details?.querySelector('div') as HTMLElement | undefined;
  const priorOpen = (details ? (details as HTMLDetailsElement).open : false);
  const priorMaxHeight = scrollBox ? scrollBox.style.maxHeight : '';
  const priorOverflow = scrollBox ? scrollBox.style.overflow : '';
  if (details) (details as HTMLDetailsElement).open = true;
  if (scrollBox) { scrollBox.style.maxHeight = 'none'; scrollBox.style.overflow = 'visible'; }

  try {
    const [{ jsPDF }, html2canvasMod] = await Promise.all([
      import('jspdf'),
      import('html2canvas'),
    ]);
    const html2canvas = (html2canvasMod as any).default || (html2canvasMod as any);

    const canvas = await html2canvas(el, {
      scale: 2,
      backgroundColor: '#ffffff',
      foreignObjectRendering: true,
      ignoreElements: (node: Element) => (node as HTMLElement).classList?.contains('no-print') || false,
      onclone: (doc: Document) => {
        const clonedRoot = doc.getElementById('analyze-results-print');
        if (clonedRoot) {
          clonedRoot.setAttribute('data-pdf', 'true');
        }
      },
    } as any);

    const imgData = canvas.toDataURL('image/png');
    const pdf = new jsPDF({ orientation: 'p', unit: 'pt', format: 'a4' });
    const pageWidth = pdf.internal.pageSize.getWidth();
    const pageHeight = pdf.internal.pageSize.getHeight();

    // Fit entire component to a single page (scaled down if necessary)
    const imgWidth = pageWidth;
    const imgHeight = (canvas.height * imgWidth) / canvas.width;

    if (imgHeight <= pageHeight) {
      pdf.addImage(imgData, 'PNG', 0, 0, imgWidth, imgHeight);
    } else {
      // Scale to fit height as well, preserving aspect ratio
      const ratio = Math.min(pageWidth / canvas.width, pageHeight / canvas.height);
      const w = canvas.width * ratio;
      const h = canvas.height * ratio;
      const x = (pageWidth - w) / 2;
      const yCentered = (pageHeight - h) / 2;
      pdf.addImage(imgData, 'PNG', x, yCentered, w, h);
    }

    pdf.save('analyze-results.pdf');
  } catch (e) {
    console.error('Failed to generate PDF', e);
  } finally {
    // Restore state
    if (details && !priorOpen) (details as HTMLDetailsElement).open = false;
    if (scrollBox) { scrollBox.style.maxHeight = priorMaxHeight; scrollBox.style.overflow = priorOverflow; }
  }
}

const months = computed(() => Array.from({ length: n.value + 1 }, (_, i) => i));

function getChartOption(): echarts.EChartsOption {
  const series: echarts.SeriesOption[] = [
    {
      name: 'Estimated Vehicle Value',
      type: 'line',
      showSymbol: false,
      smooth: true,
      color: '#10b981', // emerald-500 (green)
      data: valueSeries.value,
    },
    {
      name: 'Loan Balance',
      type: 'line',
      showSymbol: false,
      smooth: true,
      color: '#2563eb', // blue-600
      data: balanceSeries.value,
    },
  ];

  // Add a vertical dotted line at break-even month, if available
  if (breakEvenMonth.value !== null) {
    series.push({
      name: 'Break-even',
      type: 'line',
      data: [],
      // The line is drawn using markLine only
      markLine: {
        silent: true,
        symbol: ['none', 'none'],
        lineStyle: {
          color: '#6b7280', // zinc-500 gray
          type: 'dotted', // dotted effect
          opacity: 0.45, // lower opacity per requirement
          width: 2,
        },
        label: { show: false }, // keep minimal per requirement
        data: [
          { xAxis: breakEvenMonth.value as any },
        ],
      },
      // Ensure this helper series doesn't appear in the legend or tooltips
      tooltip: { show: false },
      emphasis: { disabled: true },
    } as echarts.SeriesOption);
  }

  return {
    grid: { left: 40, right: 16, top: 16, bottom: 28 },
    tooltip: { trigger: 'axis', valueFormatter: (v: any) => (typeof v === 'number' ? v.toLocaleString(undefined, { style: 'currency', currency: 'USD', maximumFractionDigits: 0 }) : v) },
    legend: { data: ['Estimated Vehicle Value', 'Loan Balance'] },
    xAxis: {
      type: 'category',
      name: 'Months',
      boundaryGap: false,
      data: months.value,
      axisLine: { lineStyle: { color: '#a1a1aa' } },
      axisLabel: { color: '#52525b' },
    },
    yAxis: {
      type: 'value',
      name: 'Amount ($)',
      axisLine: { lineStyle: { color: '#a1a1aa' } },
      axisLabel: { color: '#52525b', formatter: (v: number) => `$${Math.round(v)}` },
      splitLine: { lineStyle: { color: '#e5e7eb' } },
    },
    series,
  };
}

function renderChart() {
  if (!chartEl.value) return;
  if (!chart) {
    chart = echarts.init(chartEl.value);
    window.addEventListener('resize', handleResize);
  }
  chart.setOption(getChartOption());
}

function handleResize() {
  if (chart) chart.resize();
}

onMounted(() => {
  renderChart();
});

watch([months, balanceSeries, valueSeries, breakEvenMonth], () => {
  if (chart) chart.setOption(getChartOption(), true);
});

onBeforeUnmount(() => {
  if (chart) {
    chart.dispose();
    chart = null;
  }
  window.removeEventListener('resize', handleResize);
});

</script>

<template>
  <div id="analyze-results-print" ref="printRoot" class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
    <div class="mb-4 flex items-center justify-between">
      <h3 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Loan vs Vehicle Value Projection</h3>
      <div class="flex items-center gap-3">
        <div class="text-xs text-zinc-500 dark:text-zinc-400">Term: {{ n }} mo • APR: {{ (asNumber(apr) || 0).toFixed(2) }}%</div>
        <div class="flex items-center gap-2 no-print">
          <button @click="printPage" type="button" class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-2.5 py-1.5 text-xs font-medium text-zinc-700 shadow-sm hover:bg-zinc-50 focus:outline-none focus:ring-2 focus:ring-emerald-400 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
            <svg viewBox="0 0 24 24" class="mr-1.5 h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 9V4h12v5M6 14H4a2 2 0 01-2-2v-1a2 2 0 012-2h16a2 2 0 012 2v1a2 2 0 01-2 2h-2M7 14h10v6H7z"/></svg>
            Print
          </button>
          <button @click="downloadPdf" type="button" class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-2.5 py-1.5 text-xs font-medium text-zinc-700 shadow-sm hover:bg-zinc-50 focus:outline-none focus:ring-2 focus:ring-emerald-400 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
            <svg viewBox="0 0 24 24" class="mr-1.5 h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6"/><path d="M12 11v6"/><path d="M9 14h6"/></svg>
            PDF
          </button>
        </div>
      </div>
    </div>

    <!-- Chart (ECharts) -->
    <div class="relative w-full overflow-hidden">
      <div ref="chartEl" class="h-64 w-full"></div>
    </div>

    <!-- Metrics -->
    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-4">
      <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
        <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Monthly Payment</p>
        <p class="mt-1 text-xl font-semibold text-zinc-900 dark:text-zinc-100">{{ fmtCurrency(payment) }}</p>
      </div>
      <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
        <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Total Paid</p>
        <p class="mt-1 text-xl font-semibold text-zinc-900 dark:text-zinc-100">{{ fmtCurrency(totalPaid) }}</p>
      </div>
      <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
        <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Initial LTV</p>
        <p class="mt-1 text-xl font-semibold text-zinc-900 dark:text-zinc-100">{{ priceBase > 0 ? fmtPercent(ltv * 100) : '—' }}</p>
      </div>
      <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
        <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Est. End Mileage</p>
        <p class="mt-1 text-xl font-semibold text-zinc-900 dark:text-zinc-100">{{ fmtMiles(endMiles) }}</p>
      </div>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
      <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
        <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Break-even Month</p>
        <p class="mt-1 text-xl font-semibold text-zinc-900 dark:text-zinc-100">{{ breakEvenMonth ?? '—' }}</p>
      </div>
      <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
        <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Loan Principal</p>
        <p class="mt-1 text-xl font-semibold text-zinc-900 dark:text-zinc-100">{{ fmtCurrency(principal) }}</p>
      </div>
      <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
        <p class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Est. Vehicle Starting Value</p>
        <p class="mt-1 text-xl font-semibold text-zinc-900 dark:text-zinc-100">{{ fmtCurrency(priceBase) }}</p>
      </div>
    </div>

    <!-- Amortization table -->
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
              <th class="px-4 py-2 text-left font-semibold dark:text-zinc-100">Est. Value</th>
              <th class="px-4 py-2 text-left font-semibold dark:text-zinc-100">Est. Mileage</th>
              <th class="px-4 py-2 text-left font-semibold dark:text-zinc-100">Amortization</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in schedule" :key="row.month" class="odd:bg-white even:bg-zinc-50 dark:odd:bg-zinc-900 dark:even:bg-zinc-800/40">
              <td class="px-4 py-2 dark:text-zinc-100">{{ row.month }}</td>
              <td class="px-4 py-2 dark:text-zinc-100">{{ fmtCurrency(row.payment) }}</td>
              <td class="px-4 py-2 dark:text-zinc-100">{{ fmtCurrency(row.interest) }}</td>
              <td class="px-4 py-2 dark:text-zinc-100">{{ fmtCurrency(row.principal) }}</td>
              <td class="px-4 py-2 dark:text-zinc-100">{{ fmtCurrency(row.balance) }}</td>
              <td class="px-4 py-2 dark:text-zinc-100">{{ fmtCurrency(row.value) }}</td>
              <td class="px-4 py-2 dark:text-zinc-100">{{ fmtMiles(row.miles) }}</td>
              <td class="px-4 py-2" :class="equityClass(row.value - row.balance)">{{ fmtCurrency(row.value - row.balance) }}</td>
            </tr>
          </tbody>
          <tfoot class="bg-zinc-100 dark:bg-zinc-800/70">
            <tr class="font-semibold">
              <td class="px-4 py-2 text-zinc-700 dark:text-zinc-200">Totals</td>
              <td class="px-4 py-2 text-zinc-700 dark:text-zinc-200">{{ fmtCurrency(totalPaid) }}</td>
              <td class="px-4 py-2 text-zinc-700 dark:text-zinc-200">{{ fmtCurrency(totalInterest) }}</td>
              <td class="px-4 py-2 text-zinc-700 dark:text-zinc-200">{{ fmtCurrency(totalPrincipal) }}</td>
              <td class="px-4 py-2 text-zinc-700 dark:text-zinc-200">{{ fmtCurrency(lastBalance) }}</td>
              <td class="px-4 py-2 text-zinc-700 dark:text-zinc-200">{{ fmtCurrency(lastValue) }}</td>
              <td class="px-4 py-2 text-zinc-700 dark:text-zinc-200">{{ fmtMiles(endMiles) }}</td>
              <td class="px-4 py-2" :class="equityClass(lastEquity)">{{ fmtCurrency(lastEquity) }}</td>
            </tr>
          </tfoot>
        </table>
      </div>
    </details>

    <!-- Legal and actions row -->
    <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between no-print">
      <div class="text-xs text-zinc-600 dark:text-zinc-400">
        Terms and Conditions apply. <button type="button" class="underline decoration-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-300" @click="showTermsModal = true">Read</button>
        • Legal Disclaimer: <button type="button" class="underline decoration-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-300" @click="showDisclaimerModal = true">View</button>
      </div>
      <div class="flex items-center gap-2">
        <button type="button" @click="emit('reset')" class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-4 py-2 text-sm font-medium text-zinc-800 shadow-sm hover:bg-zinc-50 focus:outline-none focus:ring-2 focus:ring-emerald-400 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100">Analyze another loan</button>
      </div>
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
          <p>These Terms and Conditions govern your use of the Loan Shield Car Analyzer. Estimates are for informational purposes only and do not constitute financial advice.</p>
          <p>Values are based on aggregated market data and may not reflect the exact price offered by sellers or lenders. Verify all information before entering any agreement.</p>
        </div>
        <div class="flex items-center justify-end gap-2 border-t border-zinc-200 p-4 dark:border-zinc-800">
          <button @click="showTermsModal = false" class="rounded-md bg-emerald-700 hover:bg-emerald-600 px-4 py-2 text-white hover:bg-emerald-700 hover:bg-emerald-600">I understand</button>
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
          <p>The information provided is not a commitment to lend or an insurance policy. Calculations may vary; actual terms may differ.</p>
          <p>Loan Shield is not liable for decisions made based on this information. Use at your own risk.</p>
        </div>
        <div class="flex items-center justify-end gap-2 border-t border-zinc-200 p-4 dark:border-zinc-800">
          <button @click="showDisclaimerModal = false" class="rounded-md bg-emerald-700 hover:bg-emerald-600 px-4 py-2 text-white hover:bg-emerald-700 hover:bg-emerald-600">I understand</button>
        </div>
      </div>
    </div>

  </div>
</template>

<style scoped>
/***** Minimal styling relies on Tailwind *****/
</style>
<style>
/* Print only the Analyze Results component */
@media print {
  body * { visibility: hidden !important; }
  #analyze-results-print, #analyze-results-print * { visibility: visible !important; }
  #analyze-results-print { position: absolute; left: 0; top: 0; width: 100%; }
  .no-print { display: none !important; }
  /* Expand amortization in print */
  #analyze-results-print details { open: open; }
  #analyze-results-print details > div { max-height: none !important; overflow: visible !important; }
  /* Remove rounded corners in print */
  #analyze-results-print, #analyze-results-print * { border-radius: 0 !important; border: 0 none !important; }
}

/* PDF mode color and background normalization to avoid OKLCH issues */
#analyze-results-print[data-pdf="true"] { color: #111 !important; background: #fff !important; }
#analyze-results-print[data-pdf="true"] * { color: #111 !important; background: #fff !important; background-image: none !important; box-shadow: none !important; border-radius: 0 !important; }
</style>
