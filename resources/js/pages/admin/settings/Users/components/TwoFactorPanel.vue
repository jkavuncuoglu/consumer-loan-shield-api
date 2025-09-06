<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import HeadingSmall from '@/components/HeadingSmall.vue';

const props = defineProps<{
    enabled: boolean;
    manageHref: string;
}>();
</script>

<template>
    <div class="flex flex-col space-y-4">
        <HeadingSmall title="Two-factor authentication" description="Add an extra layer of security to your account." />
        <div class="rounded-md border border-zinc-200 p-4 dark:border-zinc-800">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <p class="text-sm text-muted-foreground">
                        Status:
                        <span class="ml-1 font-medium" :class="props.enabled ? 'text-emerald-600' : 'text-zinc-600'">
                            {{ props.enabled ? 'Enabled' : 'Disabled' }}
                        </span>
                    </p>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                        Use a code from an authenticator app when signing in. You can manage setup, disable, or view recovery codes.
                    </p>
                </div>
                <div class="shrink-0">
                    <Link :href="props.manageHref" class="inline-flex items-center justify-center rounded-md bg-emerald-700 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-emerald-600 hover:bg-emerald-700">
                        Manage 2FA
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
