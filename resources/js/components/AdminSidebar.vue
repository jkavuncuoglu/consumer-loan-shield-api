<script setup lang="ts">
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { UsersIcon, LayoutGrid, Settings2Icon, FileTextIcon, FolderKanban, Image as ImageIcon, Share2 } from 'lucide-vue-next';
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
  <Sidebar collapsible="icon" variant="inset">
    <SidebarHeader>
      <SidebarMenu>
        <SidebarMenuItem>
          <SidebarMenuButton size="lg" as-child>
            <Link :href="route('admin.dashboard')">
              <AppLogo />
            </Link>
          </SidebarMenuButton>
        </SidebarMenuItem>
      </SidebarMenu>
    </SidebarHeader>

    <SidebarContent>
      <NavMain :items="mainNavItems" />
    </SidebarContent>

    <SidebarFooter>
      <NavFooter :items="footerNavItems" />
      <div class="flex justify-between">
        <NavUser />
      </div>
    </SidebarFooter>
  </Sidebar>
  <slot />
</template>
