<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Link, usePage } from '@inertiajs/vue3';
import { LayoutGrid, Shield, User as UserIcon } from 'lucide-vue-next';
import { computed, ref } from 'vue';

// Read auth and roles/permissions from Inertia shared props
const page = usePage();

const auth = computed<any>(() => (page.props as any)?.auth ?? {});
const user = computed<any>(() => auth.value?.user ?? null);

// ... existing code ...
const roleNames = computed<string[]>(() => {
    const roles = user.value?.roles ?? [];
    if (!Array.isArray(roles)) return [];
    return roles.map((r: any) => (typeof r === 'string' ? r : r?.name)).filter(Boolean);
});

const permissionNames = computed<string[]>(() => {
    const perms = user.value?.permissions ?? [];
    if (!Array.isArray(perms)) return [];
    return perms.map((p: any) => (typeof p === 'string' ? p : p?.name)).filter(Boolean);
});

const isAdminLike = computed(() => roleNames.value.some((n) => ['editor', 'admin', 'superadmin'].includes(String(n).toLowerCase())));
const isAppSubscriber = computed(() => roleNames.value.includes('subscriber') || permissionNames.value.includes('subscription-view'));
const isBlogSubscriber = computed(() => roleNames.value.includes('blog-reader'));

// Build nav items via JSON objects (NavItem interface)
const navItems = computed<NavItem[]>(() => {
    // Guest
    if (!user.value) {
        return [
            {
                title: 'Sign In',
                href: route('login'),
            },
        ];
    }

    // Admin/Editor/SuperAdmin
    if (isAdminLike.value) {
        return [
            {
                title: user.value?.name || 'Account',
                href: '#',
                icon: UserIcon,
                children: [
                    { title: 'Profile', href: route('profile.edit'), icon: UserIcon },
                    // { title: 'Application Dashboard', href: route('dashboard'), icon: LayoutGrid },
                    { title: 'Admin Area', href: route('admin.dashboard'), icon: Shield },
                ],
            },
        ];
    }

    // App Subscriber
    if (isAppSubscriber.value) {
        return [
            {
                title: user.value?.name || 'Account',
                href: '#',
                icon: UserIcon,
                children: [
                    { title: 'Profile', href: route('profile.edit'), icon: UserIcon },
                    { title: 'Application', href: route('app.dashboard'), icon: LayoutGrid },
                ],
            },
        ];
    }

    // Blog Subscriber → single Profile link
    if (isBlogSubscriber.value) {
        return [{ title: 'Profile', href: route('profile.edit'), icon: UserIcon }];
    }

    // Fallback → single Profile link
    return [{ title: 'Profile', href: route('profile.edit'), icon: UserIcon }];
});

// Track dropdown open state to highlight emerald when active
const menuOpen = ref(false);
// ... existing code ...
</script>

<template>
    <div class="flex items-center gap-2">
        <!-- Single link state (guest, blog subscriber, or fallback) -->
        <template v-if="navItems.length === 1 && !navItems[0].children?.length">
            <Link
                :href="navItems[0].href"
                :class="[
                    navItems[0].title === 'Sign In'
                        ? 'rounded-full border border-emerald-700 bg-emerald-700 hover:bg-emerald-600 px-4 py-1.5 text-sm font-medium text-white shadow-sm hover:border-zinc-400 dark:border-zinc-700 dark:text-white dark:hover:border-emerald-600'
                        : 'rounded-full border border-zinc-300 bg-white px-4 py-1.5 text-sm font-medium text-zinc-900 shadow-sm hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100',
                ]"
            >
                {{ navItems[0].title }}
            </Link>
        </template>

        <!-- Dropdown state (admin/editor/superadmin or app subscriber) -->
        <template v-else>
            <DropdownMenu v-model:open="menuOpen">
                <DropdownMenuTrigger as-child>
                    <Button
                        variant="outline"
                        class="h-9 gap-2"
                        :class="[
                            // Active (open) state → emerald highlight
                            menuOpen
                                ? 'border-emerald-600 bg-emerald-800 text-white dark:border-emerald-700 dark:bg-emerald-800 dark:text-white'
                                : '',
                            // Keep enhanced hover for admin-like users
                            isAdminLike
                                ? 'hover:text-emerald-600 dark:text-white dark:hover:border-emerald-500 dark:hover:bg-emerald-800 dark:hover:text-white'
                                : '',
                        ]"
                    >
                        <UserIcon class="h-4 w-4" />
                        {{ navItems[0].title }}
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    align="end"
                    :class="isAdminLike ? 'min-w-48' : 'min-w-44'"
                    class="border-zinc-300 shadow-2xl dark:border-zinc-700 dark:bg-black"
                >
                    <DropdownMenuItem v-for="(child, idx) in navItems[0].children" :key="idx" as-child class="px-2 py-1.5">
                        <Link :href="child.href" prefetch as="button" class="w-full hover:bg-emerald-800">
                            <component v-if="child.icon" :is="child.icon" class="mr-2 h-4 w-4 text-black dark:text-white" />
                            {{ child.title }}
                        </Link>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </template>
    </div>
</template>
