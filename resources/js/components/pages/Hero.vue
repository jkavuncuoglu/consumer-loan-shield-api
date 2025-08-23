<script setup lang="ts">
import { computed } from 'vue';

interface Props {
    title?: string;
    subtitle?: string;
    ctaText?: string;
    ctaHref?: string;
    secondaryCtaText?: string;
    secondaryCtaHref?: string;
    background?: 'none' | 'subtle' | 'brand';
    align?: 'left' | 'center';
    size?: 'sm' | 'md' | 'lg';
}

const props = withDefaults(defineProps<Props>(), {
    title: '',
    subtitle: '',
    ctaText: '',
    ctaHref: '#',
    secondaryCtaText: '',
    secondaryCtaHref: '#',
    background: 'none',
    align: 'left',
    size: 'md',
});

defineOptions({ name: 'Hero' });

const containerClasses = computed(() => {
    const alignMap = {
        left: 'items-start text-left',
        center: 'items-center text-center',
    } as const;

    const sizeMap = {
        sm: 'py-8 gap-3',
        md: 'py-12 gap-4',
        lg: 'py-16 gap-6',
    } as const;

    const bgMap = {
        none: '',
        subtle: 'bg-white dark:bg-[#161615] shadow-[inset_0_0_0_1px_rgba(26,26,0,0.16)] dark:shadow-[inset_0_0_0_1px_#fffaed2d] rounded-lg',
        brand: 'bg-[#fff2f2] dark:bg-[#1D0002] rounded-lg',
    } as const;

    return ['w-full flex flex-col', alignMap[props.align], sizeMap[props.size], bgMap[props.background]].join(' ');
});

const hasPrimaryCta = computed(() => !!props.ctaText);
const hasSecondaryCta = computed(() => !!props.secondaryCtaText);
</script>

<template>
    <section class="relative overflow-hidden bg-[#FDFDFC] dark:bg-[#0a0a0a]">
        <div class="mx-auto grid max-w-7xl grid-cols-1 items-center gap-10 px-4 py-14 md:grid-cols-2 md:py-20 lg:px-8">
            <div>
                <h1 class="text-4xl leading-tight font-extrabold text-zinc-900 md:text-5xl dark:text-zinc-50">
                    Simplifying auto loans and insurance
                </h1>
                <p class="mt-4 text-lg leading-relaxed text-zinc-700 dark:text-zinc-300">
                    Navigate auto loans and insurance with confidence using our comprehensive tools. Compare offers, spot hidden fees, and choose the
                    right protection for your ride.
                </p>
                <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                    <a
                        href="#analyze"
                        class="inline-flex items-center justify-center rounded-md bg-emerald-600 px-5 py-3 text-white shadow-sm transition hover:bg-emerald-700 focus:ring-2 focus:ring-emerald-400 focus:outline-none"
                        >Get Started</a
                    >
                    <a
                        href="#how-it-works"
                        class="inline-flex items-center justify-center rounded-md border border-zinc-300 px-5 py-3 text-zinc-800 transition hover:border-zinc-400 dark:border-zinc-700 dark:text-zinc-100 dark:hover:border-zinc-600"
                        >How it works</a
                    >
                </div>

                <!-- Trust bullets -->
                <ul class="mt-6 grid grid-cols-1 gap-3 text-sm text-zinc-600 sm:grid-cols-3 dark:text-zinc-400">
                    <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>No spam or ads</li>
                    <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>Bank-level security</li>
                    <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>Free to get started</li>
                </ul>
            </div>

            <!-- Mock dashboard card -->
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
                                <span class="text-sm text-zinc-300">Dashboard</span>
                            </div>
                        </div>
                        <p class="text-lg font-semibold">Welcome back!</p>
                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <div class="rounded-lg bg-white/5 p-3">
                                <p class="text-xs text-zinc-400">Active Loans</p>
                                <p class="mt-1 text-2xl font-semibold">5</p>
                            </div>
                            <div class="rounded-lg bg-white/5 p-3">
                                <p class="text-xs text-zinc-400">Total Loan Amount</p>
                                <p class="mt-1 text-2xl font-semibold">${{ (18000).toLocaleString() }}</p>
                            </div>
                        </div>
                        <a
                            href="#analyze"
                            class="mt-5 inline-flex w-full items-center justify-center rounded-md bg-emerald-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-emerald-600"
                            >Analyze Loan</a
                        >
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
/* No additional CSS; all styling via Tailwind classes for consistency with project */
</style>
