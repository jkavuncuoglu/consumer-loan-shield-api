<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import * as echarts from 'echarts';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

interface Props {
    result?: any | null;
    last_inputs?: Record<string, any>;
}

const props = defineProps<Props>();

const form = useForm({
    car_make: props.last_inputs?.car_make || '',
    car_model: props.last_inputs?.car_model || '',
    car_year: props.last_inputs?.car_year || '',
    car_trim: props.last_inputs?.car_trim || '',
    mileage: props.last_inputs?.mileage || '',

    loan_amount: props.last_inputs?.loan_amount || '',
    down_payment: props.last_inputs?.down_payment || '',
    interest_rate: props.last_inputs?.interest_rate || '',
    loan_term_months: props.last_inputs?.loan_term_months || '',
    monthly_payment: props.last_inputs?.monthly_payment || '',
    trade_in_value: props.last_inputs?.trade_in_value || '',
    kbb_value: props.last_inputs?.kbb_value || '',
});

const submit = () => {
    form.post(route('loan-analyzer.store'));
};

const graph = computed(() => props.result?.graph || null);
const warnings = computed(() => props.result?.warnings || null);

// Chart utils for width/scroll
const xStep = 20; // pixels per month for clear month-by-month spacing
const chart = computed(() => {
    const g = graph.value;
    if (!g || !g.months || !g.balances || g.balances.length === 0) {
        return null;
    }
    const months: number[] = g.months as number[];
    const balances: number[] = g.balances as number[];
    const carValues: number[] | null = Array.isArray(g.car_values) ? (g.car_values as number[]) : null;
    const maxY = Math.max(...balances, ...(carValues && carValues.length ? carValues : []));
    const width = Math.max(600, (months.length - 1) * xStep + 80); // padding for axes/legend
    const plotWidth = (months.length - 1) * xStep;
    return { months, balances, carValues, maxY, width, plotWidth };
});

// ECharts integration
const chartEl = ref<HTMLDivElement | null>(null);
let chartInstance: echarts.ECharts | null = null;

function renderEChart() {
    const c = chart.value;
    if (!chartEl.value || !c) return;

    if (!chartInstance) {
        chartInstance = echarts.init(chartEl.value);
    }

    const series = [
        {
            name: 'Balance',
            type: 'line',
            smooth: false,
            showSymbol: false,
            data: c.balances,
            lineStyle: { width: 2, color: '#2563eb' },
        },
    ] as echarts.SeriesOption[];

    if (c.carValues && c.carValues.length) {
        series.push({
            name: 'Car value',
            type: 'line',
            smooth: false,
            showSymbol: false,
            data: c.carValues,
            lineStyle: { width: 2, color: '#16a34a' },
        } as echarts.SeriesOption);
    }

    const option: echarts.EChartsOption = {
        tooltip: {
            trigger: 'axis',
            valueFormatter: (v) => (typeof v === 'number' ? `$${v.toFixed(2)}` : `${v}`),
        },
        grid: { left: 48, right: 16, top: 24, bottom: 40 },
        legend: { top: 0 },
        xAxis: {
            type: 'category',
            name: 'Month',
            boundaryGap: false,
            data: c.months,
            axisLabel: {
                formatter: (v: string, idx: number) => (idx % 3 === 0 ? `${v}` : ''),
            },
            axisTick: {
                alignWithLabel: true,
                interval: (idx: number) => idx % 3 === 0,
            },
            splitLine: {
                show: true,
                interval: (idx: number) => idx % 3 === 0,
            },
        },
        yAxis: {
            type: 'value',
            axisLabel: {
                formatter: (val: number) => `$${Number(val).toLocaleString()}`,
            },
        },
        series,
    };

    chartInstance.setOption(option, true);
    // Make chart fill parent width responsively
    if (chartEl.value) {
        chartEl.value.style.width = '100%';
        chartEl.value.style.height = '260px';
    }
    chartInstance.resize();
}

function disposeChart() {
    if (chartInstance) {
        chartInstance.dispose();
        chartInstance = null;
    }
}

const handleResize = () => chartInstance?.resize();

onMounted(() => {
    renderEChart();
    window.addEventListener('resize', handleResize);
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', handleResize);
    disposeChart();
});

watch(chart, () => {
    // If no data, dispose chart; else render/update
    if (!chart.value) {
        disposeChart();
    } else {
        renderEChart();
    }
});

function fmtMoney(n: number | null | undefined) {
    if (n === null || n === undefined) return '-';
    const sign = n < 0 ? '-' : '';
    const v = Math.abs(n);
    return `${sign}$${v.toFixed(2)}`;
}
</script>

