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
import InteractiveLoanComparison from '@/components/pages/InteractiveLoanComparison.vue';
import FinancialCalculators from '@/components/pages/FinancialCalculators.vue';
import TrustSignals from '@/components/pages/TrustSignals.vue';
import Testimonials from '@/components/pages/Testimonials.vue';
</script>

<template>
    <Head title="Consumer Loan Shield — Compare Consumer Loans">
        <link rel="preconnect" href="https://rsms.me/" />
        <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
        <meta
            name="description"
            content="Analyze and compare consumer loans to avoid going underwater. Personalized insights, calculators, scam detection, and community ratings to help you make smarter financial choices."
        />
    </Head>

    <PageLayout>
        <div class="items-ceneter mx-auto">
            <!-- Hero -->
            <Hero
                :title="'Protect Your Wallet, Make Loans Work for You'"
                :subtitle="''"
                cta-text="Get Started / Compare Loans"
                cta-href="#compare"
                secondary-cta-text="How it works"
                secondary-cta-href="#how-it-works"
                background="none"
                align="left"
                size="lg"
            >
                <template #subtitle>
                    <p class="mt-2 text-base leading-relaxed text-[#706f6c] dark:text-[#A1A09A]">
                        Understand loan terms, uncover hidden fees, and recognize predatory tactics. Our interactive tools and expert guides empower you to make confident, affordable financial decisions—so you only commit to what you can truly afford.
                    </p>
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
                                    class="mt-5 inline-flex w-full items-center justify-center rounded-md  bg-emerald-700 bg-emerald-700 hover:bg-emerald-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-emerald-700 hover:bg-emerald-600"
                                    >Analyze Loan</a
                                >
                            </div>
                        </div>
                    </div>
                </template>
            </Hero>

            <!-- Value props -->
            <ValueProps />

            <!-- Interactive Comparison -->
            <InteractiveLoanComparison class="bg-white" />

            <!-- Financial Calculators -->
            <FinancialCalculators class="bg-[#F4F4F4]"/>

            <!-- Analyzer -->
            <Analyzer />

            <!-- Trust & Security -->
            <TrustSignals />

            <!-- Community & Testimonials -->
            <Testimonials />

            <!-- Email capture -->
            <EmailCapture />

            <!-- What we do -->
            <WhatWeDo />

            <!-- Blog Highlights -->
            <section class="bg-white py-14 dark:bg-zinc-950">
                <div class="mx-auto max-w-7xl px-4 lg:px-8">
                    <div class="mb-6 flex items-center justify-between">
                        <h2 class="text-2xl font-bold text-zinc-900 md:text-3xl dark:text-zinc-50">Latest from our blog</h2>
                        <a href="/blog" class="text-sm font-medium" style="color:#50C878;">View all</a>
                    </div>
                    <TopStoriesRail :posts="[]" />
                </div>
            </section>
        </div>
    </PageLayout>
</template>

<style scoped>
/* Smooth section scroll for in-page links */
html {
    scroll-behavior: smooth;
}
</style>
