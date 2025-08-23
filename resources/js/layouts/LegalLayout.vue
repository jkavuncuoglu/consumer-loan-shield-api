<script setup lang="ts">
import PageLayout from '@/layouts/PageLayout.vue';
import { Head } from '@inertiajs/vue3';

interface Props {
    title: string;
    description?: string;
    updatedAt?: string;
}

const props = withDefaults(defineProps<Props>(), {
    description: '',
    updatedAt: '',
});
</script>

<template>
    <Head :title="`${title} – Consumer Loan Shield Auto`">
        <meta v-if="description" name="description" :content="description" />
    </Head>

    <PageLayout>
        <section class="w-full bg-white py-14 text-zinc-800 md:py-20 dark:bg-zinc-950 dark:text-zinc-100">
            <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ title }}</h1>
                <p v-if="updatedAt" class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">Last updated: {{ updatedAt }}</p>

                <div class="mt-8 space-y-6 leading-relaxed text-zinc-700 dark:text-zinc-300">
                    <slot />
                </div>
            </div>
        </section>
    </PageLayout>
</template>
