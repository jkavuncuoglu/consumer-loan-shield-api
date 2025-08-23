<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';

type Platform = 'x' | 'facebook' | 'linkedin';
interface Account {
    id: number;
    platform: Platform;
    account_name: string;
    account_handle?: string | null;
    active: boolean;
    token_expires_at?: string | null;
}

const props = defineProps<{ accounts: Account[]; platforms: Platform[] }>();

const form = ref({
    platform: 'x' as Platform,
    account_name: '',
    account_handle: '',
    access_token: '',
    refresh_token: '',
    token_expires_at: '',
    active: true,
});

async function connect() {
    const resp = await fetch(route('admin.social.accounts.connect'), {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
        },
        credentials: 'same-origin',
        body: JSON.stringify(form.value),
    });
    if (resp.ok) {
        window.location.reload();
    }
}

async function disconnect(id: number) {
    if (!confirm('Remove this account?')) return;
    await fetch(route('admin.social.accounts.destroy', id), {
        method: 'DELETE',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
        },
        credentials: 'same-origin',
    });
    window.location.reload();
}
</script>

<template>
    <AdminLayout title="Social Manager: Accounts">
        <div class="space-y-4 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold text-zinc-900 dark:text-zinc-100">Social Accounts</h1>
                <div class="flex items-center gap-2">
                    <Link
                        :href="route('admin.social.calendar')"
                        class="rounded border border-zinc-300 px-3 py-1.5 text-sm dark:border-zinc-700 dark:text-zinc-200"
                        >Calendar</Link
                    >
                    <Link
                        :href="route('admin.social.queue')"
                        class="rounded border border-zinc-300 px-3 py-1.5 text-sm dark:border-zinc-700 dark:text-zinc-200"
                        >Queue</Link
                    >
                </div>
            </div>

            <!-- Connect form -->
            <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                <h2 class="mb-2 text-sm font-semibold text-zinc-800 dark:text-zinc-200">Connect Account</h2>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm">Platform</label>
                        <select
                            v-model="form.platform"
                            class="w-full rounded border border-zinc-300 bg-white p-2 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        >
                            <option v-for="p in props.platforms" :key="p" :value="p">{{ p.toUpperCase() }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm">Account name</label>
                        <input
                            v-model="form.account_name"
                            type="text"
                            class="w-full rounded border border-zinc-300 bg-white p-2 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm">Handle (optional)</label>
                        <input
                            v-model="form.account_handle"
                            type="text"
                            class="w-full rounded border border-zinc-300 bg-white p-2 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm">Access token</label>
                        <input
                            v-model="form.access_token"
                            type="text"
                            class="w-full rounded border border-zinc-300 bg-white p-2 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm">Refresh token (optional)</label>
                        <input
                            v-model="form.refresh_token"
                            type="text"
                            class="w-full rounded border border-zinc-300 bg-white p-2 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm">Token expires at (optional)</label>
                        <input
                            v-model="form.token_expires_at"
                            type="datetime-local"
                            class="w-full rounded border border-zinc-300 bg-white p-2 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        />
                    </div>
                    <div class="flex items-center gap-2">
                        <input id="active" v-model="form.active" type="checkbox" class="h-4 w-4" />
                        <label for="active" class="text-sm">Active</label>
                    </div>
                </div>
                <div class="mt-3 flex items-center justify-end">
                    <button type="button" class="rounded bg-primary px-3 py-1.5 text-sm text-white" @click="connect">Connect</button>
                </div>
            </div>

            <!-- Accounts list -->
            <div class="overflow-hidden rounded border border-zinc-200 dark:border-zinc-800">
                <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-800">
                    <thead class="bg-zinc-50 dark:bg-zinc-900">
                        <tr class="text-left text-xs text-zinc-500 uppercase dark:text-zinc-400">
                            <th class="px-3 py-2">Platform</th>
                            <th class="px-3 py-2">Account</th>
                            <th class="px-3 py-2">Handle</th>
                            <th class="px-3 py-2">Active</th>
                            <th class="px-3 py-2">Token expires</th>
                            <th class="px-3 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        <tr v-for="a in props.accounts" :key="a.id" class="text-sm">
                            <td class="px-3 py-2 font-mono text-xs">{{ a.platform.toUpperCase() }}</td>
                            <td class="px-3 py-2">{{ a.account_name }}</td>
                            <td class="px-3 py-2">{{ a.account_handle || '—' }}</td>
                            <td class="px-3 py-2">{{ a.active ? 'Yes' : 'No' }}</td>
                            <td class="px-3 py-2 font-mono text-xs">{{ a.token_expires_at || '—' }}</td>
                            <td class="px-3 py-2">
                                <button
                                    type="button"
                                    class="rounded border border-zinc-300 px-2 py-1 text-xs dark:border-zinc-700"
                                    @click="disconnect(a.id)"
                                >
                                    Remove
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!props.accounts.length">
                            <td colspan="6" class="px-3 py-3 text-sm text-zinc-500 dark:text-zinc-400">No accounts connected yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>
