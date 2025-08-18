<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import SocialComposer from './components/SocialComposer.vue';
import { ref, onMounted, computed } from 'vue';
import { Link } from '@inertiajs/vue3';

type Platform = 'x' | 'facebook' | 'linkedin';
interface Account { id: number; platform: Platform; account_name: string; account_handle?: string | null }
interface Event {
  id: number;
  platform: Platform;
  account: { id: number | null; name: string; handle: string };
  caption: string | null;
  link_url: string | null;
  scheduled_at: string | null;
  status: string;
}

const props = defineProps<{
  platforms: Platform[];
  accounts: Account[];
}>();

const view = ref<'list' | 'week' | 'month'>('list');
const events = ref<Event[]>([]);
const loading = ref(false);
const composerOpen = ref(false);

async function load() {
  loading.value = true;
  try {
    const resp = await fetch(route('admin.social.posts.index'), {
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    });
    if (resp.ok) {
      const data = await resp.json().catch(() => []);
      events.value = Array.isArray(data) ? data : [];
    }
  } finally {
    loading.value = false;
  }
}

onMounted(load);

const groupedByDay = computed(() => {
  const map = new Map<string, Event[]>();
  for (const e of events.value) {
    const day = (e.scheduled_at || '').slice(0, 10);
    if (!map.has(day)) map.set(day, []);
    map.get(day)!.push(e);
  }
  // sort each bucket
  for (const [k, arr] of map.entries()) {
    arr.sort((a, b) => (a.scheduled_at || '').localeCompare(b.scheduled_at || ''));
  }
  return Array.from(map.entries()).sort((a, b) => a[0].localeCompare(b[0]));
});
</script>

<template>
  <AdminLayout title="Social Manager: Calendar">
    <div class="space-y-4 p-6">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold text-zinc-900 dark:text-zinc-100">Social Calendar</h1>
        <div class="flex items-center gap-2">
          <Link :href="route('admin.social.queue')" class="rounded border border-zinc-300 px-3 py-1.5 text-sm dark:border-zinc-700 dark:text-zinc-200">Queue</Link>
          <Link :href="route('admin.social.accounts')" class="rounded border border-zinc-300 px-3 py-1.5 text-sm dark:border-zinc-700 dark:text-zinc-200">Accounts</Link>
          <button type="button" class="rounded bg-primary px-3 py-1.5 text-sm text-white" @click="composerOpen = true">
            New Social Post
          </button>
        </div>
      </div>

      <div class="flex items-center gap-2">
        <button
          type="button"
          :class="['rounded px-2 py-1 text-sm', view === 'list' ? 'bg-zinc-200 dark:bg-zinc-800' : 'border border-zinc-300 dark:border-zinc-700']"
          @click="view = 'list'"
        >List</button>
        <button
          type="button"
          :class="['rounded px-2 py-1 text-sm', view === 'week' ? 'bg-zinc-200 dark:bg-zinc-800' : 'border border-zinc-300 dark:border-zinc-700']"
          @click="view = 'week'"
        >Week</button>
        <button
          type="button"
          :class="['rounded px-2 py-1 text-sm', view === 'month' ? 'bg-zinc-200 dark:bg-zinc-800' : 'border border-zinc-300 dark:border-zinc-700']"
          @click="view = 'month'"
        >Month</button>
      </div>

      <!-- Simple list view grouped by day -->
      <div v-if="view === 'list'" class="space-y-4">
        <div v-if="loading" class="text-sm text-zinc-500 dark:text-zinc-400">Loading…</div>
        <div v-for="[day, items] in groupedByDay" :key="day" class="rounded border border-zinc-200 dark:border-zinc-800">
          <div class="border-b border-zinc-200 bg-zinc-50 p-2 text-sm font-medium dark:border-zinc-800 dark:bg-zinc-900">
            {{ day }}
          </div>
          <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
            <div v-for="e in items" :key="e.id" class="p-3">
              <div class="flex items-center justify-between">
                <div class="text-sm">
                  <span class="mr-2 rounded bg-zinc-200 px-1.5 py-0.5 text-xs dark:bg-zinc-800">{{ e.platform.toUpperCase() }}</span>
                  <span class="text-zinc-700 dark:text-zinc-300">{{ e.account?.name }}</span>
                  <span class="text-xs text-zinc-500">• {{ e.scheduled_at?.slice(11,16) || '—' }}</span>
                </div>
                <div class="text-xs capitalize" :class="e.status === 'failed' ? 'text-red-600' : e.status === 'published' ? 'text-green-600' : 'text-zinc-500'">
                  {{ e.status }}
                </div>
              </div>
              <div v-if="e.caption" class="mt-1 line-clamp-2 text-sm text-zinc-700 dark:text-zinc-300">{{ e.caption }}</div>
              <div v-if="e.link_url" class="mt-1 truncate text-xs text-blue-600 underline dark:text-blue-400">
                <a :href="e.link_url" target="_blank">{{ e.link_url }}</a>
              </div>
            </div>
          </div>
        </div>
        <div v-if="!loading && !groupedByDay.length" class="text-sm text-zinc-500 dark:text-zinc-400">No scheduled posts.</div>
      </div>

      <!-- Week/Month placeholders (can be iteratively enhanced) -->
      <div v-else class="rounded border border-dashed border-zinc-300 p-6 text-sm text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
        Basic {{ view }} view coming soon. Use List view or the Queue for details.
      </div>
    </div>

    <SocialComposer
      :open="composerOpen"
      :platforms="props.platforms"
      :accounts="props.accounts"
      @close="composerOpen = false"
      @saved="load"
    />
  </AdminLayout>
</template>
