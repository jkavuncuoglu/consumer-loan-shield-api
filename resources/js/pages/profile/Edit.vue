<script setup lang="ts">
import { router } from '@inertiajs/vue3';
// This page has been merged into Profile.vue. Redirect to unified profile.
router.visit('/profile', { replace: true });
</script>
<template><div /></template>
