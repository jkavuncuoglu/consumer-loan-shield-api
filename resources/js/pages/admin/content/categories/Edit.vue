<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

type Cat = { id: number; name: string; parent_id: number | null };

const props = defineProps<{
    category: any | null;
    categories: Cat[];
}>();

// Build hierarchical options (excluding the current category and its descendants when editing)
function buildHierarchicalOptions(items: Cat[], excludeId?: number): { id: number; label: string }[] {
    // Build children map
    const children = new Map<number | null, Cat[]>();
    for (const it of items) {
        const key = (it.parent_id ?? null) as number | null;
        if (!children.has(key)) children.set(key, []);
        children.get(key)!.push(it);
    }
    // Sort each group by name
    for (const arr of children.values()) {
        arr.sort((a, b) => a.name.localeCompare(b.name));
    }

    // If excluding, collect descendants of excludeId
    const excluded = new Set<number>();
    if (excludeId) {
        const stack: number[] = [excludeId];
        while (stack.length) {
            const id = stack.pop()!;
            excluded.add(id);
            const kids = children.get(id) || [];
            for (const k of kids) stack.push(k.id);
        }
    }

    // DFS to flatten with indentation
    const out: { id: number; label: string }[] = [];
    const dfs = (parent: number | null, depth: number) => {
        const list = children.get(parent) || [];
        for (const c of list) {
            if (excluded.has(c.id)) continue;
            const prefix = depth > 0 ? '— '.repeat(depth) : '';
            out.push({ id: c.id, label: `${prefix}${c.name}` });
            dfs(c.id, depth + 1);
        }
    };
    dfs(null, 0);
    return out;
}

const parentOptions = computed(() => buildHierarchicalOptions(props.categories || [], props.category?.id ?? undefined));

const form = useForm({
    name: props.category?.name ?? '',
    slug: props.category?.slug ?? '',
    parent_id: props.category?.parent_id ?? null,
    description: props.category?.description ?? '',
    meta_title: props.category?.meta_title ?? '',
    meta_description: props.category?.meta_description ?? '',
    meta_keywords: props.category?.meta_keywords ?? '',
    canonical_url: props.category?.canonical_url ?? '',
});

// SEO helpers and auto-fill for meta fields
const userEditedMetaTitle = ref(false);
const userEditedMetaKeywords = ref(false);

const STOP_WORDS = new Set([
    'a',
    'an',
    'and',
    'are',
    'as',
    'at',
    'be',
    'but',
    'by',
    'for',
    'if',
    'in',
    'into',
    'is',
    'it',
    'no',
    'not',
    'of',
    'on',
    'or',
    's',
    'such',
    't',
    'that',
    'the',
    'their',
    'then',
    'there',
    'these',
    'they',
    'this',
    'to',
    'was',
    'will',
    'with',
    'your',
    'our',
    'from',
    'you',
    'we',
    'us',
    'how',
    'what',
    'why',
    'when',
    'where',
]);

function deriveKeywordsFromName(name: string): string {
    const words = (name || '')
        .toLowerCase()
        .split(/[^a-z0-9]+/)
        .map((w) => w.trim())
        .filter((w) => w.length >= 3 && !STOP_WORDS.has(w));
    const dedup: string[] = [];
    const seen = new Set<string>();
    for (const w of words) {
        if (!seen.has(w)) {
            dedup.push(w);
            seen.add(w);
        }
    }
    return dedup.slice(0, 10).join(', ');
}

function normalizeKeywords(input: string): string {
    const parts = (input || '')
        .split(',')
        .map((p) => p.trim())
        .filter(Boolean);
    const out: string[] = [];
    const seen = new Set<string>();
    for (const p of parts) {
        const key = p.toLowerCase();
        if (!seen.has(key)) {
            out.push(p);
            seen.add(key);
        }
        if (out.length >= 10) break;
    }
    let result = out.join(', ');
    if (result.length > 255) {
        result = result.substring(0, 255);
        const lastComma = result.lastIndexOf(',');
        if (lastComma > 0) result = result.substring(0, lastComma);
    }
    return result;
}

const metaTitleLen = computed(() => (form.meta_title || '').trim().length);

const keywordsCount = computed(() => {
    const parts = (form.meta_keywords || '')
        .split(',')
        .map((p) => p.trim())
        .filter(Boolean);
    return parts.length;
});

watch(
    () => form.name,
    (val) => {
        if (!val) return;
        if (!userEditedMetaTitle.value && (!form.meta_title || form.meta_title.trim() === '')) {
            form.meta_title = String(val).trim().substring(0, 60);
        }
        if (!userEditedMetaKeywords.value && (!form.meta_keywords || form.meta_keywords.trim() === '')) {
            form.meta_keywords = deriveKeywordsFromName(String(val));
        }
    },
);

