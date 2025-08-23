<script setup lang="ts">
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { FileTextIcon, FolderKanban, Image as ImageIcon, LayoutGrid, Settings2Icon, Share2, UsersIcon } from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';

const mainNavItems: NavItem[] = [
    { title: 'Dashboard', href: '/admin', icon: LayoutGrid },
    {
        title: 'Content',
        href: '/admin/content',
        icon: FolderKanban,
        children: [
            { title: 'Posts', href: '/admin/content/posts' },
            { title: 'Editorial', href: '/admin/content/editorial' },
            { title: 'Categories', href: '/admin/content/categories' },
            { title: 'Tags', href: '/admin/content/tags' },
            { title: 'CTAs', href: '/admin/content/ctas' },
        ],
    },
    {
        title: 'Social Manager',
        href: '/admin/social',
        icon: Share2,
        children: [
            { title: 'Calendar', href: '/admin/social' },
            { title: 'Queue', href: '/admin/social/queue' },
            { title: 'Accounts', href: '/admin/social/accounts' },
        ],
    },
    { title: 'Media', href: '/admin/media', icon: ImageIcon },
    { title: 'Reports', href: '/admin/reports', icon: FileTextIcon },
    {
        title: 'Settings',
        href: '/admin/settings',
        icon: Settings2Icon,
        children: [
            { title: 'Site Settings', href: '/admin/settings/site' },
            { title: 'Security', href: '/admin/settings/security/captcha' },
            { title: 'Manage Users', href: '/admin/settings/users', icon: UsersIcon },
            { title: 'Roles & Permissions', href: '/admin/settings/users/roles-permissions' },
        ],
    },
];

const footerNavItems: NavItem[] = [];
</script>

<template>
    <Sidebar
        collapsible="icon"
        variant="inset"
        class="admin-sidebar sidebar rounded-2xl bg-sidebar/95 shadow-xl/20 ring-1 ring-sidebar-border/60 backdrop-blur supports-[backdrop-filter]:bg-sidebar/95"
    >
        <SidebarHeader class="px-3 pt-3">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child class="w-full">
                        <Link
                            :href="route('admin.dashboard')"
                            class="flex items-center gap-2 rounded-xl bg-secondary/40 px-3 py-2 transition hover:bg-secondary/60"
                        >
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent class="px-2 py-2">
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <div class="mx-3 my-2 h-px bg-sidebar-border/60"></div>

        <SidebarFooter class="border-t border-sidebar-border/60 px-3 pt-2 pb-3">
            <NavFooter :items="footerNavItems" />
            <div class="mt-2 flex justify-between">
                <NavUser />
            </div>
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>

<style scoped>
@reference "tailwindcss";
@reference "../../css/app.css";

/* Dark, elegant sidebar look and feel for links and groups */
.admin-sidebar :deep(a) {
    @apply flex items-center gap-3 rounded-xl px-3 py-2 text-sidebar-foreground opacity-80 transition-colors hover:bg-sidebar-accent/60 hover:opacity-100;
}

/* Active route emphasis (Ziggy/Router often sets aria-current="page") */
.admin-sidebar :deep(a[aria-current='page']),
.admin-sidebar :deep(a.router-link-active) {
    @apply bg-sidebar-accent text-sidebar-foreground ring-1 ring-sidebar-ring;
}

/* Subtle icon coloration */
.admin-sidebar :deep(svg) {
    @apply text-sidebar-foreground opacity-70;
}
.admin-sidebar :deep(a:hover svg),
.admin-sidebar :deep(a[aria-current='page'] svg) {
    @apply text-sidebar-foreground opacity-100;
}

/* Group headers or section labels if present inside NavMain */
.admin-sidebar :deep(.group-label) {
    @apply mt-2 mb-1 px-3 text-[10px] tracking-wide text-muted-foreground/70 uppercase;
}

/* Compact children indentation look */
.admin-sidebar :deep(.nav-children),
.admin-sidebar :deep(ul ul) {
    @apply ml-2 border-l border-sidebar-border/60 pl-2;
}

/* Improve focus states for keyboard nav */
.admin-sidebar :deep(a:focus-visible) {
    @apply ring-2 ring-sidebar-ring/60 outline-none;
}
</style>
