<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
defineOptions({ name: 'WhatWeDo' });
</script>

<template>
    <section class="bg-white py-14 md:py-20 dark:bg-zinc-950">
        <div class="mx-auto max-w-7xl px-4 lg:px-8">
            <div class="grid items-center gap-10 md:grid-cols-2">
                <!-- Content -->

                <!-- Image / Illustration -->
                <div class="mx-auto w-full max-w-md">
                    <div
                        class="rounded-2xl border border-zinc-200 bg-[url('/assets/images/car-shield.webp')] bg-cover bg-center bg-no-repeat p-5 text-white shadow-xl dark:border-zinc-800"
                    >
                        <div class="relative overflow-hidden rounded-xl bg-zinc-900/40 p-5">
                            <!-- Decorative circles -->
                            <div class="pointer-events-none absolute -top-8 -right-8 h-28 w-28 rounded-full bg-white/5 blur-xl"></div>
                            <div class="pointer-events-none absolute -bottom-10 -left-10 h-28 w-28 rounded-full  bg-emerald-700 hover:bg-emerald-600/10 blur-xl"></div>

                            <!-- Illustration: car + shield -->
                            <div class="mx-auto flex h-40 w-full items-center justify-center"></div>

                            <!-- Caption -->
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
                                            <p class="text-zinc-400">Find and Compare Offers</p>
                                            <p class="mt-1 font-semibold text-white">Compare easily...</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div>
                    <h2 class="text-2xl font-bold text-zinc-900 md:text-3xl dark:text-zinc-50">What we do</h2>
                    <p class="mt-4 text-lg leading-relaxed text-zinc-700 dark:text-zinc-300">
                        Managing loans and insurance should be empowering—not overwhelming. Consumer LoanShield gives you clear, reliable information and powerful tools to help you:
                    </p>
                    <ul class="mt-4 pl-6 text-zinc-700 dark:text-zinc-300">
                        <li class="flex items-start gap-2 text-lg leading-relaxed text-zinc-700 dark:text-zinc-300">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="mt-0.5 h-4 w-4 text-emerald-500">
                                <path
                                    fill-rule="evenodd"
                                    d="M16.704 5.29a1 1 0 010 1.42l-6.75 6.75a1 1 0 01-1.414 0L3.296 9.21a1 1 0 111.414-1.414l4.12 4.12 6.043-6.043a1 1 0 011.414 0z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                            <span>Understand loan and insurance terms so you know exactly what you’re committing to</span>
                        </li>
                        <li class="flex items-start gap-2 text-lg leading-relaxed text-zinc-700 dark:text-zinc-300">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="mt-0.5 h-4 w-4 text-emerald-500">
                                <path
                                    fill-rule="evenodd"
                                    d="M16.704 5.29a1 1 0 010 1.42l-6.75 6.75a1 1 0 01-1.414 0L3.296 9.21a1 1 0 111.414-1.414l4.12 4.12 6.043-6.043a1 1 0 011.414 0z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                            <span>
                                Compare offers side-by-side to find the best fit for your budget and lifestyle
                            </span>
                        </li>
                        <li class="flex items-start gap-2 text-lg leading-relaxed text-zinc-700 dark:text-zinc-300">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="mt-0.5 h-4 w-4 text-emerald-500">
                                <path
                                    fill-rule="evenodd"
                                    d="M16.704 5.29a1 1 0 010 1.42l-6.75 6.75a1 1 0 01-1.414 0L3.296 9.21a1 1 0 111.414-1.414l4.12 4.12 6.043-6.043a1 1 0 011.414 0z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                            <span>Spot predatory tactics used by lenders, insurers, and salespeople</span>
                        </li>
                    </ul>
                    <p class="mt-4 text-lg leading-relaxed text-zinc-700 dark:text-zinc-300">


                        With Consumer LoanShield, you’ll gain the knowledge to make informed, safe financial decisions, giving you confidence and control over your financial commitments.
                    </p>
                    <div class="mt-6">
                        <Link
                            :href="route('about')"
                            class="inline-flex items-center gap-2 rounded-full bg-emerald-700 hover:bg-emerald-600 px-5 py-2 text-sm font-medium text-white shadow-sm hover:bg-emerald-700 hover:bg-emerald-600 focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 focus:outline-none dark:focus:ring-offset-zinc-950"
                        >
                            Read More
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4">
                                <path
                                    d="M13.5 4.5l6 6-6 6m6-6H4.5"
                                    stroke="currentColor"
                                    stroke-width="1.5"
                                    fill="none"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
