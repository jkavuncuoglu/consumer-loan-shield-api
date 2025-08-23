<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';

interface KpisSocial {
    [status: string]: number;
}
interface TopCategory {
    name: string;
    cnt: number;
}

const props = defineProps<{
    title?: string;
    chartData: { labels: string[]; series: number[][] };
    kpis: { totalPosts: number; publishedLast30: number; drafts: number; totalComments: number; social: KpisSocial };
    topCategories: TopCategory[];
}>();

const chartEl = ref<HTMLElement | null>(null);
let chart: any = null;

async function initChart() {
    if (!chartEl.value) return;
    const echartsMod: any = await import('echarts');
    const echarts = echartsMod.default ?? echartsMod;
    chart = echarts.init(chartEl.value);
    chart.setOption({
        tooltip: { trigger: 'axis' },
        xAxis: { type: 'category', data: props.chartData.labels },
        yAxis: { type: 'value' },
        grid: { left: 40, right: 20, top: 20, bottom: 40 },
        series: props.chartData.series.map((s) => ({ type: 'line', smooth: true, data: s, name: 'Published' })),
    });
    window.addEventListener('resize', resizeChart);
}

function resizeChart() {
    if (chart && chart.resize) chart.resize();
}

onMounted(() => {
    initChart();
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', resizeChart);
    if (chart && chart.dispose) chart.dispose();
});
</script>

<template>
    <AdminLayout :title="title || 'Reports'">
        <Head title="Reports" />
        <section class="space-y-6 p-6">
            <h1 class="text-2xl font-semibold">Reports</h1>

            <!-- KPI Cards -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                    <div class="text-sm text-zinc-500">Total Posts</div>
                    <div class="mt-1 text-2xl font-semibold">{{ kpis.totalPosts }}</div>
                </div>
                <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                    <div class="text-sm text-zinc-500">Published (last 30 days)</div>
                    <div class="mt-1 text-2xl font-semibold">{{ kpis.publishedLast30 }}</div>
                </div>
                <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                    <div class="text-sm text-zinc-500">Drafts</div>
                    <div class="mt-1 text-2xl font-semibold">{{ kpis.drafts }}</div>
                </div>
                <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                    <div class="text-sm text-zinc-500">Total Comments</div>
                    <div class="mt-1 text-2xl font-semibold">{{ kpis.totalComments }}</div>
                </div>
            </div>

            <!-- Charts & Lists -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="rounded-lg border border-zinc-200 bg-white p-4 lg:col-span-2 dark:border-zinc-800 dark:bg-zinc-900">
                    <div class="mb-2 text-sm font-medium text-zinc-700 dark:text-zinc-300">Published posts (last 6 months)</div>
                    <div ref="chartEl" class="h-[300px] w-full" />
                </div>

                <div class="space-y-6">
                    <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="mb-2 text-sm font-medium text-zinc-700 dark:text-zinc-300">Social posts by status</div>
                        <ul class="space-y-1 text-sm">
                            <li v-for="(v, k) in kpis.social" :key="k" class="flex justify-between">
                                <span class="text-zinc-500 capitalize">{{ k }}</span>
                                <span class="font-medium">{{ v }}</span>
                            </li>
                        </ul>
                    </div>

                    <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="mb-2 text-sm font-medium text-zinc-700 dark:text-zinc-300">Top categories</div>
                        <ul class="space-y-1 text-sm">
                            <li v-for="c in topCategories" :key="c.name" class="flex justify-between">
                                <span class="text-zinc-500">{{ c.name }}</span>
                                <span class="font-medium">{{ c.cnt }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>
    </AdminLayout>
</template>
