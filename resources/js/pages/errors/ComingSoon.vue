<script setup lang="ts">
import { ref } from 'vue';

const email = ref('');
const status = ref<'idle' | 'success' | 'error' | 'loading'>('idle');
const errorMsg = ref('');

async function getCaptchaToken(): Promise<string> {
  const siteKey = (document.querySelector('meta[name="captcha-site-key"]') as HTMLMetaElement | null)?.content || '';

  // Try Google reCAPTCHA v3
  const anyWin = window as any;
  if (siteKey && anyWin.grecaptcha?.ready) {
    try {
      await anyWin.grecaptcha.ready();
      const tok = await anyWin.grecaptcha.execute(siteKey, { action: 'waitlist' });
      if (tok) return tok as string;
    } catch {}
  }

  // Try hCaptcha
  if (siteKey && anyWin.hcaptcha?.execute) {
    try {
      const tok = await anyWin.hcaptcha.execute(siteKey, { async: true });
      if (tok) return tok as string;
    } catch {}
  }

  // Fallback: no captcha available
  return '';
}

const submit = async () => {
  errorMsg.value = '';
  if (!email.value || !/.+@.+\..+/.test(email.value)) {
    errorMsg.value = 'Please enter a valid email address.';
    status.value = 'error';
    return;
  }
  status.value = 'loading';

  const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content || '';
  const captchaToken = await getCaptchaToken();

  try {
    const res = await fetch('/waitlist', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrf,
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        email: email.value,
        source: 'coming_soon',
        captcha_token: captchaToken
      }),
      credentials: 'same-origin'
    });

    if (!res.ok) {
      const j = await res.json().catch(() => ({}));
      throw new Error((j && (j.message || j.errors?.email?.[0])) || 'Failed to subscribe. Please try again.');
    }

    status.value = 'success';
    email.value = '';
  } catch (e: any) {
    status.value = 'error';
    errorMsg.value = e?.message || 'Failed to subscribe. Please try again.';
  }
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
          <input v-model="email" type="email" placeholder="you@example.com" class="input input-bordered w-full sm:w-80" />
          <button class="bg-emerald-600 hover:bg-emerald-700 text-white dark:bg-emerald-500 dark:hover:bg-emerald-600 rounded-xl px-4 py-2 text-sm font-medium shadow transition disabled:opacity-60" :disabled="status === 'loading'" @click="submit">
            <span v-if="status !== 'loading'">Notify me</span>
            <span v-else>Submitting…</span>
          </button>
        </div>

        <p v-if="status === 'success'" class="mt-4 text-green-600">Thanks! We’ll notify you when we launch.</p>
        <p v-if="status === 'error'" class="mt-4 text-red-600">{{ errorMsg }}</p>
      </div>

      <p class="mt-6 text-xs text-muted-foreground">Follow us for updates and early access.</p>
    </div>
  </div>
</template>
