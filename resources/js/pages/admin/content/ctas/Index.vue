<script setup lang="ts">
import CtaBlock from '@/components/cta/CtaBlock.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';

interface Cta {
    id: number;
    slug: string;
    title: string;
    description?: string | null;
    type: 'button' | 'banner' | 'inline' | 'sidebar';
    cta_text?: string | null;
    cta_url?: string | null;
    image?: string | null;
    position?: 'top' | 'middle' | 'bottom' | 'sidebar' | 'custom';
    priority?: number;
    active?: boolean;
}

const props = defineProps<{
    ctas: { data: Cta[]; links?: any[]; meta?: any };
    filters: { type?: string | null; active?: string | null; category?: string | null; tag?: string | null; q?: string | null };
}>();

const filters = reactive({
    type: props.filters?.type || '',
    active: props.filters?.active || '',
    category: props.filters?.category || '',
    tag: props.filters?.tag || '',
    q: props.filters?.q || '',
});

function applyFilters() {
    const query: Record<string, any> = {};
    if (filters.type) query.type = filters.type;
    if (filters.active !== '') query.active = filters.active;
    if (filters.category) query.category = filters.category;
    if (filters.tag) query.tag = filters.tag;
    if (filters.q) query.q = filters.q;
    router.get(route('admin.content.ctas.index'), query, { preserveState: true, replace: true });
}

function clearFilters() {
    filters.type = '';
    filters.active = '';
    filters.category = '';
    filters.tag = '';
    filters.q = '';
    applyFilters();
}

function cloneCta(id: number) {
    router.post(route('admin.content.ctas.clone', id), {}, { preserveScroll: true });
}
function toggleCta(id: number) {
    router.post(route('admin.content.ctas.toggle', id), {}, { preserveScroll: true });
}
function deleteCta(id: number) {
    if (!confirm('Delete this CTA?')) return;
    router.delete(route('admin.content.ctas.destroy', id), { preserveScroll: true });
}
</script>

<template>
    <AdminLayout title="CTAs">
        <div class="space-y-4 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">Call-To-Action Manager</h1>
                <div class="flex gap-2">
                    <Link :href="route('admin.content.ctas.create')" class="rounded bg-primary px-3 py-2 text-white">New CTA</Link>
                    <Link :href="route('admin.content.cta-settings.index')" class="rounded border px-3 py-2">Settings</Link>
                </div>
            </div>

            <div class="grid gap-3 rounded border p-4">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-5">
                    <div>
                        <label class="text-xs text-muted-foreground">Type</label>
                        <select v-model="filters.type" class="mt-1 w-full rounded border bg-transparent p-2">
                            <option value="">All</option>
                            <option value="button">Button</option>
                            <option value="banner">Banner</option>
                            <option value="inline">Inline</option>
                            <option value="sidebar">Sidebar</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs text-muted-foreground">Active</label>
                        <select v-model="filters.active" class="mt-1 w-full rounded border bg-transparent p-2">
                            <option value="">All</option>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs text-muted-foreground">Category (id or slug)</label>
                        <input v-model="filters.category" class="mt-1 w-full rounded border bg-transparent p-2" placeholder="category" />
                    </div>
                    <div>
                        <label class="text-xs text-muted-foreground">Tag (id or slug)</label>
                        <input v-model="filters.tag" class="mt-1 w-full rounded border bg-transparent p-2" placeholder="tag" />
                    </div>
                    <div>
                        <label class="text-xs text-muted-foreground">Search</label>
                        <input v-model="filters.q" class="mt-1 w-full rounded border bg-transparent p-2" placeholder="title/desc" />
                    </div>
                </div>
                <div class="flex gap-2">
                    <button @click="applyFilters" class="rounded bg-primary px-3 py-2 text-white">Apply</button>
                    <button @click="clearFilters" class="rounded border px-3 py-2">Clear</button>
                </div>
            </div>

            <div class="grid gap-3">
                <div
                    v-for="cta in props.ctas.data"
                    :key="cta.id"
                    class="rounded border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-900"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex-1">
                            <div class="flex items-center gap-2">
                                <div class="font-medium">{{ cta.title }}</div>
                                <span class="rounded border px-2 py-0.5 text-xs">{{ cta.type }}</span>
                                <span class="rounded border px-2 py-0.5 text-xs">pos: {{ cta.position }}</span>
                                <span class="rounded border px-2 py-0.5 text-xs">prio: {{ cta.priority ?? 0 }}</span>
                                <span
                                    class="rounded px-2 py-0.5 text-xs"
                                    :class="cta.active ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-700'"
                                    >{{ cta.active ? 'Active' : 'Inactive' }}</span
                                >
                            </div>
                            <div class="mt-3 max-w-3xl">
                                <CtaBlock :cta="cta" :tracking-enabled="false" />
                            </div>
                        </div>
                        <div class="flex flex-col gap-2">
                            <Link :href="route('admin.content.ctas.edit', cta.id)" class="rounded border px-2 py-1 text-sm">Edit</Link>
                            <button @click="cloneCta(cta.id)" class="rounded border px-2 py-1 text-sm">Clone</button>
                            <button @click="toggleCta(cta.id)" class="rounded border px-2 py-1 text-sm">
                                {{ cta.active ? 'Deactivate' : 'Activate' }}
                            </button>
                            <button @click="deleteCta(cta.id)" class="rounded border px-2 py-1 text-sm text-red-600">Delete</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
