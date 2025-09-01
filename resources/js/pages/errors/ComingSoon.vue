<script setup lang="ts">
import { ref } from 'vue';

const email = ref('');
const status = ref<'idle' | 'success' | 'error' | 'loading'>('idle');
const errorMsg = ref('');

async function getCaptchaToken(): Promise<string> {
    const siteKey = (document.querySelector('meta[name="captcha-site-key"]') as HTMLMetaElement | null)?.content || '';

    const anyWin = window as any;
    if (siteKey && anyWin.grecaptcha?.ready) {
        try {
            await anyWin.grecaptcha.ready();
            const tok = await anyWin.grecaptcha.execute(siteKey, { action: 'waitlist' });
            if (tok) return tok as string;
        } catch {}
    }

    if (siteKey && anyWin.hcaptcha?.execute) {
        try {
            const tok = await anyWin.hcaptcha.execute(siteKey, { async: true });
            if (tok) return tok as string;
        } catch {}
    }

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
                Accept: 'application/json',
            },
            body: JSON.stringify({
                email: email.value,
                source: 'coming_soon',
                captcha_token: captchaToken,
            }),
            credentials: 'same-origin',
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
    <div class="mx-auto flex min-h-dvh max-w-4xl items-center justify-center px-6">
        <div class="w-full text-center">
            <div class="mx-auto mb-8 flex items-center justify-center">
                <a
                    href="/"
                    class="inline-flex items-center gap-2 rounded-xl bg-secondary/60 px-3 py-2 text-sm font-medium text-foreground/80 ring-1 ring-border transition hover:bg-secondary hover:text-foreground"
                >
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-primary/10 text-primary">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M12 3l7 3v5c0 5-3.5 9-7 10-3.5-1-7-5-7-10V6l7-3z" />
                        </svg>
                    </span>
                    <span class="text-sm font-semibold">Consumer Loan Shield</span>
                </a>
            </div>

            <!-- Hero section -->
            <div class="rounded-2xl bg-white p-8 shadow-lg md:p-12 dark:bg-gray-900">
                <p class="text-xs font-medium tracking-wider text-muted-foreground uppercase">We’re getting ready</p>
                <h1 class="mt-2 text-3xl font-semibold text-gray-900 md:text-5xl dark:text-gray-100">Coming Soon</h1>
                <p class="mt-3 text-[15px] leading-relaxed text-muted-foreground">
                    Consumer Loan Shield is your upcoming one-stop platform for smarter, safer borrowing decisions. We’ll help you analyze loans,
                    avoid hidden costs, and confidently choose financing that protects your future. Join the waitlist and be the first to access tools
                    and insights when we launch.
                </p>
            </div>

            <!-- Extra context -->
            <div class="mt-12 grid gap-8 text-left md:grid-cols-3">
                <div class="rounded-xl bg-white p-6 shadow dark:bg-gray-800">
                    <h3 class="mb-2 text-lg font-semibold text-gray-900 dark:text-gray-100">Loan Analyzer Tools</h3>
                    <p class="text-sm text-muted-foreground">
                        Compare different loan options side-by-side, calculate total repayment costs, and uncover hidden fees before signing.
                    </p>
                </div>
                <div class="rounded-xl bg-white p-6 shadow dark:bg-gray-800">
                    <h3 class="mb-2 text-lg font-semibold text-gray-900 dark:text-gray-100">Educational Blog</h3>
                    <p class="text-sm text-muted-foreground">
                        Access clear, practical articles about borrowing, credit, debt management, and financial protection — updated regularly.
                    </p>
                </div>
                <div class="rounded-xl bg-white p-6 shadow dark:bg-gray-800">
                    <h3 class="mb-2 text-lg font-semibold text-gray-900 dark:text-gray-100">Early Access Updates</h3>
                    <p class="text-sm text-muted-foreground">
                        Be the first to know about new features, beta releases, and financial resources tailored to smarter loan decisions.
                    </p>
                </div>
                <!-- AI Feature Teaser Card -->
            </div>
            <div class="mt-12 grid gap-8 text-left md:grid-cols-12">
                <div class="w-full rounded-xl border bg-card p-6 text-card-foreground shadow-sm md:col-span-12">
                    <h3 class="text-lg font-semibold">
                        AI-Powered Insights
                        <span class="ml-2 inline-block rounded bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800">Coming Soon</span>
                    </h3>
                    <p class="mt-2 text-sm text-muted-foreground">
                        Our upcoming AI assistant will analyze your loan documents and financial situation, offering tailored insights, risk flags,
                        and personalized recommendations — helping you make smarter decisions with confidence.
                    </p>
                </div>
            </div>
            <div class="mx-auto mt-12 rounded-2xl border bg-white p-8 shadow-lg md:p-10 dark:bg-gray-900">
                <h2 class="text-xl font-semibold dark:text-white">Join the Waitlist</h2>
                <p class="mt-2 text-sm text-muted-foreground">Be the first to know when we launch and get early access to our loan tools.</p>

                <div class="mt-6 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    <input
                        v-model="email"
                        type="email"
                        placeholder="you@example.com"
                        class="input input-bordered w-full rounded-xl px-4 py-2 sm:w-72 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder:text-gray-400"
                        :class="{ 'border-red-500': status === 'error' }"
                        @keydown.enter="submit"
                    />
                    <button
                        class="rounded-xl bg-emerald-700 hover:bg-emerald-600 px-4 py-2 text-sm font-medium text-white shadow transition hover:bg-emerald-700 hover:bg-emerald-600 disabled:opacity-60 dark: bg-emerald-700 hover:bg-emerald-600 dark:hover:bg-emerald-700 hover:bg-emerald-600"
                        :disabled="status === 'loading'"
                        @click="submit"
                    >
                        <span v-if="status !== 'loading'">Notify me</span>
                        <span v-else>Submitting…</span>
                    </button>
                </div>

                <p v-if="status === 'success'" class="mt-4 text-green-600">Thanks! We’ll notify you when we launch.</p>
                <p v-if="status === 'error'" class="mt-4 text-red-600">{{ errorMsg }}</p>
            </div>

            <p class="mt-10 text-xs text-muted-foreground">
                Follow us for updates and early access. Together, we’ll make borrowing safer, clearer, and fairer.
            </p>
        </div>
    </div>
</template>
