<script setup lang="ts">
defineOptions({ name: 'Testimonials' });
</script>

<template>
  <section class="bg-white py-14 md:py-20 dark:bg-[#1A1A1A]">
    <div class="mx-auto max-w-7xl px-4 lg:px-8">
      <h2 class="text-2xl font-bold text-zinc-900 md:text-3xl dark:text-zinc-50">What our community says</h2>
      <div class="mt-8 grid gap-6 md:grid-cols-3">
        <figure class="rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-950">
          <blockquote class="text-zinc-700 dark:text-zinc-300">“I shaved 2.1% off my APR and avoided a sketchy add-on fee. The comparison tool made it obvious.”</blockquote>
          <figcaption class="mt-4 text-sm text-zinc-500 dark:text-zinc-400">Alex P. — Consolidated credit card debt</figcaption>
        </figure>
        <figure class="rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-950">
          <blockquote class="text-zinc-700 dark:text-zinc-300">“The calculators showed the true cost. I picked a shorter term and saved thousands.”</blockquote>
          <figcaption class="mt-4 text-sm text-zinc-500 dark:text-zinc-400">Monica R. — Personal loan</figcaption>
        </figure>
        <figure class="rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-950">
          <blockquote class="text-zinc-700 dark:text-zinc-300">“Finally a site that puts privacy first. No spam, just clear guidance.”</blockquote>
          <figcaption class="mt-4 text-sm text-zinc-500 dark:text-zinc-400">Derrick S. — Auto refinance</figcaption>
        </figure>
      </div>
    </div>
  </section>
</template>
