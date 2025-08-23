<script setup lang="ts">
import { computed, ref } from 'vue';

const principal = ref<number | null>(15000);
const rate = ref<number | null>(6.5); // APR %
const termMonths = ref<number | null>(60);

const monthlyPayment = computed(() => {
    const P = Number(principal.value ?? 0);
    const r = Number(rate.value ?? 0) / 100 / 12;
    const n = Number(termMonths.value ?? 0);
    if (!P || !n) return 0;
    if (r === 0) return P / n;
    const pow = Math.pow(1 + r, n);
    return (P * r * pow) / (pow - 1);
});
</script>

<template>
    <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
        <h3 class="mb-2 text-sm font-medium">Loan Calculator</h3>
        <div class="space-y-2">
            <input v-model.number="principal" type="number" min="0" step="500" placeholder="Loan amount" class="w-full rounded border px-3 py-2" />
            <div class="flex gap-2">
                <input v-model.number="rate" type="number" min="0" step="0.1" placeholder="APR %" class="w-full rounded border px-3 py-2" />
                <input v-model.number="termMonths" type="number" min="1" step="1" placeholder="Months" class="w-full rounded border px-3 py-2" />
            </div>
            <div class="rounded bg-emerald-50 p-2 text-sm text-emerald-800">
                Monthly payment: <span class="font-semibold">${{ monthlyPayment.toFixed(2) }}</span>
            </div>
        </div>
    </div>
</template>
