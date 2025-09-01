<template>
    <footer class="border-t border-zinc-200 bg-white py-8 text-sm text-zinc-600 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-400">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 md:flex-row lg:px-8">
            <p>© {{ new Date().getFullYear() }} Consumer Loan Shield. All rights reserved.</p>
            <div class="flex items-center gap-5">
                <Link href="/about-us" class="hover:text-zinc-900 dark:hover:text-white">About</Link>
                <Link href="/contact" class="hover:text-zinc-900 dark:hover:text-white">Contact</Link>
                <a href="/privacy-policy" class="hover:text-zinc-900 dark:hover:text-white">Privacy</a>
                <a href="/ccpa" class="hover:text-zinc-900 dark:hover:text-white">CCPA</a>
                <a href="/terms-of-service" class="hover:text-zinc-900 dark:hover:text-white">Terms</a>
                <a href="/legal-disclaimer" class="hover:text-zinc-900 dark:hover:text-white">Legal Disclaimer</a>
                <a href="/affiliate-disclosure" class="hover:text-zinc-900 dark:hover:text-white">Affiliate Disclosure</a>
                <span class="mx-2 hidden h-4 w-px bg-zinc-200 md:inline-block dark:bg-zinc-800" />
                <div class="flex items-center gap-3">
                    <a href="#" aria-label="Twitter" class="hover:text-zinc-900 dark:hover:text-white">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="currentColor"><path d="M19.633 7.997c.013.18.013.36.013.541 0 5.514-4.198 11.866-11.866 11.866-2.357 0-4.545-.69-6.386-1.874.33.039.65.052.993.052a8.38 8.38 0 0 0 5.196-1.79 4.19 4.19 0 0 1-3.907-2.899c.259.039.518.065.79.065.376 0 .752-.052 1.102-.143a4.185 4.185 0 0 1-3.355-4.107v-.052c.546.304 1.179.49 1.85.516a4.177 4.177 0 0 1-1.864-3.483c0-.779.207-1.496.568-2.12a11.88 11.88 0 0 0 8.614 4.371 4.724 4.724 0 0 1-.104-.959 4.186 4.186 0 0 1 7.246-2.86 8.235 8.235 0 0 0 2.656-1.013 4.2 4.2 0 0 1-1.84 2.312 8.41 8.41 0 0 0 2.41-.65 9.015 9.015 0 0 1-2.09 2.165z"/></svg>
                    </a>
                    <a href="#" aria-label="LinkedIn" class="hover:text-zinc-900 dark:hover:text-white">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="currentColor"><path d="M4.98 3.5C4.98 4.88 3.87 6 2.5 6S0 4.88 0 3.5 1.12 1 2.5 1s2.48 1.12 2.48 2.5zM.5 8.5h4V24h-4V8.5zM8.5 8.5h3.8v2.1h.1c.5-1 1.8-2.1 3.7-2.1 4 0 4.7 2.6 4.7 6V24h-4v-6.8c0-1.6 0-3.6-2.2-3.6s-2.6 1.7-2.6 3.5V24h-4V8.5z"/></svg>
                    </a>
                    <a href="#" aria-label="YouTube" class="hover:text-zinc-900 dark:hover:text-white">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="currentColor"><path d="M23.498 6.186a2.994 2.994 0 0 0-2.11-2.116C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.388.57A2.994 2.994 0 0 0 .502 6.186C0 8.08 0 12 0 12s0 3.92.502 5.814a2.994 2.994 0 0 0 2.11 2.116C4.5 20.5 12 20.5 12 20.5s7.5 0 9.388-.57a2.994 2.994 0 0 0 2.11-2.116C24 15.92 24 12 24 12s0-3.92-.502-5.814zM9.75 15.5v-7l6 3.5-6 3.5z"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </footer>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineOptions({ name: 'FooterSection' });
</script>
