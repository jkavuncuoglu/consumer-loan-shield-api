<template>
    <footer class="border-t border-zinc-200 bg-white py-8 text-sm text-zinc-600 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-400">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 md:flex-row lg:px-8">
            <p>© {{ new Date().getFullYear() }} Consumer Loan Shield. All rights reserved.</p>
            <div class="flex gap-5">
                <Link href="/about-us" class="hover:text-zinc-900 dark:hover:text-white">About</Link>
                <a href="/privacy-policy" class="hover:text-zinc-900 dark:hover:text-white">Privacy</a>
                <a href="/ccpa" class="hover:text-zinc-900 dark:hover:text-white">CCPA</a>
                <a href="/terms-of-service" class="hover:text-zinc-900 dark:hover:text-white">Terms</a>
                <a href="/legal-disclaimer" class="hover:text-zinc-900 dark:hover:text-white">Legal Disclaimer</a>
                <a href="/affiliate-disclosure" class="hover:text-zinc-900 dark:hover:text-white">Affiliate Disclosure</a>
            </div>
        </div>
    </footer>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineOptions({ name: 'FooterSection' });
</script>
