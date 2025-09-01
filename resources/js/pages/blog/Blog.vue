<script setup lang="ts">
import HeroCard from '@/components/blog/HeroCard.vue';
import LatestListItem from '@/components/blog/LatestListItem.vue';
import RightSidebar from '@/components/blog/RightSidebar.vue';
import TopStoryItem from '@/components/blog/TopStoryItem.vue';
import WriterCard from '@/components/blog/WriterCard.vue';
import BlogLayout from '@/layouts/BlogLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';

interface Post {
    id: number;
    title: string;
    slug: string;
    excerpt?: string | null;
    published_at?: string | null;
}

interface CategoryNode {
    id: number;
    name: string;
    slug: string;
    parent_id?: number | null;
    count: number;
    total_count: number;
    children?: CategoryNode[];
}

interface TagView {
    id: number;
    name: string;
    slug: string;
    posts_count: number;
}

const props = defineProps<{
    posts: any;
    q?: string;
    sort?: string;
    facets?: { categories: CategoryNode[]; tags: TagView[] };
}>();

const query = ref<string>(props.q || '');
const sort = ref<string>(props.sort || 'newest');
const categories = ref<CategoryNode[]>(props.facets?.categories ?? []);
const tags = ref<TagView[]>(props.facets?.tags ?? []);

// Infinite list state
const items = ref<Post[]>([...(props.posts?.data ?? [])]);
const page = ref<number>(props.posts?.current_page ?? 1);
const lastPage = ref<number>(props.posts?.last_page ?? 1);
const loading = ref(false);
const sentinel = ref<HTMLElement | null>(null);
const selectedCategory = ref<string | null>(null);

// Expanded state for hierarchical categories
const expanded = ref<Set<number>>(new Set<number>());
function initExpanded(nodes: CategoryNode[]) {
    expanded.value = new Set<number>();
    for (const n of nodes) {
        // expand top-level by default
        expanded.value.add(n.id);
    }
}
initExpanded(categories.value);

function toggleExpand(id: number) {
    if (expanded.value.has(id)) expanded.value.delete(id);
    else expanded.value.add(id);
}

function flatten(nodes: CategoryNode[], out: { node: CategoryNode; depth: number }[] = [], depth = 0) {
    for (const n of nodes) {
        out.push({ node: n, depth });
        const hasChildren = (n.children?.length ?? 0) > 0;
        if (hasChildren && expanded.value.has(n.id)) {
            flatten(n.children!, out, depth + 1);
        }
    }
    return out;
}

const flatCategories = computed(() => flatten(categories.value));

// Hero layout slices based on loaded items
const hero = computed<Post | null>(() => items.value[0] ?? null);
const topList = computed<Post[]>(() => items.value.slice(1, 4));
const writers = computed<Post[]>(() => items.value.slice(4, 8));
const latest = computed<Post[]>(() => items.value.slice(8));

function hrefFor(p: Post) {
    return route('blog.post', p.slug);
}
function dateStr(p: Post) {
    return p.published_at ? new Date(p.published_at).toLocaleDateString() : '';
}

async function fetchPage(nextPage: number) {
    if (loading.value) return;
    loading.value = true;
    const params = new URLSearchParams();
    params.set('page', String(nextPage));
    params.set('sort', sort.value);
    if (query.value) params.set('q', query.value);
    if (selectedCategory.value) params.set('category', selectedCategory.value);
    try {
        const res = await fetch(`/blog/api/posts?${params.toString()}`);
        const json = await res.json();
        const data = json?.data ?? json?.posts?.data ?? [];
        const currentPage = json?.current_page ?? json?.posts?.current_page ?? nextPage;
        const lp = json?.last_page ?? json?.posts?.last_page ?? json?.meta?.last_page ?? currentPage;
        items.value.push(...data);
        page.value = currentPage;
        lastPage.value = lp;
    } finally {
        loading.value = false;
    }
}

function resetListWithInitial(newPosts: any) {
    items.value = [...(newPosts?.data ?? [])];
    page.value = newPosts?.current_page ?? 1;
    lastPage.value = newPosts?.last_page ?? newPosts?.meta?.last_page ?? 1;
}

