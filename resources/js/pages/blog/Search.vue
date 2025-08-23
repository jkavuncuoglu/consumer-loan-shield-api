<script setup lang="ts">
import BlogLayout from '@/layouts/BlogLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { onMounted, ref, watch } from 'vue';

interface Post {
    id: number;
    title: string;
    slug: string;
    excerpt?: string | null;
    published_at?: string | null;
}

const props = defineProps<{
    q: string;
    posts: any;
    sort?: string;
}>();

const query = ref(props.q || '');
const sort = ref(props.sort || 'newest');

const items = ref<Post[]>([...(props.posts?.data ?? [])]);
const page = ref<number>(props.posts?.current_page ?? 1);
const lastPage = ref<number>(props.posts?.last_page ?? 1);
const loading = ref(false);
const sentinel = ref<HTMLElement | null>(null);

async function fetchPage(nextPage: number) {
    if (loading.value) return;
    loading.value = true;
    const params = new URLSearchParams();
    params.set('page', String(nextPage));
    params.set('sort', sort.value);
    if (query.value) params.set('q', query.value);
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

watch([sort], () => resetAndLoad());

function submitSearch() {
    router.visit(route('blog.search'), { data: { q: query.value, sort: sort.value }, only: ['posts', 'q', 'sort'], preserveState: true });
    // Also reset and load to ensure feed matches new query
    resetAndLoad();
}
</script>

<template>
    <BlogLayout>
        <div class="mx-auto max-w-4xl space-y-6 p-6">
            <div class="flex items-end justify-between gap-4">
                <div class="flex-1">
                    <label class="mb-1 block text-sm text-zinc-600">Search</label>
                    <input
                        v-model="query"
                        @keyup.enter="submitSearch"
                        type="text"
                        placeholder="Search posts..."
                        class="w-full rounded border px-3 py-2"
                    />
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
                    <button @click="submitSearch" class="rounded bg-zinc-900 px-3 py-2 text-white">Search</button>
                </div>
            </div>

            <div class="grid gap-4">
                <article v-for="p in items" :key="p.id" class="rounded border p-4">
                    <h2 class="text-lg font-semibold">
                        <Link :href="route('blog.post', p.slug)">{{ p.title }}</Link>
                    </h2>
                    <p v-if="p.excerpt" class="mt-1 text-sm text-muted-foreground">{{ p.excerpt }}</p>
                </article>
            </div>

            <div ref="sentinel" class="h-8"></div>
            <div v-if="loading" class="text-center text-sm text-muted-foreground">Loading...</div>
            <div v-else-if="!items.length" class="text-sm text-muted-foreground">No results found.</div>
        </div>
    </BlogLayout>
</template>
