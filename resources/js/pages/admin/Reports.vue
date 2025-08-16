<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';

const props = defineProps<{ title?: string; chartData: { labels: string[]; series: number[][] } }>();
let chartEl = ref<HTMLElement | null>(null);

onMounted(async () => {
  // Lazy load ApexCharts from CDN
  const script = document.createElement('script');
  script.src = 'https://cdn.jsdelivr.net/npm/apexcharts';
  script.onload = () => {
    // @ts-ignore
    const chart = new (window as any).ApexCharts(chartEl.value, {
      chart: { type: 'line', height: 300 },
      series: props.chartData.series.map((s) => ({ data: s, name: 'Series' })),
      xaxis: { categories: props.chartData.labels },
    });
    chart.render();
  };
  document.head.appendChild(script);
});
</script>

<template>
  <AdminLayout :title="title || 'Reports'">
    <Head title="Reports" />
    <section class="p-6 space-y-6">
      <h1 class="text-2xl font-semibold">Reports</h1>
      <div ref="chartEl" />
    </section>
  </AdminLayout>
</template>
