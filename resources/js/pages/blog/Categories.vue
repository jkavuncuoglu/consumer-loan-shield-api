<script setup lang="ts">
import BlogLayout from '@/layouts/BlogLayout.vue';
import { Link } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';

interface Category {
    id: number;
    name: string;
    slug: string;
}
interface Post {
    id: number;
    title: string;
    slug: string;
    excerpt?: string | null;
    published_at?: string | null;
}

const props = defineProps<{
    categories: Category[];
    posts: any; // initial paginator
    sort: string;
}>();

const sort = ref(props.sort || 'newest');
const categoryFilter = ref('');
const selectedIds = ref<number[]>([]);

const visibleCategories = computed(() => {
    const q = categoryFilter.value.trim().toLowerCase();
    if (!q) return props.categories;
    return props.categories.filter((c) => c.name.toLowerCase().includes(q));
});

// Posts feed state
const items = ref<Post[]>([...(props.posts?.data ?? [])]);
const page = ref<number>(props.posts?.current_page ?? 1);
const lastPage = ref<number>(props.posts?.last_page ?? 1);
const loading = ref(false);

function toggleCategory(id: number) {
    const idx = selectedIds.value.indexOf(id);
    if (idx >= 0) selectedIds.value.splice(idx, 1);
    else selectedIds.value.push(id);
}

async function fetchPage(nextPage: number) {
    if (loading.value) return;
    loading.value = true;
    const params = new URLSearchParams();
    params.set('page', String(nextPage));
    params.set('sort', sort.value);
    for (const id of selectedIds.value) params.append('category_ids[]', String(id));
    try {
        const res = await fetch(`/blog/api/posts?${params.toString()}`);
        const json = await res.json();
        items.value.push(...(json.data ?? []));
        page.value = json.current_page ?? nextPage;
        lastPage.value = json.last_page ?? json.meta?.last_page ?? page.value;
    } finally {
        loading.value = false;
    }
}

function resetAndLoad() {
    items.value = [];
    page.value = 0;
    lastPage.value = 1;
    fetchPage(1);
}

let observer: IntersectionObserver | null = null;
const sentinel = ref<HTMLElement | null>(null);

onMounted(() => {
    observer = new IntersectionObserver(
        (entries) => {
            for (const e of entries) {
                if (e.isIntersecting && page.value < lastPage.value) {
                    fetchPage(page.value + 1);
                }
            }
        },
        { rootMargin: '200px' },
    );
    if (sentinel.value) observer.observe(sentinel.value);
});

watch([sort, selectedIds], () => {
    resetAndLoad();
});
</script>

<template>
    <BlogLayout>
        <div class="mx-auto max-w-7xl px-4 py-8 md:px-6 lg:px-8">
            <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Browse categories</h1>
                    <p class="text-sm text-zinc-500">Select one or more categories to filter posts below.</p>
                </div>
                <div class="flex items-center gap-2">
                    <label class="text-sm text-zinc-600">Sort</label>
                    <select v-model="sort" class="rounded border px-2 py-1">
                        <option value="newest">Newest</option>
                        <option value="oldest">Oldest</option>
                        <option value="most_read">Most read</option>
                        <option value="title_az">Title A–Z</option>
                        <option value="title_za">Title Z–A</option>
                    </select>
                </div>
            </div>

            <div class="grid gap-6 md:grid-cols-[280px_1fr]">
                <!-- Categories panel -->
                <aside class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                    <input v-model="categoryFilter" type="text" placeholder="Filter categories..." class="mb-3 w-full rounded border px-3 py-2" />
                    <div class="max-h-[400px] space-y-1 overflow-auto pr-2">
                        <label
                            v-for="c in visibleCategories"
                            :key="c.id"
                            class="flex cursor-pointer items-center gap-2 rounded px-2 py-1 hover:bg-zinc-50 dark:hover:bg-zinc-900"
                        >
                            <input type="checkbox" :value="c.id" :checked="selectedIds.includes(c.id)" @change="toggleCategory(c.id)" />
                            <span class="truncate">{{ c.name }}</span>
                            <Link :href="route('blog.category', c.slug)" class="ml-auto text-xs text-zinc-500 hover:underline">view</Link>
                        </label>
                    </div>
                </aside>

                <!-- Posts feed -->
                <section class="space-y-4">
                    <article
                        v-for="p in items"
                        :key="p.id"
                        class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950"
                    >
                        <h2 class="font-semibold">
                            <Link :href="route('blog.post', p.slug)" class="hover:underline">{{ p.title }}</Link>
                        </h2>
                        <p v-if="p.excerpt" class="mt-1 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-300">{{ p.excerpt }}</p>
                    </article>

                    <div ref="sentinel" class="h-8"></div>
                    <div v-if="loading" class="text-center text-sm text-zinc-500">Loading...</div>
                    <div v-else-if="!items.length" class="text-sm text-zinc-500">No posts found.</div>
                </section>
            </div>
        </div>
    </BlogLayout>
</template>