<template>
    <AppLayout>
        <Head title="Loan Analyzer" />

        <div class="space-y-8 px-4 py-6">
            <Heading title="Loan Analyzer" description="Evaluate your auto loan with amortization, LTV, and car value over time" />

            <form @submit.prevent="submit" class="grid gap-6 md:grid-cols-2">
                <div class="col-span-2 md:col-span-2">
                    <h3 class="text-base font-semibold">Vehicle</h3>
                </div>
                <div class="grid gap-2">
                    <Label for="car_make">Make</Label>
                    <Input id="car_make" v-model="form.car_make" placeholder="Toyota" />
                    <InputError :message="form.errors.car_make" />
                </div>
                <div class="grid gap-2">
                    <Label for="car_model">Model</Label>
                    <Input id="car_model" v-model="form.car_model" placeholder="Camry" />
                    <InputError :message="form.errors.car_model" />
                </div>
                <div class="grid gap-2">
                    <Label for="car_year">Year</Label>
                    <Input id="car_year" v-model="form.car_year" type="number" placeholder="2022" />
                    <InputError :message="form.errors.car_year" />
                </div>
                <div class="grid gap-2">
                    <Label for="car_trim">Trim</Label>
                    <Input id="car_trim" v-model="form.car_trim" placeholder="XLE" />
                    <InputError :message="form.errors.car_trim" />
                </div>
                <div class="grid gap-2">
                    <Label for="mileage">Mileage (optional)</Label>
                    <Input id="mileage" v-model="form.mileage" type="number" placeholder="25000" />
                    <InputError :message="form.errors.mileage" />
                </div>

                <div class="col-span-2 mt-4 md:col-span-2">
                    <h3 class="text-base font-semibold">Loan</h3>
                </div>
                <div class="grid gap-2">
                    <Label for="loan_amount">Loan amount</Label>
                    <Input id="loan_amount" v-model="form.loan_amount" type="number" step="0.01" placeholder="25000" />
                    <InputError :message="form.errors.loan_amount" />
                </div>
                <div class="grid gap-2">
                    <Label for="down_payment">Down payment</Label>
                    <Input id="down_payment" v-model="form.down_payment" type="number" step="0.01" placeholder="2000" />
                    <InputError :message="form.errors.down_payment" />
                </div>
                <div class="grid gap-2">
                    <Label for="interest_rate">Interest rate (APR %)</Label>
                    <Input id="interest_rate" v-model="form.interest_rate" type="number" step="0.01" placeholder="6.5" />
                    <InputError :message="form.errors.interest_rate" />
                </div>
                <div class="grid gap-2">
                    <Label for="loan_term_months">Loan term (months)</Label>
                    <Input id="loan_term_months" v-model="form.loan_term_months" type="number" placeholder="60" />
                    <InputError :message="form.errors.loan_term_months" />
                </div>
                <div class="grid gap-2">
                    <Label for="monthly_payment">Monthly payment (optional)</Label>
                    <Input id="monthly_payment" v-model="form.monthly_payment" type="number" step="0.01" placeholder="Auto-calc if blank" />
                    <InputError :message="form.errors.monthly_payment" />
                </div>
                <div class="grid gap-2">
                    <Label for="trade_in_value">Trade-in value or negative equity</Label>
                    <Input id="trade_in_value" v-model="form.trade_in_value" type="number" step="0.01" placeholder="e.g. -1500 for negative equity" />
                    <InputError :message="form.errors.trade_in_value" />
                </div>
                <div class="grid gap-2">
                    <Label for="kbb_value">Market value (optional)</Label>
                    <Input id="kbb_value" v-model="form.kbb_value" type="number" step="0.01" placeholder="Enter market value to compare" />
                    <InputError :message="form.errors.kbb_value" />
                </div>

                <div class="col-span-2">
                    <Button type="submit" :disabled="form.processing">Analyze</Button>
                </div>
            </form>

            <div v-if="props.result" class="space-y-6">
                <div class="rounded-lg border p-4">
                    <h3 class="mb-2 font-semibold">Summary</h3>
                    <div
                        v-if="props.result.notes?.non_amortizing"
                        class="mb-3 rounded border border-amber-200 bg-amber-50 p-2 text-xs text-amber-700"
                    >
                        Warning: The provided monthly payment is too low to amortize the loan (does not cover monthly interest). Results show only the
                        first period; outstanding balance would not decrease.
                    </div>
                    <div class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">
                        <div>
                            <span class="text-muted-foreground">Total debt:</span>
                            <span class="font-medium">${{ props.result.calculations.total_debt.toFixed(2) }}</span>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Principal financed:</span>
                            <span class="font-medium">${{ props.result.calculations.principal_financed.toFixed(2) }}</span>
                        </div>
                        <div>
                            <span class="text-muted-foreground">APR:</span> <span class="font-medium">{{ props.result.inputs.interest_rate }}%</span>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Term:</span>
                            <span class="font-medium">{{ props.result.inputs.loan_term_months }} months</span>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Monthly payment:</span>
                            <span class="font-medium">${{ props.result.inputs.monthly_payment.toFixed(2) }}</span>
                        </div>
                        <div v-if="props.result.inputs.kbb_value">
                            <span class="text-muted-foreground">Market value:</span>
                            <span class="font-medium">${{ props.result.inputs.kbb_value.toFixed(2) }}</span>
                        </div>
                        <div v-if="props.result.calculations.initial_ltv_percent !== null">
                            <span class="text-muted-foreground">Initial LTV:</span>
                            <span class="font-medium">{{ props.result.calculations.initial_ltv_percent }}%</span>
                        </div>
                        <div v-if="props.result.calculations.compare_to_kbb">
                            <span class="text-muted-foreground">Market comparison:</span>
                            <span class="font-medium"
                                >{{ props.result.calculations.compare_to_kbb }} (Δ ${{ props.result.calculations.kbb_delta.toFixed(2) }})</span
                            >
                        </div>
                    </div>
                </div>

                <div v-if="chart" class="rounded-lg border p-4">
                    <h3 class="mb-2 font-semibold">Loan balance vs. car value over time</h3>
                    <div class="w-full">
                        <div class="bg-white" ref="chartEl" :style="{ width: '100%', height: '260px' }"></div>
                    </div>
                </div>

                <div v-if="warnings && props.result.inputs.kbb_value" class="space-y-2 rounded-lg border p-4">
                    <h3 class="font-semibold">Underwater Warning System</h3>
                    <div class="text-sm">
                        <div
                            :class="{
                                'text-red-600': warnings.ltv_warning_level === 'critical',
                                'text-amber-600': warnings.ltv_warning_level === 'warning',
                                'text-green-600': warnings.ltv_warning_level === 'ok',
                            }"
                        >
                            Your Loan-to-Value Ratio: {{ warnings.ltv_now_percent }}%
                            <span v-if="warnings.underwater_now" class="ml-2"
                                >(You are {{ fmtMoney(warnings.underwater_amount_now) }} underwater)</span
                            >
                        </div>
                        <div v-if="warnings.months_to_positive_equity !== null" class="mt-1">
                            📉 You’ll reach positive equity in {{ warnings.months_to_positive_equity }} months
                        </div>
                        <div v-else class="mt-1">📉 Positive equity not reached within the analyzed term</div>
                        <div v-if="warnings.months_depreciation_faster > 0" class="mt-1">
                            🚩 Your car will depreciate faster than your payments for the first {{ warnings.months_depreciation_faster }} months
                        </div>
                        <div v-if="warnings.extra_50_saves_months !== null" class="mt-1">
                            ✅ Adding an extra $50/month could reduce this by {{ warnings.extra_50_saves_months }} months
                        </div>
                    </div>

                    <div class="mt-3 text-sm">
                        <div v-if="warnings.underwater_now" class="text-red-600">Red indicator: Current loan balance &gt; current car value</div>
                        <div v-if="warnings.ltv_now_percent !== null && warnings.ltv_now_percent > 100" class="text-red-600">
                            Red indicator: LTV &gt; 100% (critical)
                        </div>
                        <div v-else-if="warnings.ltv_now_percent !== null && warnings.ltv_now_percent > 80" class="text-amber-600">
                            Warning: LTV &gt; 80%
                        </div>
                    </div>
                </div>

                <div class="overflow-auto rounded-lg border p-4">
                    <h3 class="mb-2 font-semibold">Amortization schedule</h3>
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left">
                                <th class="py-2 pr-3">Month</th>
                                <th class="py-2 pr-3">Payment</th>
                                <th class="py-2 pr-3">Interest</th>
                                <th class="py-2 pr-3">Principal</th>
                                <th class="py-2 pr-3">Balance</th>
                                <th class="py-2 pr-3" v-if="props.result.inputs.kbb_value">LTV %</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in props.result.amortization_schedule" :key="row.month" class="border-t">
                                <td class="py-2 pr-3">{{ row.month }}</td>
                                <td class="py-2 pr-3">${{ row.payment.toFixed(2) }}</td>
                                <td class="py-2 pr-3">${{ row.interest.toFixed(2) }}</td>
                                <td class="py-2 pr-3">${{ row.principal.toFixed(2) }}</td>
                                <td class="py-2 pr-3">${{ row.balance.toFixed(2) }}</td>
                                <td class="py-2 pr-3" v-if="props.result.inputs.kbb_value">
                                    {{ row.ltv !== null ? row.ltv.toFixed(2) + '%' : '-' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
