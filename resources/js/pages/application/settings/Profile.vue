<script setup lang="ts">
import { router } from '@inertiajs/vue3';
// This settings page has been consolidated into /profile. Redirect there.
router.visit('/profile', { replace: true });
</script>
<template>
    <div />
</template>
