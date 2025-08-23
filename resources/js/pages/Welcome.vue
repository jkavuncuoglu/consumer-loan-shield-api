<script setup lang="ts">
import PageLayout from '@/layouts/PageLayout.vue';
import { Head } from '@inertiajs/vue3';

// Section components
import Analyzer from '@/components/pages/Analyzer.vue';
import EmailCapture from '@/components/pages/EmailCapture.vue';
import Faq from '@/components/pages/Faq.vue';
import Hero from '@/components/pages/Hero.vue';
import HowItWorks from '@/components/pages/HowItWorks.vue';
import ValueProps from '@/components/pages/ValueProps.vue';
import WhatWeDo from '@/components/pages/WhatWeDo.vue';
import TopStoriesRail from '@/pages/blog/components/TopStoriesRail.vue';
</script>

<template>
    <Head title="Consumer Loan Shield — Auto">
        <link rel="preconnect" href="https://rsms.me/" />
        <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
        <meta
            name="description"
            content="Navigate auto loans and insurance with confidence. Analyze offers, estimate payments, and avoid hidden fees with Consumer Loan Shield Auto."
        />
    </Head>

    <PageLayout>
        <div class="items-ceneter mx-auto">
            <!-- Hero -->
            <Hero
                :title="'Simplifying auto loans and insurance'"
                :subtitle="''"
                cta-text="Get Started"
                cta-href="#analyze"
                secondary-cta-text="How it works"
                secondary-cta-href="#how-it-works"
                background="none"
                align="left"
                size="lg"
            >
                <template #subtitle>
                    <p class="mt-2 text-base leading-relaxed text-[#706f6c] dark:text-[#A1A09A]">
                        Navigate auto loans and insurance with confidence using our comprehensive tools. Compare offers, spot hidden fees, and choose
                        the right protection for your ride.
                    </p>
                    <ul class="mt-4 grid grid-cols-1 gap-3 text-sm text-zinc-600 sm:grid-cols-3 dark:text-zinc-400">
                        <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>No spam or ads</li>
                        <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>Bank-level security</li>
                        <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>Free to get started</li>
                    </ul>
                </template>

                <template #media>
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
                </template>
            </Hero>

            <!-- Value props -->
            <ValueProps />

            <!-- Analyzer -->
            <Analyzer />

            <!-- How it works -->
            <HowItWorks />

            <!-- Email capture -->
            <EmailCapture />

            <!-- What we do -->
            <WhatWeDo />

            <!-- FAQ -->
            <Faq />

            <!-- Top Stories -->
            <TopStoriesRail :posts="[]" />
        </div>
    </PageLayout>
</template>

<style scoped>
/* Smooth section scroll for in-page links */
html {
    scroll-behavior: smooth;
}
</style>
