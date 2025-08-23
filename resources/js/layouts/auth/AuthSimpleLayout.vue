<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{
    title?: string;
    description?: string;
}>();

const appName = import.meta.env.VITE_APP_NAME;
</script>

<template>
    <div class="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10">
        <div class="w-full max-w-sm">
            <div class="flex flex-col gap-8">
                <div class="flex flex-col items-center gap-4">
                    <Link :href="route('home')" class="flex flex-col items-center gap-2 font-medium">
                        <div class="mb-1 flex items-center justify-center rounded-md">
                            <AppLogoIcon class="fill-current text-[var(--foreground)] "
                                         class-name="w-[125px]"
                            />
                        </div>
                        <h1 class="text-2xl">{{ appName }}</h1>
                        <span class="sr-only dark:text-white">{{ title }}</span>
                    </Link>
                    <div class="space-y-2 text-center">
                        <h2 class="text-xl font-medium dark:text-white">{{ title }}</h2>
                        <p class="text-center text-sm text-muted-foreground dark:text-white">{{ description }}</p>
                    </div>
                </div>
                <slot />
            </div>
        </div>
    </div>
</template>
