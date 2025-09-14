<script setup lang="ts">
import { Button } from '@/components/ui/button';
import CreateTokenModal from '@/components/CreateTokenModal.vue';
import axios, { initCsrfProtection } from '@/http';
import { computed, onMounted, reactive, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';

function fmtDate(val?: string | null): string {
    if (!val) return '-';
    const d = new Date(val);
    if (isNaN(d.getTime())) return String(val);
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    const yyyy = String(d.getFullYear());
    const hh = String(d.getHours()).padStart(2, '0');
    const min = String(d.getMinutes()).padStart(2, '0');
    return `${mm}/${dd}/${yyyy} ${hh}:${min}`;
}

const page = usePage();
const auth = page.props.auth as any;

const canViewTokens = computed(() => (auth?.permissions || []).includes('api-tokens.view'));
const canCreateTokens = computed(() => (auth?.permissions || []).includes('api-tokens.create'));
const canDeleteTokens = computed(() => (auth?.permissions || []).includes('api-tokens.delete'));

const tokens = ref<{ id: number; name: string; abilities?: string[]; expires_at?: string | null; created_at?: string; last_used_at?: string }[]>([]);
const confirmingDeleteId = ref<number | null>(null);
const showCreateModal = ref(false);
const tokenCreatedBanner = ref<string | null>(null);
const abilitiesViewer = ref<{ open: boolean; abilities: string[] }>({ open: false, abilities: [] });

const availableScopes = reactive<string[]>([]);

const groupedAbilities = computed(() => {
    const groups: Record<string, string[]> = {};
    const list = abilitiesViewer.value?.abilities || [];
    for (const ab of list) {
        if (!ab || ab === '*') continue;
        const [cat, perm] = String(ab).split(':');
        const category = cat || 'general';
        const permission = perm || cat || ab;
        if (!groups[category]) groups[category] = [];
        groups[category].push(permission);
    }
    return Object.entries(groups).map(([category, permissions]) => ({ category, permissions }));
});

const fetchTokens = async () => {
    if (!canViewTokens.value) return;
    const { data } = await axios.get('/api/tokens');
    tokens.value = data?.data || [];
};

const deleteToken = async (id: number) => {
    if (!canDeleteTokens.value) return;
    await initCsrfProtection();
    await axios.delete(`/api/tokens/${id}`);
    await fetchTokens();
    confirmingDeleteId.value = null;
};

const onTokenCreated = async ({ name }: { name: string }) => {
    tokenCreatedBanner.value = `Token "${name}" created. Copy the token now and store it securely.`;
    await fetchTokens();
};

onMounted(async () => {
    try {
        if (canCreateTokens.value) {
            console.log('fetching available scopes');
            const res = await fetch('/api/tokens/abilities', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            console.log('fetched available scopes', res);
            if (res.ok) {
                const data = await res.json();
                if (Array.isArray(data.data) && data.data.length) {
                    availableScopes.splice(0, availableScopes.length, ...data.data);
                }
            }
        }
    } catch {
        // ignore; fallback list remains empty
    }
    fetchTokens();
});
</script>

<template>
    <div v-if="canViewTokens || canCreateTokens" class="flex flex-col space-y-6">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-semibold text-zinc-800 dark:text-zinc-200">API tokens</h3>
            <Button v-if="canCreateTokens" size="sm" @click="showCreateModal = true">New token</Button>
        </div>

        <div v-if="tokenCreatedBanner" class="rounded-md border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-900/20 dark:text-amber-200">
            {{ tokenCreatedBanner }}
        </div>

        <div>
            <div class="overflow-x-auto">
                <table class="min-w-full table-fixed text-left">
                    <thead>
                        <tr class="border-b text-zinc-800 dark:text-zinc-200">
                            <th class="py-2 pr-4">Name</th>
                            <th class="py-2 pr-4">Expires</th>
                            <th class="py-2 pr-4">Created</th>
                            <th class="py-2 pr-4">Last used</th>
                            <th class="py-2 pr-4">Details</th>
                            <th class="py-2 pr-4" v-if="canDeleteTokens">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="text-zinc-700 dark:text-zinc-300">
                        <tr v-for="t in tokens" :key="t.id" class="border-b">
                            <td class="py-2 pr-4">{{ t.name }}</td>
                            <td class="py-2 pr-4 whitespace-nowrap">{{ fmtDate(t.expires_at) }}</td>
                            <td class="py-2 pr-4 whitespace-nowrap">{{ fmtDate(t.created_at) }}</td>
                            <td class="py-2 pr-4 whitespace-nowrap">{{ fmtDate(t.last_used_at) }}</td>
                            <td class="py-2 pr-4">
                                <Button
                                    size="sm"
                                    variant="secondary"
                                    @click="
                                        abilitiesViewer = {
                                            open: true,
                                            abilities: t.abilities && t.abilities.length ? t.abilities : ['*'],
                                        }
                                    "
                                    >View</Button
                                >
                            </td>
                            <td class="py-2 pr-4" v-if="canDeleteTokens">
                                <template v-if="confirmingDeleteId === t.id">
                                    <div class="flex items-center gap-2">
                                        <Button variant="destructive" size="sm" @click="deleteToken(t.id)">Confirm</Button>
                                        <Button variant="secondary" size="sm" @click="confirmingDeleteId = null">Cancel</Button>
                                    </div>
                                </template>
                                <template v-else>
                                    <Button variant="destructive" size="sm" @click="confirmingDeleteId = t.id">Delete</Button>
                                </template>
                            </td>
                        </tr>
                        <tr v-if="tokens.length === 0">
                            <td :colspan="canDeleteTokens ? 6 : 5" class="py-3 text-sm text-zinc-600 dark:text-zinc-400">
                                No tokens yet
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Simple abilities popup -->
            <div v-if="abilitiesViewer.open" class="fixed inset-0 z-40 flex items-center justify-center">
                <div class="absolute inset-0 bg-black/40" @click="abilitiesViewer.open = false" />
                <div
                    class="relative z-10 w-full max-w-md rounded-lg border border-zinc-200 bg-white p-4 shadow-lg dark:border-zinc-800 dark:bg-zinc-900"
                >
                    <h3 class="mb-2 text-base font-semibold text-zinc-800 dark:text-zinc-200">Token abilities</h3>
                    <div class="text-sm text-zinc-700 dark:text-zinc-300">
                        <template v-if="abilitiesViewer.abilities.length === 1 && abilitiesViewer.abilities[0] === '*'">
                            All abilities (*)
                        </template>
                        <div v-else>
                            <div v-for="(g, idx) in groupedAbilities" :key="g.category" class="mb-2">
                                <div class="font-mono text-zinc-800 dark:text-zinc-200">[{{ g.category }}]</div>
                                <div class="mt-1 pl-2">
                                    <div v-for="p in g.permissions" :key="p" class="capitalize">{{ p }}</div>
                                </div>
                                <div v-if="idx < groupedAbilities.length - 1" class="my-2 text-zinc-400">------</div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 text-right">
                        <Button size="sm" @click="abilitiesViewer.open = false">Close</Button>
                    </div>
                </div>
            </div>
        </div>

        <CreateTokenModal v-if="canCreateTokens" v-model:open="showCreateModal" :availableAbilities="availableScopes" @created="onTokenCreated" />
    </div>
</template>
