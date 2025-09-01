<script setup lang="ts">
import Hero from '@/components/pages/Hero.vue';
import PageLayout from '@/layouts/PageLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="About Us – Consumer Loan Shield Auto">
        <meta
            name="description"
            content="Our mission is to protect car buyers from bad loans and hidden costs. Learn how Consumer Loan Shield Auto helps you buy smarter and stress-free."
        />
    </Head>

    <PageLayout>
        <!-- Hero: match Welcome page style -->
        <Hero
            :title="'Protecting every car buyer from bad loans and hidden costs'"
            cta-text="Start Loan Analyzer"
            cta-href="/analyze/car_loan"
            secondary-cta-text="How it works"
            secondary-cta-href="/#how-it-works"
            background="none"
            align="left"
            size="lg"
        >
            <template #subtitle>
                <p class="mt-2 text-base leading-relaxed text-[#706f6c] dark:text-[#A1A09A]">
                    We’re on a mission to make auto financing transparent. Get the tools, insights, and confidence to secure a loan that fits your
                    life—not the dealer’s playbook.
                </p>
                <ul class="mt-4 grid grid-cols-1 gap-3 text-sm text-zinc-600 sm:grid-cols-3 dark:text-zinc-400">
                    <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-700 hover:bg-emerald-600"></span>No spam or ads</li>
                    <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-700 hover:bg-emerald-600"></span>Bank-level security</li>
                    <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-700 hover:bg-emerald-600"></span>Free to get started</li>
                </ul>
            </template>
        </Hero>

        <!-- Section: Our mission -->
        <section class="bg-emerald-50 py-14 md:py-20 dark:bg-zinc-950">
            <div class="mx-auto grid max-w-7xl grid-cols-1 items-center gap-10 px-4 lg:grid-cols-2 lg:px-8">
                <div>
                    <h2 class="text-2xl font-bold text-zinc-900 md:text-3xl dark:text-zinc-50">Why we exist</h2>
                    <p class="mt-4 text-lg leading-relaxed text-zinc-700 dark:text-zinc-300">
                        Too many buyers drive off the lot with loans that grow faster than their car’s value. We built Consumer Loan Shield Auto to
                        change that—by giving you clarity before you sign.
                    </p>
                    <p class="mt-4 text-zinc-700 dark:text-zinc-300">
                        Our tools help you analyze loan terms, forecast total costs, and spot sneaky tactics that quietly inflate what you pay. When
                        you understand your numbers, you stay in control.
                    </p>
                </div>

                <!-- Visual card to mirror Welcome page aesthetic -->
                <div class="mx-auto w-full max-w-md">
                    <div
                        class="rounded-2xl border border-zinc-200 bg-[url('/assets/images/car-shield.webp')] bg-cover bg-center bg-no-repeat p-5 text-white shadow-xl dark:border-zinc-800"
                    >
                        <div class="relative overflow-hidden rounded-xl bg-zinc-900/40 p-5">
                            <div class="pointer-events-none absolute -top-8 -right-8 h-28 w-28 rounded-full bg-white/5 blur-xl"></div>
                            <div class="pointer-events-none absolute -bottom-10 -left-10 h-28 w-28 rounded-full  bg-emerald-700 hover:bg-emerald-600/10 blur-xl"></div>
                            <div class="mx-auto flex h-40 w-full items-center justify-center"></div>
                            <div class="mt-4 grid grid-cols-2 gap-3 text-xs text-zinc-300">
                                <div class="rounded-lg bg-white/25 p-3">
                                    <div class="flex items-start gap-2">
                                        <svg
                                            xmlns="http://www.w3.org/2000/svg"
                                            viewBox="0 0 20 20"
                                            fill="currentColor"
                                            class="mt-0.5 h-4 w-4 text-emerald-500"
                                        >
                                            <path
                                                fill-rule="evenodd"
                                                d="M16.704 5.29a1 1 0 010 1.42l-6.75 6.75a1 1 0 01-1.414 0L3.296 9.21a1 1 0 111.414-1.414l4.12 4.12 6.043-6.043a1 1 0 011.414 0z"
                                                clip-rule="evenodd"
                                            />
                                        </svg>
                                        <div>
                                            <p class="text-zinc-400">Loan Insight</p>
                                            <p class="mt-1 font-semibold text-white">Understand your terms</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="rounded-lg bg-white/5 p-3">
                                    <p class="text-zinc-400">Compare Offers</p>
                                    <p class="mt-1 font-semibold text-white">Side-by-side clarity</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section: What you get -->
        <section class="bg-emerald-50 py-14 md:py-20 dark:bg-zinc-900">
            <div class="mx-auto max-w-7xl px-4 lg:px-8">
                <h2 class="text-2xl font-bold text-zinc-900 md:text-3xl dark:text-white">What you get with Consumer Loan Shield Auto</h2>
                <div class="mt-8 grid gap-6 md:grid-cols-3">
                    <div class="rounded-xl border border-emerald-200 p-6 dark:border-zinc-800">
                        <p class="font-semibold text-zinc-900 dark:text-zinc-100">Loan Analyzer</p>
                        <p class="mt-2 text-zinc-600 dark:text-zinc-400">
                            Instantly see monthly payments, total interest, and risk of going underwater.
                        </p>
                    </div>
                    <div class="rounded-xl border border-emerald-200 p-6 dark:border-zinc-800">
                        <p class="font-semibold text-zinc-900 dark:text-zinc-100">Real-world cost view</p>
                        <p class="mt-2 text-zinc-600 dark:text-zinc-400">Estimate maintenance and ownership costs—avoid payment shock later.</p>
                    </div>
                    <div class="rounded-xl border border-emerald-200 p-6 dark:border-zinc-800">
                        <p class="font-semibold text-zinc-900 dark:text-zinc-100">Dealer tactic guardrails</p>
                        <p class="mt-2 text-zinc-600 dark:text-zinc-400">Spot add-ons, inflated fees, and bad financing before they cost you.</p>
                    </div>
                </div>
                <div class="mt-8">
                    <Link
                        href="/analyze/car_loan"
                        class="inline-flex items-center gap-2 rounded-md bg-emerald-700 hover:bg-emerald-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-emerald-700 hover:bg-emerald-600"
                    >
                        Start analyzing your loan
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="h-4 w-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.6"
                        >
                            <path d="M5 12h14M13 5l7 7-7 7" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </Link>
                </div>
            </div>
        </section>

        <!-- Section: Partners / advertisers -->
        <section class="grid grid-cols-1 justify-items-center bg-white py-14 md:grid-cols-2 md:py-20 dark:bg-zinc-950">
            <div class="mx-auto max-w-7xl px-4 text-center lg:px-8">
                <h2 class="text-2xl font-bold text-zinc-900 md:text-3xl dark:text-zinc-50">Opportunities for advertisers</h2>
                <div class="mt-4">
                    <p class="text-lg leading-relaxed text-zinc-700 dark:text-zinc-300">
                        We partner with lenders, refi providers, and trusted auto services who put consumers first. Reach a high-intent audience
                        looking for transparent financing and ownership options.
                    </p>
                </div>
            </div>
            <div class="rounded-xl border border-dashed border-emerald-200 p-6 dark:border-zinc-700">
                <img src="/assets/images/partner-with-us.png" alt="Partner logos" class="mx-auto w-auto" />
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Interested?</p>
                <Link
                    href="/contact?topic=advertising"
                    class="mt-2 inline-flex items-center rounded-md border border-emerald-600 px-4 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-50 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-900"
                >
                    Learn about advertising
                </Link>
            </div>
        </section>

        <!-- CTA band -->
        <section id="cta" class="bg-emerald-50 py-12 text-zinc-900 md:py-16">
            <div class="mx-auto max-w-7xl px-4 lg:px-8">
                <div
                    class="flex flex-col items-start justify-between gap-6 rounded-2xl bg-gradient-to-br from-emerald-200 to-emerald-100 p-8 md:flex-row md:items-center"
                >
                    <div>
                        <h3 class="text-2xl font-bold md:text-3xl">Check your loan health in seconds</h3>
                        <p class="mt-2 text-zinc-700">No credit check. No spam. Just clarity before you buy.</p>
                    </div>
                    <Link
                        href="/analyze/car_loan"
                        class="inline-flex items-center justify-center rounded-md bg-white px-5 py-3 text-sm font-semibold text-emerald-700 shadow-sm hover:bg-zinc-100"
                    >
                        Start free
                    </Link>
                </div>
            </div>
        </section>
    </PageLayout>
</template>

<style scoped>
/* Keep lists readable inside content blocks */
ul {
    list-style: disc;
    padding-left: 1.25rem;
}
</style>
