<script setup lang="ts">
import PageLayout from '@/layouts/PageLayout.vue';
</script>

<template>
    <PageLayout>
        <div class="min-h-screen bg-white text-gray-900 transition-colors
              dark:bg-[#0b0f17] dark:text-gray-100">
            <main class="mx-auto max-w-7xl px-4 py-10">
                <slot />
            </main>
        </div>
    </PageLayout>
</template>

<style scoped></style>
