<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type BreadcrumbItem } from '@/types';
import PageLayout from '@/layouts/PageLayout.vue';

interface ProvisioningInfo {
    secret: string;
    otpauth_url: string;
}

interface Props {
    enabled: boolean;
    hasRecoveryCodes: boolean;
    provisioning?: ProvisioningInfo;
    recoveryCodes?: string[]; // present only immediately after enabling/regenerating (flash)
}

const props = defineProps<Props>();

// Local state for QR code URL
const localOtpAuthUrl = ref<string>('');

// Helper: Base32 encode bytes (RFC 4648, no padding)
function base32Encode(bytes: Uint8Array): string {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    let bits = '';
    for (let i = 0; i < bytes.length; i++) bits += bytes[i].toString(2).padStart(8, '0');
    let out = '';
    for (let i = 0; i < bits.length; i += 5) {
        const chunk = bits.slice(i, i + 5).padEnd(5, '0');
        out += alphabet[parseInt(chunk, 2)];
    }
    return out;
}

function generateBase32Secret(length = 20): string {
    const bytes = new Uint8Array(length);
    crypto.getRandomValues(bytes);
    return base32Encode(bytes);
}

function makeOtpAuthUrl(emailOrLabel: string, secret: string, issuer = import.meta.env.VITE_APP_NAME || 'App'): string {
    const iss = encodeURIComponent(issuer);
    const label = encodeURIComponent(emailOrLabel || 'user');
    return `otpauth://totp/${iss}:${label}?secret=${secret}&issuer=${iss}`;
}

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Profile',
        href: '/profile',
    },
    {
        title: 'Two‑Factor Authentication',
        href: '/profile/two-factor',
    },
];

// Enable form (used when 2FA is disabled)
const enableForm = useForm({
    current_password: '',
    code: '',
    secret: props.provisioning?.secret ?? '',
});

const canEnable = computed(() => !!enableForm.secret);

// Page props to extract current user's email for otpauth label if needed
const page = usePage();
const currentEmail = computed<string>(() => {
    const anyProps = page?.props as any;
    return anyProps?.auth?.user?.email || '';
});

// QR image src constructed from otpauth URL
const qrOtpUrl = computed<string>(() => {
    return localOtpAuthUrl.value || props.provisioning?.otpauth_url || '';
});
const qrImgSrc = computed<string>(() => {
    return qrOtpUrl.value ? `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(qrOtpUrl.value)}` : '';
});

onMounted(() => {
    if (props.enabled) return;

    // Prefer server-provided provisioning when available
    if (props.provisioning?.secret) {
        enableForm.secret = props.provisioning.secret;
    }

    // If secret is still empty, generate one client-side
    if (!enableForm.secret) {
        const secret = generateBase32Secret();
        enableForm.secret = secret;
        localOtpAuthUrl.value = makeOtpAuthUrl(currentEmail.value, secret);
    } else {
        // Ensure local otpauth URL exists for QR rendering
        localOtpAuthUrl.value = props.provisioning?.otpauth_url || makeOtpAuthUrl(currentEmail.value, enableForm.secret);
    }
});

const onEnable = () => {
    enableForm.post(route('profile.two-factor.enable'), {
        preserveScroll: true,
        onFinish: () => enableForm.reset('current_password', 'code'),
    });
};

// Disable form (used when 2FA is enabled)
const disableForm = useForm({
    current_password: '',
});

const onDisable = () => {
    disableForm.delete(route('profile.two-factor.disable'), {
        preserveScroll: true,
        onFinish: () => disableForm.reset('current_password'),
    });
};

// Regenerate recovery codes form (requires 2FA enabled)
const regenForm = useForm({
    current_password: '',
});

const onRegen = () => {
    regenForm.post(route('profile.two-factor.recovery'), {
        preserveScroll: true,
        onFinish: () => regenForm.reset('current_password'),
    });
};

// UI utils
const showSecret = ref(false);

