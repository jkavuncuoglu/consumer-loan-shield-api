<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { useForm } from '@inertiajs/vue3';

interface Settings {
    max_per_post: number;
    auto_inject_enabled: boolean;
    tracking_enabled: boolean;
    disclosure_enabled: boolean;
    disclosure_text?: string | null;
}

const props = defineProps<{ settings: Settings }>();

const form = useForm<Settings>({
    max_per_post: props.settings.max_per_post ?? 3,
    auto_inject_enabled: !!props.settings.auto_inject_enabled,
    tracking_enabled: !!props.settings.tracking_enabled,
    disclosure_enabled: !!props.settings.disclosure_enabled,
    disclosure_text: props.settings.disclosure_text || '',
});

function submit() {
    form.post(route('admin.content.cta-settings.update'));
}
</script>

<template>
    <AdminLayout title="CTA Settings">
        <div class="space-y-6 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">CTA Settings</h1>
            </div>

            <form @submit.prevent="submit" class="grid max-w-3xl gap-4 rounded border p-4">
                <div>
                    <label class="text-xs">Default max CTAs per post</label>
                    <input v-model.number="form.max_per_post" type="number" min="0" max="10" class="mt-1 w-40 rounded border bg-transparent p-2" />
                    <div v-if="form.errors.max_per_post" class="text-xs text-red-600">{{ form.errors.max_per_post }}</div>
                </div>

                <div class="flex items-center gap-2">
                    <input id="auto" type="checkbox" v-model="form.auto_inject_enabled" />
                    <label class="text-sm" for="auto">Enable auto-injection</label>
                </div>

                <div class="flex items-center gap-2">
                    <input id="track" type="checkbox" v-model="form.tracking_enabled" />
                    <label class="text-sm" for="track">Enable tracking (impressions/clicks)</label>
                </div>

                <div class="flex items-center gap-2">
                    <input id="discl" type="checkbox" v-model="form.disclosure_enabled" />
                    <label class="text-sm" for="discl">Show affiliate disclosure</label>
                </div>

                <div>
                    <label class="text-xs">Affiliate disclosure text</label>
                    <textarea v-model="form.disclosure_text" rows="3" class="mt-1 w-full max-w-3xl rounded border bg-transparent p-2"></textarea>
                    <div v-if="form.errors.disclosure_text" class="text-xs text-red-600">{{ form.errors.disclosure_text }}</div>
                </div>

                <div class="flex gap-3">
                    <button type="submit" class="rounded bg-primary px-3 py-2 text-white" :disabled="form.processing">Save</button>
                </div>
            </form>

            <div class="max-w-3xl text-xs text-muted-foreground">
                Tracking uses lightweight POST endpoints. Links rendered by CtaBlock include rel="nofollow sponsored" for affiliate compliance.
            </div>
        </div>
    </AdminLayout>
</template>
