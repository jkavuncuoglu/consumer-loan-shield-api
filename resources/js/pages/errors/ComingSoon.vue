<script setup lang="ts">
const notify = () => {
  const el = document.getElementById('notify-email') as HTMLInputElement | null;
  if (!el) return;
  // Placeholder action — integrate with your newsletter or backend as needed
  el.value = '';
  alert('Thanks! We will notify you when we launch.');
};
</script>

<template>
  <div class="mx-auto flex min-h-dvh max-w-3xl items-center justify-center px-6">
    <div class="w-full text-center">
      <div class="mx-auto mb-8 flex items-center justify-center">
        <a href="/" class="inline-flex items-center gap-2 rounded-xl bg-secondary/60 px-3 py-2 text-sm font-medium text-foreground/80 ring-1 ring-border transition hover:bg-secondary hover:text-foreground">
          <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-primary/10 text-primary">
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8">
              <path d="M12 3l7 3v5c0 5-3.5 9-7 10-3.5-1-7-5-7-10V6l7-3z" />
            </svg>
          </span>
          <span class="text-sm">Consumer Loan Shield</span>
        </a>
      </div>

      <div class="rounded-2xl shadow-lg p-8 md:p-12 bg-white dark:bg-gray-900">
        <p class="text-xs font-medium uppercase tracking-wider text-muted-foreground">We’re getting ready</p>
        <h1 class="mt-2 text-3xl md:text-5xl font-semibold text-gray-900 dark:text-gray-100">Coming Soon</h1>
        <p class="mt-3 text-[15px] leading-relaxed text-muted-foreground">
          We’re working hard behind the scenes. Sign up below and we’ll let you know when we launch.
        </p>

        <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
          <input id="notify-email" type="email" placeholder="you@example.com" class="input input-bordered w-full sm:w-80" />
          <button class="bg-blue-600 hover:bg-blue-700 text-white dark:bg-blue-500 dark:hover:bg-blue-600 rounded-xl px-4 py-2 text-sm font-medium shadow transition" @click="notify">
            Notify me
          </button>
        </div>
      </div>

      <p class="mt-6 text-xs text-muted-foreground">Follow us for updates and early access.</p>
    </div>
  </div>
</template>
