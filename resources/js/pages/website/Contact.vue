<script setup lang="ts">
import antiBot from '@/directives/antiBot';
import PageLayout from '@/layouts/PageLayout.vue';
import { Head } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';

const vAntiBot = antiBot;

type CaptchaConfig = {
    enabled: boolean;
    provider: 'recaptcha_v3' | 'hcaptcha';
    site_key: string;
    v3_min_score?: number;
    actions?: { contact?: string; comment?: string };
    honeypot_enabled?: boolean;
    honeypot_field?: string;
    min_submit_seconds?: number;
};

const form = ref({
    name: '',
    email: '',
    subject: '',
    message: '',
});

const errors = ref<Record<string, string>>({});
const globalError = ref<string | null>(null);
const submitting = ref(false);
const submitted = ref(false);

const security = ref<CaptchaConfig>({
    enabled: false,
    provider: 'recaptcha_v3',
    site_key: '',
    v3_min_score: 0.5,
    actions: { contact: 'contact', comment: 'comment' },
    honeypot_enabled: true,
    honeypot_field: 'company',
    min_submit_seconds: 2,
});

const ts = ref<number>(0);
const honeypotValue = ref('');
let hcaptchaWidgetId: number | null = null;
let captchaScriptLoaded = false;

function validate() {
    const e: Record<string, string> = {};
    if (!form.value.name.trim()) e.name = 'Name is required';
    if (!/.+@.+\..+/.test(form.value.email)) e.email = 'Valid email is required';
    if (!form.value.message.trim()) e.message = 'Please enter a message';
    errors.value = e;
    return Object.keys(e).length === 0;
}

function csrfToken(): string | null {
    const el = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
    return el?.content || null;
}

async function fetchSecurityConfig() {
    try {
        const res = await fetch('/api/security/captcha-config', { headers: { Accept: 'application/json' } });
        if (res.ok) {
            const json = (await res.json()) as CaptchaConfig;
            security.value = { ...security.value, ...json };
            // Load provider script if needed
            await ensureCaptchaScript();
        }
    } catch {
        // ignore; fall back to disabled
    }
}

function loadScript(src: string): Promise<void> {
    return new Promise((resolve, reject) => {
        // If a script with same src already exists, resolve when it loads
        const existing = Array.from(document.getElementsByTagName('script')).find((s) => s.src === src);
        if (existing) {
            existing.addEventListener('load', () => resolve());
            existing.addEventListener('error', () => reject(new Error('Script load error')));
            // If it might already be loaded, resolve next tick
            setTimeout(() => resolve(), 0);
            return;
        }
        const s = document.createElement('script');
        s.src = src;
        s.async = true;
        s.defer = true;
        s.onload = () => resolve();
        s.onerror = () => reject(new Error('Script load error'));
        document.head.appendChild(s);
    });
}

async function ensureCaptchaScript() {
    if (captchaScriptLoaded) return;
    if (!security.value.enabled || !security.value.site_key) return;
    if (security.value.provider === 'hcaptcha') {
        await loadScript('https://js.hcaptcha.com/1/api.js?render=explicit');
        // Prepare an invisible widget container if not present
        const container = document.getElementById('hcaptcha-invisible') as HTMLDivElement | null;
        if (container && (window as any).hcaptcha && hcaptchaWidgetId === null) {
            try {
                hcaptchaWidgetId = (window as any).hcaptcha.render(container, {
                    sitekey: security.value.site_key,
                    size: 'invisible',
                    callback: () => {
                        /* handled in execute promise */
                    },
                });
            } catch {
                // ignore
            }
        }
    } else {
        await loadScript(`https://www.google.com/recaptcha/api.js?render=${encodeURIComponent(security.value.site_key)}`);
    }
    captchaScriptLoaded = true;
}

async function getCaptchaToken(): Promise<string> {
    if (!security.value.enabled || !security.value.site_key) return '';
    const action = security.value.actions?.contact || 'contact';
    if (security.value.provider === 'hcaptcha') {
        await ensureCaptchaScript();
        const h = (window as any).hcaptcha;
        if (!h) return '';
        // Ensure widget exists
        if (hcaptchaWidgetId === null) {
            const container = document.getElementById('hcaptcha-invisible') as HTMLDivElement | null;
            if (container) {
                hcaptchaWidgetId = h.render(container, { sitekey: security.value.site_key, size: 'invisible' });
            }
        }
        if (hcaptchaWidgetId === null) return '';
        return new Promise<string>((resolve) => {
            try {
                // hcaptcha.execute returns a promise if async: true is passed
                const maybePromise = h.execute(hcaptchaWidgetId, { async: true });
                if (maybePromise && typeof maybePromise.then === 'function') {
                    maybePromise.then((token: string) => resolve(token)).catch(() => resolve(''));
                } else {
                    // Fallback: wait for getResponse after execute
                    setTimeout(() => {
                        try {
                            const token = h.getResponse(hcaptchaWidgetId as any) || '';
                            resolve(token);
                        } catch {
                            resolve('');
                        }
                    }, 500);
                }
            } catch {
                resolve('');
            }
        });
    } else {
        await ensureCaptchaScript();
        const gre = (window as any).grecaptcha;
        if (!gre || !gre.ready) return '';
        return new Promise<string>((resolve) => {
            try {
                gre.ready(async () => {
                    try {
                        const token = await gre.execute(security.value.site_key, { action });
                        resolve(token || '');
                    } catch {
                        resolve('');
                    }
                });
            } catch {
                resolve('');
            }
        });
    }
}

