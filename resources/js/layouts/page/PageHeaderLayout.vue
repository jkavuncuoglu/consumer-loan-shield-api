<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { ShieldIcon, MenuIcon, XIcon } from 'lucide-vue-next';
import ThemeToggle from '@/components/ThemeToggle.vue';
import type { BreadcrumbItemType } from '@/types';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});


const isMobileMenuOpen = ref(false);
function toggleMobileMenu() {
    isMobileMenuOpen.value = !isMobileMenuOpen.value;
}

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';
</script>

<template>
    <div class="w-full flex flex-col items-center p-6 lg:p-8">
        <header class="mb-6 w-full max-w-[335px] text-sm not-has-[nav]:hidden lg:max-w-4xl flex flex-col lg:flex-row lg:items-center lg:justify-between">
            <nav class="flex items-center justify-between gap-4 w/full lg:w-auto">
                <Link
                    :href="route('home')"
                    class="rounded-sm border border-transparent px-5 py-1.5 text-sm leading-normal text-[#1b1b18] dark:text-[#EDEDEC] flex justify-around"
                >
                    <ShieldIcon :size="16" class="text-black dark:text-white mt-0.5 mr-2"/> {{ appName }}
                </Link>
                <!-- Mobile hamburger toggle -->
                <button
                    type="button"
                    class="lg:hidden inline-flex items-center justify-center rounded-md border border-[#19140035] px-3 py-2 text-sm text-[#1b1b18] dark:border-[#3E3E3A] dark:text-[#EDEDEC]"
                    :aria-expanded="isMobileMenuOpen ? 'true' : 'false'"
                    aria-controls="mobile-menu"
                    :title="isMobileMenuOpen ? 'Close menu' : 'Open menu'"
                    @click="toggleMobileMenu"
                >
                    <XIcon v-if="isMobileMenuOpen" :size="18" />
                    <MenuIcon v-else :size="18" />
                </button>
            </nav>
            <!-- Desktop navigation (visible on lg and up) -->
            <nav class="hidden lg:flex items-center justify-end gap-4">
                <Link
                    :href="route('faq')"
                    class="inline-block rounded-sm border border-transparent px-5 py-1.5 text-sm leading-normal text-[#1b1b18] hover:border-[#19140035] dark:text-[#EDEDEC] dark:hover:border-[#3E3E3A]"
                >
                    FAQ
                </Link>
                <Link
                    :href="route('blog')"
                    class="inline-block rounded-sm border border-transparent px-5 py-1.5 text-sm leading-normal text-[#1b1b18] hover:border-[#19140035] dark:text-[#EDEDEC] dark:hover:border-[#3E3E3A]"
                >
                    Blog
                </Link>
                <Link
                    :href="route('faq')"
                    class="inline-block rounded-sm border border-transparent px-5 py-1.5 text-sm leading-normal text-[#1b1b18] hover;border-[#19140035] dark:text-[#EDEDEC] dark:hover:border-[#3E3E3A]"
                >
                    Contact Us
                </Link>
                <Link
                    v-if="$page.props.auth.user"
                    :href="route('dashboard')"
                    class="inline-block rounded-sm border border-[#19140035] px-5 py-1.5 text-sm leading-normal text-[#1b1b18] hover:border-[#1915014a] dark:border-[#3E3E3A] dark:text-[#EDEDEC] dark:hover:border-[#62605b]"
                >
                    Dashboard
                </Link>
                <template v-else>
                    <Link
                        :href="route('login')"
                        class="inline-block rounded-full border border-blue-600 px-5 py-1.5 text-sm leading-normal text-blue-600
         transition-colors duration-200 ease-in-out delay-0 hover:delay-200
         hover:border-blue-700 hover:bg-blue-700 hover:text-white
         focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/50
         motion-reduce:transition-none"
                    >
                        Login
                    </Link>
                </template>
                <ThemeToggle
                class="inline-flex items-center gap-2 rounded-sm px-3 py-1.5 text-sm leading-normal text-[#1b1b18] dark:border-[#3E3E3A] dark:text-[#EDEDEC]"
            />
            </nav>

            <!-- Mobile-only menu for the second nav (visible below lg) -->
            <nav id="mobile-menu" class="lg:hidden mt-4 flex w-full flex-col gap-2" v-show="isMobileMenuOpen">
                <Link
                    :href="route('faq')"
                    class="block rounded-sm border border-transparent px-4 py-2 text-sm leading-normal text-[#1b1b18] hover:border-[#19140035] dark:text-[#EDEDEC] dark:hover:border-[#3E3E3A]"
                >
                    FAQ
                </Link>
                <Link
                    :href="route('blog')"
                    class="block rounded-sm border border-transparent px-4 py-2 text-sm leading-normal text-[#1b1b18] hover:border-[#19140035] dark:text-[#EDEDEC] dark:hover:border-[#3E3E3A]"
                >
                    Blog
                </Link>
                <Link
                    :href="route('faq')"
                    class="block rounded-sm border border-transparent px-4 py-2 text-sm leading-normal text-[#1b1b18] hover:border-[#19140035] dark:text-[#EDEDEC] dark:hover;border-[#3E3E3A]"
                >
                    Contact Us
                </Link>
                <Link
                    v-if="$page.props.auth.user"
                    :href="route('dashboard')"
                    class="block rounded-sm border border-[#19140035] px-4 py-2 text-sm leading-normal text-[#1b1b18] hover:border-[#1915014a] dark;border-[#3E3E3A] dark:text-[#EDEDEC] dark:hover:border-[#62605b]"
                >
                    Dashboard
                </Link>

                <!-- Bottom row: Login (if guest) + Theme toggle square -->
                <div class="mt-2 flex items-center gap-2">
                    <template v-if="$page.props.auth.user">
                        <div class="flex-1"></div>
                    </template>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="flex-1 inline-flex items-center justify-start rounded-full border border-blue-600 px-5 py-2 text-sm leading-normal text-blue-600 transition-colors duration-200 ease-in-out delay-0 hover:delay-200 hover:border-blue-700 hover:bg-blue-700 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/50 motion-reduce:transition-none"
                        >
                            Login
                        </Link>
                    </template>
                    <ThemeToggle
                        class="w-10 h-10 inline-flex items-center justify-center rounded-md border border-[#19140035] text-[#1b1b18] dark:border-[#3E3E3A] dark:text-[#EDEDEC]"
                    />
                </div>
            </nav>
        </header>
    </div>
</template>

<style scoped></style>