function downloadRecoveryCodes() {
    const codes = props.recoveryCodes || [];
    if (!codes.length) return;
    const appName = import.meta.env.VITE_APP_NAME || 'App';
    const content = `Your ${appName} two-factor recovery codes\n\n${codes.join('\n')}\n`;
    const blob = new Blob([content], { type: 'text/plain;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'recovery-codes.txt';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}
</script>

<template>
    <PageLayout :breadcrumbs="breadcrumbItems">
        <Head title="Two‑Factor settings" />

        <div class="container mx-auto px-4 py-10 text-zinc-900 dark:text-zinc-100">
            <div class="space-y-10">
                <div class="space-y-3">
                    <HeadingSmall
                        title="Two‑Factor Authentication"
                        :description="
                            props.enabled
                                ? 'Two‑factor authentication is enabled on your account.'
                                : 'Add an extra layer of security by enabling two‑factor authentication.'
                        "
                    />
                </div>

                <template v-if="!props.enabled">
                    <div class="space-y-6">
                        <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                            <p class="text-sm text-muted-foreground">
                                1) Install an authenticator app (Google Authenticator, Authy, 1Password, etc.). <br />
                                2) Add a new account using the details below and enter the 6‑digit code to enable.
                            </p>

                            <div class="mt-4 grid gap-4">
                                <div class="grid place-items-start gap-2">
                                    <Label>Scan QR code</Label>
                                    <img
                                        v-if="qrImgSrc"
                                        :src="qrImgSrc"
                                        alt="Two-factor authenticator QR"
                                        class="h-48 w-48 rounded border border-zinc-300 bg-white p-2 dark:border-zinc-700"
                                    />
                                    <p class="text-xs text-muted-foreground">
                                        Scan this QR code in your authenticator app. If you cannot scan, use the secret below.
                                    </p>
                                </div>
                                <div class="grid gap-2">
                                    <Label>Secret</Label>
                                    <div class="flex items-center gap-2">
                                        <Input :type="showSecret ? 'text' : 'password'" :value="enableForm.secret" readonly />
                                        <Button type="button" variant="secondary" @click="showSecret = !showSecret">{{
                                            showSecret ? 'Hide' : 'Show'
                                        }}</Button>
                                    </div>
                                    <p class="text-xs text-muted-foreground">Store this secret safely. Keep it private.</p>
                                </div>
                            </div>
                        </div>

                        <form @submit.prevent="onEnable" class="space-y-6">
                            <div class="grid gap-2">
                                <Label for="current_password">Current password</Label>
                                <Input
                                    id="current_password"
                                    v-model="enableForm.current_password"
                                    type="password"
                                    autocomplete="current-password"
                                    placeholder="Current password"
                                />
                                <InputError :message="enableForm.errors.current_password" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="code">Authenticator code</Label>
                                <Input id="code" v-model="enableForm.code" inputmode="numeric" autocomplete="one-time-code" placeholder="123456" />
                                <InputError :message="enableForm.errors.code" />
                            </div>

                            <!-- Secret goes with the request (hidden) -->
                            <input type="hidden" name="secret" :value="enableForm.secret" />

                            <div class="flex items-center gap-4">
                                <Button :disabled="enableForm.processing || !canEnable">Enable two‑factor</Button>
                                <Transition
                                    enter-active-class="transition ease-in-out"
                                    enter-from-class="opacity-0"
                                    leave-active-class="transition ease-in-out"
                                    leave-to-class="opacity-0"
                                >
                                    <p v-show="enableForm.recentlySuccessful" class="text-sm text-zinc-600 dark:text-zinc-400">Saved.</p>
                                </Transition>
                            </div>
                        </form>
                    </div>
                </template>

                <template v-else>
                    <div class="space-y-10">
                        <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                            <p class="text-sm">Two‑factor authentication is currently <span class="font-semibold">enabled</span> for your account.</p>
                            <p class="mt-2 text-sm text-muted-foreground">
                                Recovery codes: <span class="font-medium">{{ props.hasRecoveryCodes ? 'Configured' : 'Not generated yet' }}</span>
                            </p>
                        </div>

                        <div v-if="props.recoveryCodes && props.recoveryCodes.length" class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                            <HeadingSmall
                                title="Your recovery codes"
                                description="Copy or download these codes now. They will not be shown again after you refresh this page."
                            />
                            <ul class="mt-3 grid grid-cols-2 gap-2 font-mono text-sm sm:grid-cols-2">
                                <li
                                    v-for="code in props.recoveryCodes"
                                    :key="code"
                                    class="col-span-1 rounded border border-zinc-200 bg-white px-3 py-2 text-center font-black text-zinc-900 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-100"
                                >
                                    {{ code }}
                                </li>
                            </ul>
                            <div class="mt-4 flex items-center gap-3">
                                <Button type="button" variant="secondary" @click="downloadRecoveryCodes">Download</Button>
                            </div>
                        </div>

                        <form @submit.prevent="onRegen" class="space-y-4">
                            <HeadingSmall title="Recovery codes" description="Generate a new set of recovery codes. Store them in a safe place." />

                            <div class="grid max-w-md gap-2">
                                <Label for="rc_current_password">Current password</Label>
                                <Input
                                    id="rc_current_password"
                                    v-model="regenForm.current_password"
                                    type="password"
                                    autocomplete="current-password"
                                    placeholder="Current password"
                                />
                                <InputError :message="regenForm.errors.current_password" />
                            </div>

                            <div class="flex items-center gap-4">
                                <Button :disabled="regenForm.processing">Regenerate recovery codes</Button>
                                <Transition
                                    enter-active-class="transition ease-in-out"
                                    enter-from-class="opacity-0"
                                    leave-active-class="transition ease-in-out"
                                    leave-to-class="opacity-0"
                                >
                                    <p v-show="regenForm.recentlySuccessful" class="text-sm text-zinc-600 dark:text-zinc-400">Saved.</p>
                                </Transition>
                            </div>
                        </form>

                        <form @submit.prevent="onDisable" class="space-y-4">
                            <HeadingSmall title="Disable two‑factor" description="Disable 2FA on your account. Not recommended." />

                            <div class="grid max-w-md gap-2">
                                <Label for="dis_current_password">Current password</Label>
                                <Input
                                    id="dis_current_password"
                                    v-model="disableForm.current_password"
                                    type="password"
                                    autocomplete="current-password"
                                    placeholder="Current password"
                                />
                                <InputError :message="disableForm.errors.current_password" />
                            </div>

                            <div class="flex items-center gap-4">
                                <Button variant="destructive" :disabled="disableForm.processing">Disable two‑factor</Button>
                                <Transition
                                    enter-active-class="transition ease-in-out"
                                    enter-from-class="opacity-0"
                                    leave-active-class="transition ease-in-out"
                                    leave-to-class="opacity-0"
                                >
                                    <p v-show="disableForm.recentlySuccessful" class="text-sm text-zinc-600 dark:text-zinc-400">Saved.</p>
                                </Transition>
                            </div>
                        </form>
                    </div>
                </template>
            </div>
        </div>
    </PageLayout>
</template>