function submitCategory() {
    const nameStr = String(form.name || '').trim();
    if (!form.meta_title || form.meta_title.trim() === '') {
        form.meta_title = nameStr.substring(0, 60);
    } else {
        form.meta_title = form.meta_title.trim().substring(0, 60);
    }
    if (!form.meta_keywords || form.meta_keywords.trim() === '') {
        form.meta_keywords = normalizeKeywords(deriveKeywordsFromName(nameStr));
    } else {
        form.meta_keywords = normalizeKeywords(form.meta_keywords);
    }

    if (props.category) {
        form.put(route('admin.content.categories.update', props.category.id));
    } else {
        form.post(route('admin.content.categories.store'));
    }
}
</script>

<template>
    <AdminLayout title="Edit Category">
        <div class="space-y-4 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">{{ props.category ? 'Edit Category' : 'New Category' }}</h1>
                <Link :href="route('admin.content.categories.index')" class="text-sm underline">Back</Link>
            </div>

            <form class="grid gap-3" @submit.prevent="submitCategory">
                <input
                    v-model="form.name"
                    type="text"
                    placeholder="Name"
                    class="rounded border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:ring-2 focus:ring-zinc-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:ring-zinc-400"
                />
                <input
                    v-model="form.slug"
                    type="text"
                    placeholder="Slug (optional)"
                    class="rounded border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:ring-2 focus:ring-zinc-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:ring-zinc-400"
                />

                <!-- Parent selector -->
                <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Parent Category</label>
                    <select
                        v-model="form.parent_id"
                        class="rounded border border-zinc-300 bg-white p-2 text-zinc-900 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                    >
                        <option :value="null">Root (no parent)</option>
                        <option v-for="opt in parentOptions" :key="opt.id" :value="opt.id">
                            {{ opt.label }}
                        </option>
                    </select>
                </div>

                <textarea
                    v-model="form.description"
                    placeholder="Description"
                    class="rounded border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:ring-2 focus:ring-zinc-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:ring-zinc-400"
                ></textarea>

                <!-- Meta Title (SEO) -->
                <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Meta Title</label>
                    <input
                        v-model="form.meta_title"
                        @input="userEditedMetaTitle = true"
                        type="text"
                        maxlength="70"
                        placeholder="SEO title shown in SERPs (aim for 30–60 characters)."
                        class="rounded border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:ring-2 focus:ring-zinc-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:ring-zinc-400"
                    />
                    <div
                        class="flex justify-between text-xs"
                        :class="
                            metaTitleLen === 0
                                ? 'text-amber-600'
                                : metaTitleLen < 30 || metaTitleLen > 60
                                  ? 'text-amber-600'
                                  : 'text-zinc-500 dark:text-zinc-400'
                        "
                    >
                        <span>
                            {{
                                metaTitleLen === 0
                                    ? 'Provide a clear, unique title.'
                                    : metaTitleLen < 30
                                      ? 'Title may be too short.'
                                      : metaTitleLen > 60
                                        ? 'Title may be truncated in search results.'
                                        : 'Looks good.'
                            }}
                        </span>
                        <span>{{ metaTitleLen }}/60</span>
                    </div>
                </div>

                <!-- Meta Keywords (SEO) -->
                <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Meta Keywords</label>
                    <input
                        v-model="form.meta_keywords"
                        @input="userEditedMetaKeywords = true"
                        @blur="form.meta_keywords = normalizeKeywords(form.meta_keywords || '')"
                        type="text"
                        maxlength="255"
                        placeholder="Comma-separated keywords (1–10)."
                        class="rounded border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:ring-2 focus:ring-zinc-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:ring-zinc-400"
                    />
                    <div
                        class="flex justify-between text-xs"
                        :class="keywordsCount === 0 || keywordsCount > 10 ? 'text-amber-600' : 'text-zinc-500 dark:text-zinc-400'"
                    >
                        <span>
                            {{
                                keywordsCount === 0
                                    ? 'Add 1–10 relevant keywords separated by commas.'
                                    : keywordsCount > 10
                                      ? 'Limit keywords to 10 for clarity.'
                                      : 'Looks good.'
                            }}
                        </span>
                        <span>{{ keywordsCount }} keyword{{ keywordsCount === 1 ? '' : 's' }}</span>
                    </div>
                </div>

                <!-- Meta Description -->
                <textarea
                    v-model="form.meta_description"
                    placeholder="Meta description"
                    class="rounded border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:ring-2 focus:ring-zinc-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:ring-zinc-400"
                ></textarea>

                <input
                    v-model="form.canonical_url"
                    type="text"
                    placeholder="Canonical URL"
                    class="rounded border border-zinc-300 bg-white p-2 text-zinc-900 focus:ring-2 focus:ring-zinc-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:ring-zinc-400"
                />
                <button type="submit" class="w-fit rounded bg-primary px-3 py-2 text-white">Save</button>
            </form>
        </div>
    </AdminLayout>
</template>