function submitSearch() {
    router.visit(route('blog.index'), {
        data: { q: query.value, sort: sort.value, category: selectedCategory.value },
        only: ['posts', 'q', 'sort', 'facets'],
        preserveState: true,
        onSuccess: (pageData: any) => {
            // Inertia updated props; sync local state here using the new props from server
            const pageProps: any = (pageData as any)?.props ?? {};
            resetListWithInitial(pageProps.posts ?? props.posts);
            categories.value = pageProps.facets?.categories ?? categories.value;
            tags.value = pageProps.facets?.tags ?? tags.value;
            initExpanded(categories.value);
        },
    });
}

function resetSearch() {
    if (!query.value) return;
    query.value = '';
    submitSearch();
}

function onFilterCategory(slug: string) {
    selectedCategory.value = slug;
    // Reset to first page and fetch via Inertia to update lists/facets
    submitSearch();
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

watch(
    () => props.posts,
    (np) => {
        if (np) resetListWithInitial(np);
    },
);
watch(
    () => props.facets,
    (nf) => {
        if (nf) {
            categories.value = nf.categories ?? [];
            tags.value = nf.tags ?? [];
            initExpanded(categories.value);
        }
    },
);
watch(sort, () => submitSearch());
</script>

<template>
    <BlogLayout>
        <div class="mx-auto px-4 py-8 md:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-8 lg:grid-cols-[1fr_320px]">
                <!-- Main content with hero and sections -->
                <section class="space-y-8">
                    <!-- Latest stories / Hero -->
                    <section class="grid grid-cols-1 gap-8 md:grid-cols-3">
                        <!-- Hero card -->
                        <HeroCard v-if="hero" :post="hero" />

                        <!-- Right rail: top stories -->
                        <div class="flex flex-col gap-6">
                            <TopStoryItem v-for="p in topList" :key="p.id" :post="p" />
                        </div>
                    </section>

                    <!-- Subscribe banner -->
                    <section
                        class="my-12 rounded-2xl border border-b-emerald-700/50 bg-emerald-700 hover:bg-emerald-600/90 p-8 text-center text-zinc-900 dark:border-yellow-400/60 dark:bg-yellow-300"
                    >
                        <h3 class="text-xl font-semibold text-white">Get the best of our blog delivered to you daily.</h3>
                        <p class="mt-1 text-sm text-white">No spam. Just top stories and updates.</p>
                        <Link
                            href="/subscribe"
                            class="mt-4 inline-flex items-center justify-center rounded-full bg-zinc-900 px-5 py-2 text-sm font-medium text-white hover:bg-zinc-800"
                        >
                            Subscribe
                        </Link>
                    </section>

                    <!-- For writers -->
                    <section class="space-y-4">
                        <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-50">For writers</h2>
                        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-4">
                            <WriterCard v-for="p in writers" :key="p.id" :post="p" />
                        </div>
                    </section>

                    <!-- Latest list -->
                    <section class="mt-12 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-50">Latest</h2>
                            <div class="flex items-center gap-2 text-sm">
                                <label class="text-zinc-600">Sort</label>
                                <select v-model="sort" class="rounded border px-2 py-1">
                                    <option value="newest">Newest</option>
                                    <option value="oldest">Oldest</option>
                                    <option value="most_read">Most read</option>
                                    <option value="title_az">Title A–Z</option>
                                    <option value="title_za">Title Z–A</option>
                                </select>
                            </div>
                        </div>
                        <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950">
                            <LatestListItem v-for="p in latest" :key="p.id" :post="p" />
                        </div>
                    </section>

                    <!-- Infinite scroll sentinel and statuses for Latest -->
                    <div ref="sentinel" class="h-8"></div>
                    <div v-if="loading" class="text-center text-sm text-zinc-500">Loading...</div>
                    <div v-else-if="!items.length" class="text-sm text-zinc-500">No posts found.</div>
                </section>

                <RightSidebar
                    :query="query"
                    :flat-categories="flatCategories"
                    :expanded="expanded"
                    :tags="tags"
                    @submit-search="submitSearch"
                    @reset-search="resetSearch"
                    @filter-category="onFilterCategory"
                    @toggle-expand="toggleExpand"
                />
            </div>
        </div>
    </BlogLayout>
</template>
