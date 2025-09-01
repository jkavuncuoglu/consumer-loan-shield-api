<script setup lang="ts">
defineOptions({ name: 'TrustSignals' });
</script>

<template>
  <section class="bg-[#f4f4f4] py-14 md:py-20 dark:bg-zinc-950">
    <div class="mx-auto max-w-7xl px-4 lg:px-8">
      <h2 class="text-2xl font-bold text-zinc-900 md:text-3xl dark:text-zinc-50">Security & Trust</h2>
      <div class="mt-8 grid gap-6 md:grid-cols-3">
        <div class="rounded-xl bg-white shadow border border-zinc-200 p-6 dark:border-zinc-800">
          <div class="mb-3 inline-flex h-10 w-10 items-center justify-center rounded-full" style="background-color:#F4F4F4;">
            <svg viewBox="0 0 24 24" class="h-5 w-5 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3a5 5 0 00-5 5v3a2 2 0 01-2 2h14a2 2 0 01-2-2V8a5 5 0 00-5-5z"/><path d="M5 13v4a3 3 0 003 3h8a3 3 0 003-3v-4"/></svg>
          </div>
          <p class="font-semibold text-zinc-900 dark:text-zinc-100">Secure by design</p>
          <p class="mt-1 text-zinc-600 dark:text-zinc-400">Encryption in transit and at rest. We never sell your data.</p>
        </div>
        <div class="rounded-xl bg-white shadow border border-zinc-200 p-6 dark:border-zinc-800">
          <div class="mb-3 inline-flex h-10 w-10 items-center justify-center rounded-full" style="background-color:#F4F4F4;">
            <svg viewBox="0 0 24 24" class="h-5 w-5 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 7l-8 10-5-5"/></svg>
          </div>
          <p class="font-semibold text-zinc-900 dark:text-zinc-100">Expert backed</p>
          <p class="mt-1 text-zinc-600 dark:text-zinc-400">Guidance aligned with consumer rights and industry best practices.</p>
        </div>
        <div class="rounded-xl bg-white shadow border border-zinc-200 p-6 dark:border-zinc-800">
          <div class="mb-3 inline-flex h-10 w-10 items-center justify-center rounded-full" style="background-color:#F4F4F4;">
            <svg viewBox="0 0 24 24" class="h-5 w-5 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
          </div>
          <p class="font-semibold text-zinc-900 dark:text-zinc-100">Fast & private</p>
          <p class="mt-1 text-zinc-600 dark:text-zinc-400">Instant insights without credit checks or broker spam.</p>
        </div>
      </div>
    </div>
  </section>
</template>
