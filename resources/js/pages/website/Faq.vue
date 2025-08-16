<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PageLayout from '@/layouts/PageLayout.vue';
import FaqSection from '@/components/pages/Faq.vue';
import FooterSection from '@/components/pages/FooterSection.vue';
</script>

<template>
  <Head title="FAQ — Consumer Loan Shield Auto">
    <meta name="description" content="Answers to common questions about using Consumer Loan Shield Auto and our tools." />
  </Head>

  <PageLayout>
    <FaqSection />
    <FooterSection />
  </PageLayout>
</template>
