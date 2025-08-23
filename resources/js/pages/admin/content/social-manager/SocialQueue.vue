<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Link } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import SocialComposer from './components/SocialComposer.vue';

type Platform = 'x' | 'facebook' | 'linkedin';
interface Account {
    id: number;
    platform: Platform;
    account_name: string;
    account_handle?: string | null;
}
interface Row {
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

const rows = ref<Row[]>([]);
const loading = ref(false);
const platformFilter = ref<Platform | 'all'>('all');
const statusFilter = ref<'all' | 'scheduled' | 'draft' | 'publishing' | 'published' | 'failed' | 'canceled'>('all');
const composerOpen = ref(false);

async function load() {
    loading.value = true;
    try {
        const p = new URLSearchParams();
        if (platformFilter.value !== 'all') p.set('platform', platformFilter.value);
        if (statusFilter.value !== 'all') p.set('status', statusFilter.value);
        const resp = await fetch(route('admin.social.posts.index') + (p.toString() ? `?${p.toString()}` : ''), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        if (resp.ok) {
            const data = await resp.json().catch(() => []);
            rows.value = Array.isArray(data) ? data : [];
        }
    } finally {
        loading.value = false;
    }
}

onMounted(load);

async function cancel(id: number) {
    if (!confirm('Cancel this scheduled post?')) return;
    await fetch(route('admin.social.posts.destroy', id), {
        method: 'DELETE',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
        },
        credentials: 'same-origin',
    });
    await load();
}

const filtered = computed(() => rows.value);
</script>

<template>
    <AdminLayout title="Social Manager: Queue">
        <div class="space-y-4 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold text-zinc-900 dark:text-zinc-100">Social Queue</h1>
                <div class="flex items-center gap-2">
                    <Link
                        :href="route('admin.social.calendar')"
                        class="rounded border border-zinc-300 px-3 py-1.5 text-sm dark:border-zinc-700 dark:text-zinc-200"
                        >Calendar</Link
                    >
                    <Link
                        :href="route('admin.social.accounts')"
                        class="rounded border border-zinc-300 px-3 py-1.5 text-sm dark:border-zinc-700 dark:text-zinc-200"
                        >Accounts</Link
                    >
                    <button type="button" class="rounded bg-primary px-3 py-1.5 text-sm text-white" @click="composerOpen = true">
                        New Social Post
                    </button>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select
                    v-model="platformFilter"
                    class="rounded border border-zinc-300 bg-white p-2 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                    @change="load"
                >
                    <option value="all">All platforms</option>
                    <option v-for="p in props.platforms" :key="p" :value="p">{{ p.toUpperCase() }}</option>
                </select>
                <select
                    v-model="statusFilter"
                    class="rounded border border-zinc-300 bg-white p-2 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                    @change="load"
                >
                    <option value="all">All statuses</option>
                    <option value="scheduled">Scheduled</option>
                    <option value="draft">Draft</option>
                    <option value="publishing">Publishing</option>
                    <option value="published">Published</option>
                    <option value="failed">Failed</option>
                    <option value="canceled">Canceled</option>
                </select>
            </div>

            <div class="overflow-hidden rounded border border-zinc-200 dark:border-zinc-800">
                <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-800">
                    <thead class="bg-zinc-50 dark:bg-zinc-900">
                        <tr class="text-left text-xs text-zinc-500 uppercase dark:text-zinc-400">
                            <th class="px-3 py-2">Platform</th>
                            <th class="px-3 py-2">Account</th>
                            <th class="px-3 py-2">Caption</th>
                            <th class="px-3 py-2">Link</th>
                            <th class="px-3 py-2">Scheduled</th>
                            <th class="px-3 py-2">Status</th>
                            <th class="px-3 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        <tr v-if="loading">
                            <td colspan="7" class="px-3 py-3 text-sm text-zinc-500 dark:text-zinc-400">Loading…</td>
                        </tr>
                        <tr v-for="r in filtered" :key="r.id" class="text-sm">
                            <td class="px-3 py-2 font-mono text-xs">{{ r.platform.toUpperCase() }}</td>
                            <td class="px-3 py-2">
                                {{ r.account?.name }}
                                <span class="text-xs text-zinc-500" v-if="r.account?.handle">({{ r.account.handle }})</span>
                            </td>
                            <td class="max-w-[28rem] px-3 py-2">
                                <div class="line-clamp-2 text-zinc-800 dark:text-zinc-200">{{ r.caption }}</div>
                            </td>
                            <td class="px-3 py-2">
                                <a
                                    v-if="r.link_url"
                                    :href="r.link_url"
                                    target="_blank"
                                    class="truncate text-emerald-600 underline dark:text-emerald-400"
                                    >{{ r.link_url }}</a
                                >
                                <span v-else class="text-zinc-400">—</span>
                            </td>
                            <td class="px-3 py-2 font-mono text-xs">{{ r.scheduled_at || '—' }}</td>
                            <td
                                class="px-3 py-2 capitalize"
                                :class="r.status === 'failed' ? 'text-red-600' : r.status === 'published' ? 'text-green-600' : 'text-zinc-500'"
                            >
                                {{ r.status }}
                            </td>
                            <td class="px-3 py-2">
                                <button
                                    type="button"
                                    class="rounded border border-zinc-300 px-2 py-1 text-xs dark:border-zinc-700"
                                    @click="cancel(r.id)"
                                >
                                    Cancel
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!loading && !filtered.length">
                            <td colspan="7" class="px-3 py-3 text-sm text-zinc-500 dark:text-zinc-400">No items.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <SocialComposer :open="composerOpen" :platforms="props.platforms" :accounts="props.accounts" @close="composerOpen = false" @saved="load" />
    </AdminLayout>
</template>
