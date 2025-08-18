<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Button } from '@/components/ui/button';
import { User as UserIcon, LayoutGrid, Shield } from 'lucide-vue-next';

// Read auth and roles/permissions from Inertia shared props
const page = usePage();

const auth = computed<any>(() => (page.props as any)?.auth ?? {});
const user = computed<any>(() => auth.value?.user ?? null);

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

// Role-based helpers
const isAdminLike = computed(() => roleNames.value.some((n) => ['editor', 'admin', 'superadmin'].includes(String(n).toLowerCase())));
const isAppSubscriber = computed(() => roleNames.value.includes('subscriber') || permissionNames.value.includes('subscription-view'));
const isBlogSubscriber = computed(() => roleNames.value.includes('blog-reader'));
</script>

<template>
  <div class="flex items-center gap-2">
    <!-- Guest: show Sign In -->
    <template v-if="!user">
      <Link
        :href="route('login')"
        class="rounded-full border border-blue-600 bg-blue-600 px-4 py-1.5 text-sm font-medium text-white shadow-sm hover:border-zinc-400 dark:border-zinc-700 dark:text-zinc-900 dark:hover:border-blue-600"
      >
        Sign In
      </Link>
    </template>

    <!-- Admin/Editor/SuperAdmin: dropdown with Profile, Application Dashboard, Admin Area -->
    <template v-else-if="isAdminLike">
      <DropdownMenu>
        <DropdownMenuTrigger as-child>
          <Button variant="outline" class="h-9 gap-2">
            <UserIcon class="h-4 w-4" />
            {{ user.name || 'Account' }}
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="min-w-48">
          <DropdownMenuItem as-child>
            <Link :href="route('profile.edit')" prefetch as="button">
              <UserIcon class="mr-2 h-4 w-4" />
              Profile
            </Link>
          </DropdownMenuItem>
          <DropdownMenuItem as-child>
            <Link :href="route('dashboard')" prefetch as="button">
              <LayoutGrid class="mr-2 h-4 w-4" />
              Application Dashboard
            </Link>
          </DropdownMenuItem>
          <DropdownMenuItem as-child>
            <Link :href="route('admin.dashboard')" prefetch as="button">
              <Shield class="mr-2 h-4 w-4" />
              Admin Area
            </Link>
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>
    </template>

    <!-- App subscriber: dropdown with Profile and Application -->
    <template v-else-if="isAppSubscriber">
      <DropdownMenu>
        <DropdownMenuTrigger as-child>
          <Button variant="outline" class="h-9 gap-2">
            <UserIcon class="h-4 w-4" />
            {{ user.name || 'Account' }}
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="min-w-44">
          <DropdownMenuItem as-child>
            <Link :href="route('profile.edit')" prefetch as="button">
              <UserIcon class="mr-2 h-4 w-4" />
              Profile
            </Link>
          </DropdownMenuItem>
          <DropdownMenuItem as-child>
            <Link :href="route('app.dashboard')" prefetch as="button">
              <LayoutGrid class="mr-2 h-4 w-4" />
              Application
            </Link>
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>
    </template>

    <!-- Blog subscriber: direct link to profile -->
    <template v-else-if="isBlogSubscriber">
      <Link
        :href="route('profile.edit')"
        class="rounded-full border border-zinc-300 bg-white px-4 py-1.5 text-sm font-medium text-zinc-900 shadow-sm hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
      >
        Profile
      </Link>
    </template>

    <!-- Fallback for authenticated users without the above roles: show Profile link -->
    <template v-else>
      <Link
        :href="route('profile.edit')"
        class="rounded-full border border-zinc-300 bg-white px-4 py-1.5 text-sm font-medium text-zinc-900 shadow-sm hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
      >
        Profile
      </Link>
    </template>
  </div>
</template>
