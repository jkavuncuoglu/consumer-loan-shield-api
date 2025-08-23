<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    title?: string;
    settings: Record<string, any>;
    maintenance?: { enabled: boolean; secret?: string; bypass_url?: string };
    success?: string;
}>();
const form = useForm({
    site_name: props.settings.site_name,
    maintenance_mode: props.settings.maintenance_mode,
    dark_mode_default: props.settings.dark_mode_default,
});

const submit = () => form.post(route('admin.settings.site.update'));
</script>

<template>
    <AdminLayout :title="title || 'Admin Settings'">
        <Head title="Admin Settings" />
        <section class="max-w-2xl space-y-6 p-6">
            <h1 class="text-2xl font-semibold">Settings</h1>

            <div v-if="success" class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-green-800">
                {{ success }}
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium">Site Name</label>
                    <input v-model="form.site_name" class="input input-bordered w-full" />
                </div>
                <div class="flex items-center gap-2">
                    <input id="mm" type="checkbox" v-model="form.maintenance_mode" class="checkbox" />
                    <label for="mm">Maintenance Mode</label>
                </div>
                <div v-if="props.settings.maintenance_mode" class="text-sm text-amber-700">The application is currently in maintenance mode.</div>

                <div class="flex items-center gap-2">
                    <input id="dm" type="checkbox" v-model="form.dark_mode_default" class="checkbox" />
                    <label for="dm">Default to Dark Mode</label>
                </div>

                <button class="btn btn-primary" type="submit" :disabled="form.processing">Save</button>
            </form>

            <div v-if="props.maintenance?.enabled" class="space-y-2 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-amber-900">
                <div class="font-semibold">Maintenance mode enabled</div>
                <div v-if="props.maintenance?.secret">
                    UUID to access the site:
                    <code class="rounded border border-amber-300 bg-white px-1 py-0.5">{{ props.maintenance.secret }}</code>
                </div>
                <div v-if="props.maintenance?.bypass_url">
                    Bypass URL:
                    <code class="rounded border border-amber-300 bg-white px-1 py-0.5">{{ props.maintenance.bypass_url }}</code>
                </div>
                <p class="text-xs">Visit the bypass URL once to set a temporary cookie that lets you access the site while it is in maintenance.</p>
            </div>

            <div class="border-t pt-6">
                <h2 class="mb-2 text-lg font-semibold">Security</h2>
                <p class="mb-3 text-sm text-gray-600">Configure CAPTCHA and anti-bot protections for forms across the site.</p>
                <Link :href="route('admin.settings.security.captcha.index')" class="btn btn-outline">Open CAPTCHA Settings</Link>
            </div>
        </section>
    </AdminLayout>
</template>