async function onSubmit() {
    globalError.value = null;
    if (!validate()) return;
    submitting.value = true;
    const payload: any = {
        name: form.value.name,
        email: form.value.email,
        subject: form.value.subject,
        message: form.value.message,
        ts: ts.value,
    };
    const hpField = security.value.honeypot_field || 'company';
    payload[hpField] = honeypotValue.value;

    try {
        const captcha_token = await getCaptchaToken();
        if (captcha_token) payload.captcha_token = captcha_token;

        const token = csrfToken();
        const res = await fetch('/contact', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                ...(token ? { 'X-CSRF-TOKEN': token } : {}),
            },
            body: JSON.stringify(payload),
        });

        const json = await res.json().catch(() => ({}));
        if (!res.ok) {
            const msg = (json && json.message) || 'Failed to send message';
            globalError.value = msg;
            submitting.value = false;
            return;
        }

        submitting.value = false;
        submitted.value = true;
        // Optionally clear fields
        form.value.subject = '';
        form.value.message = '';
    } catch (e: any) {
        globalError.value = e?.message || 'Failed to send message';
        submitting.value = false;
    }
}

onMounted(async () => {
    ts.value = Date.now();
    await fetchSecurityConfig();
});
</script>

<template>
    <Head title="Contact Us – Consumer Loan Shield Auto">
        <meta
            name="description"
            content="Get in touch with Consumer Loan Shield Auto. We’re here to help with questions, feedback, partnerships, and support."
        />
    </Head>

    <PageLayout>
        <section class="bg-white py-14 md:py-20 dark:bg-zinc-950">
            <div class="mx-auto max-w-7xl px-4 lg:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <h1 class="text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl dark:text-zinc-50">Contact Us</h1>
                    <p class="mt-3 text-zinc-700 dark:text-zinc-300">
                        Questions about auto loans, partnerships, or the platform? Send us a message—we usually reply within one business day.
                    </p>
                </div>

                <div class="mt-12 grid gap-10 md:grid-cols-2">
                    <!-- Contact details -->
                    <div class="space-y-6">
                        <ul class="space-y-3 text-sm text-zinc-600 dark:text-zinc-400">
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-700 hover:bg-emerald-600"></span> No credit checks required to use our tools
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-700 hover:bg-emerald-600"></span> We never sell your personal information
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-700 hover:bg-emerald-600"></span> Transparent, consumer-first guidance
                            </li>
                        </ul>
                    </div>

                    <!-- Contact form -->
                    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
                        <form v-anti-bot @submit.prevent="onSubmit" class="space-y-4">
                            <div id="hcaptcha-invisible" class="hidden" aria-hidden="true"></div>
                            <input
                                v-if="security.honeypot_enabled"
                                :name="security.honeypot_field || 'company'"
                                v-model="honeypotValue"
                                type="text"
                                class="hidden"
                                tabindex="-1"
                                aria-hidden="true"
                                autocomplete="off"
                            />
                            <div
                                v-if="submitted"
                                class="rounded-md border border-emerald-300 bg-emerald-50 p-4 text-emerald-800 dark:border-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-200"
                            >
                                Thanks for reaching out! We’ve received your message and will get back to you shortly.
                            </div>

                            <div
                                v-if="globalError"
                                class="rounded-md border border-red-300 bg-red-50 p-3 text-red-700 dark:border-red-800 dark:bg-red-950"
                            >
                                {{ globalError }}
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="block">
                                    <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Your name</span>
                                    <input
                                        v-model="form.name"
                                        type="text"
                                        autocomplete="name"
                                        class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                                        placeholder="Jane Doe"
                                    />
                                    <span v-if="errors.name" class="mt-1 block text-xs text-red-600">{{ errors.name }}</span>
                                </label>

                                <label class="block">
                                    <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Email</span>
                                    <input
                                        v-model="form.email"
                                        type="email"
                                        autocomplete="email"
                                        class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                                        placeholder="you@example.com"
                                    />
                                    <span v-if="errors.email" class="mt-1 block text-xs text-red-600">{{ errors.email }}</span>
                                </label>
                            </div>

                            <label class="block">
                                <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Subject</span>
                                <input
                                    v-model="form.subject"
                                    type="text"
                                    class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                                    placeholder="How can we help?"
                                />
                            </label>

                            <label class="block">
                                <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Message</span>
                                <textarea
                                    v-model="form.message"
                                    rows="6"
                                    class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                                    placeholder="Share details about your question or request..."
                                ></textarea>
                                <span v-if="errors.message" class="mt-1 block text-xs text-red-600">{{ errors.message }}</span>
                            </label>

                            <button
                                type="submit"
                                :disabled="submitting"
                                class="inline-flex items-center justify-center rounded-md bg-emerald-700 hover:bg-emerald-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-emerald-700 hover:bg-emerald-600 disabled:opacity-60"
                            >
                                <svg
                                    v-if="submitting"
                                    class="mr-2 h-4 w-4 animate-spin"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >
                                    <path d="M21 12a9 9 0 11-6.219-8.56" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                {{ submitting ? 'Sending...' : 'Send message' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </PageLayout>
</template>
