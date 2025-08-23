<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    title?: string;
    settings: {
        enabled?: boolean;
        provider?: 'recaptcha_v3' | 'hcaptcha';
        site_key?: string;
        secret_key?: string;
        v3_min_score?: number;
        actions?: { comment?: string; contact?: string };
        honeypot_enabled?: boolean;
        honeypot_field?: string;
        min_submit_seconds?: number;
    };
}>();

const page = usePage();
const flashSuccess = computed(() => (page.props.flash as any)?.success as string | undefined);

const form = useForm({
    enabled: props.settings.enabled ?? false,
    provider: (props.settings.provider as 'recaptcha_v3' | 'hcaptcha') ?? 'recaptcha_v3',
    site_key: props.settings.site_key ?? '',
    secret_key: props.settings.secret_key ?? '',
    v3_min_score: props.settings.v3_min_score ?? 0.5,
    actions: {
        comment: props.settings.actions?.comment ?? 'comment',
        contact: props.settings.actions?.contact ?? 'contact',
    },
    honeypot_enabled: props.settings.honeypot_enabled ?? true,
    honeypot_field: props.settings.honeypot_field ?? 'company',
    min_submit_seconds: props.settings.min_submit_seconds ?? 2,
});

const submit = () => form.post(route('admin.settings.security.captcha.update'));
</script>

<template>
    <AdminLayout :title="title || 'CAPTCHA & Anti-bot Settings'">
        <Head :title="title || 'CAPTCHA & Anti-bot Settings'" />

        <section class="max-w-3xl space-y-6 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-semibold">CAPTCHA & Anti-bot Settings</h1>
                <div class="flex gap-3">
                    <Link :href="route('admin.settings.site.index')" class="btn btn-outline btn-sm">Site Settings</Link>
                    <Link :href="route('admin.settings.users.index')" class="btn btn-outline btn-sm">Manage Users</Link>
                    <Link :href="route('admin.settings.users.roles-permissions')" class="btn btn-outline btn-sm">Roles &amp; Permissions</Link>
                </div>
            </div>

            <div v-if="flashSuccess" class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-green-800">
                {{ flashSuccess }}
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <div class="flex items-center gap-2">
                    <input id="enabled" type="checkbox" v-model="form.enabled" class="checkbox" />
                    <label for="enabled">Enable CAPTCHA</label>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium">Provider</label>
                    <select v-model="form.provider" class="select select-bordered w-full max-w-xs">
                        <option value="recaptcha_v3">Google reCAPTCHA v3</option>
                        <option value="hcaptcha">hCaptcha</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium">Site Key</label>
                        <input v-model="form.site_key" class="input input-bordered w-full" autocomplete="off" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Secret Key</label>
                        <input v-model="form.secret_key" class="input input-bordered w-full" autocomplete="off" />
                    </div>
                </div>

                <div v-if="form.provider === 'recaptcha_v3'">
                    <label class="mb-1 block text-sm font-medium">reCAPTCHA v3 Minimum Score (0.0 - 1.0)</label>
                    <input v-model.number="form.v3_min_score" type="number" step="0.1" min="0" max="1" class="input input-bordered w-40" />
                    <p class="mt-1 text-xs text-gray-500">Lower scores are more permissive; higher scores are stricter. Default is 0.5.</p>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium">Action Names</label>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs text-gray-600">Comment action</label>
                            <input v-model="(form.actions as any).comment" class="input input-bordered w-full" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-gray-600">Contact action</label>
                            <input v-model="(form.actions as any).contact" class="input input-bordered w-full" />
                        </div>
                    </div>
                    <p class="mt-1 text-xs text-gray-500">These strings are passed to the CAPTCHA provider to differentiate page actions.</p>
                </div>

                <div class="flex items-center gap-2">
                    <input id="hp" type="checkbox" v-model="form.honeypot_enabled" class="checkbox" />
                    <label for="hp">Enable Honeypot</label>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium">Honeypot Field Name</label>
                        <input v-model="form.honeypot_field" class="input input-bordered w-full" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Minimum Submit Seconds</label>
                        <input v-model.number="form.min_submit_seconds" type="number" min="0" max="30" class="input input-bordered w-40" />
                    </div>
                </div>

                <div class="flex gap-3">
                    <button class="btn btn-primary" type="submit" :disabled="form.processing">Save</button>
                    <Link :href="route('admin.settings.security.captcha.index')" class="btn" preserve-scroll>Reset</Link>
                </div>

                <div v-if="form.errors" class="space-y-1 text-sm text-red-600">
                    <div v-for="(msg, key) in form.errors" :key="key">{{ msg }}</div>
                </div>
            </form>
        </section>
    </AdminLayout>
</template>
