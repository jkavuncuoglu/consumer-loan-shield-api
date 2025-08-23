<script setup lang="ts">
import BlogLayout from '@/layouts/BlogLayout.vue';
import { Link } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';

interface Post {
    id: number;
    title: string;
    slug: string;
    excerpt?: string | null;
    published_at?: string | null;
}

interface Category {
    id: number;
    name: string;
    slug: string;
}

const props = defineProps<{
    category: Category;
    posts: any;
    sort?: string;
}>();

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
    params.append('category_ids[]', String(props.category.id));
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
</script>

<template>
    <BlogLayout>
        <div class="mx-auto max-w-4xl space-y-6 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-bold">Category: {{ props.category.name }}</h1>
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
            <div v-else-if="!items.length" class="text-sm text-muted-foreground">No posts in this category yet.</div>
        </div>
    </BlogLayout>
</template>
