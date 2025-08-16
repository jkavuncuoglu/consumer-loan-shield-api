<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { User } from '@/types';
import UserInfo from '@/components/UserInfo.vue';
import { DropdownMenuGroup, DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator } from '@/components/ui/dropdown-menu';

import { DrillIcon, HomeIcon, LogOut, Settings } from 'lucide-vue-next';

interface Props {
    user: User;
}

const handleLogout = () => {
    router.flushAll();
};

defineProps<Props>();


// Access current URL and auth user from Inertia page props
const page = usePage();

// Determine if we’re currently in the /admin/... area
const isAdminRoute = computed(() => page.url.startsWith('/admin'));

const roleNames = computed<string[]>(() => {
    const roles = (page.props as any)?.auth?.user?.roles ?? [];
    if (!Array.isArray(roles)) return [];
    return roles.map((r: any) => (typeof r === 'string' ? r : r?.name)).filter(Boolean);
});

const permissionNames = computed<string[]>(() => {
    const perms = (page.props as any)?.auth?.user?.permissions ?? [];
    if (!Array.isArray(perms)) return [];
    return perms.map((p: any) => (typeof p === 'string' ? p : p?.name)).filter(Boolean);
});

const canSeeAdministration = computed(() => {
    const hasRole = roleNames.value.some((n) => ['admin', 'superadmin'].includes(n));
    const hasPermission = permissionNames.value.includes('access admin');
    return hasRole || hasPermission;
});




</script>

<template>
    <DropdownMenuLabel class="p-0 font-normal">
        <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
            <UserInfo :user="user" :show-email="true" :show-theme-toggle="true" />
        </div>
    </DropdownMenuLabel>
    <DropdownMenuSeparator />
    <DropdownMenuGroup>
        <DropdownMenuItem :as-child="true">
            <Link class="block w-full" :href="route('profile.edit')" prefetch as="button">
                <Settings class="mr-2 h-4 w-4" />
                Settings
            </Link>
        </DropdownMenuItem>
    </DropdownMenuGroup>
    <DropdownMenuSeparator />
    <DropdownMenuGroup>
        <DropdownMenuItem :as-child="true">
            <Link class="block w-full" :href="route('home')" prefetch as="button">
                <HomeIcon class="mr-2 h-4 w-4" />
                Back to Home
            </Link>
        </DropdownMenuItem>
    </DropdownMenuGroup>
    <DropdownMenuSeparator />
    <template v-if="isAdminRoute">
        <DropdownMenuGroup>
            <DropdownMenuItem :as-child="true">
                <Link class="block w-full" :href="route('dashboard')" prefetch as="button">
                    <DrillIcon class="mr-2 h-4 w-4" />
                    Application
                </Link>
            </DropdownMenuItem>
        </DropdownMenuGroup>
        <DropdownMenuSeparator />
    </template>
    <template v-else-if="canSeeAdministration">
        <DropdownMenuGroup>
            <DropdownMenuItem :as-child="true">
                <Link class="block w-full" :href="route('admin.dashboard')" prefetch as="button">
                    <DrillIcon class="mr-2 h-4 w-4" />
                    Administration
                </Link>
            </DropdownMenuItem>
        </DropdownMenuGroup>
        <DropdownMenuSeparator />
    </template>

    <DropdownMenuItem :as-child="true">
        <Link class="block w-full" method="post" :href="route('logout')" @click="handleLogout" as="button">
            <LogOut class="mr-2 h-4 w-4" />
            Log out
        </Link>
    </DropdownMenuItem>
</template>
