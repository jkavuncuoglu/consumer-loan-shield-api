<script setup lang="ts">
import FaqSection from '@/components/pages/Faq.vue';
import PageLayout from '@/layouts/PageLayout.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="FAQ — Consumer Loan Shield Auto">
        <meta name="description" content="Answers to common questions about using Consumer Loan Shield Auto and our tools." />
    </Head>

    <PageLayout>
        <FaqSection />
    </PageLayout>
</template>
