<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ref, computed, onMounted, watch } from 'vue';
import BlogLayout from '@/layouts/BlogLayout.vue';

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
    data: { q: query.value, sort: sort.value },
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

let observer: IntersectionObserver | null = null;

onMounted(() => {
  observer = new IntersectionObserver(entries => {
    for (const e of entries) {
      if (e.isIntersecting && page.value < lastPage.value) {
        fetchPage(page.value + 1);
      }
    }
  }, { rootMargin: '200px' });
  if (sentinel.value) observer.observe(sentinel.value);
});

watch(() => props.posts, (np) => {
  if (np) resetListWithInitial(np);
});
watch(() => props.facets, (nf) => {
  if (nf) {
    categories.value = nf.categories ?? [];
    tags.value = nf.tags ?? [];
    initExpanded(categories.value);
  }
});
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
            <article
              v-if="hero"
              class="relative col-span-1 overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm md:col-span-2 dark:border-zinc-800 dark:bg-zinc-950"
            >
              <Link :href="hrefFor(hero)" class="group block h-full">
                <div class="aspect-[16/9] w-full overflow-hidden">
                  <div
                    class="h-full w-full bg-gradient-to-br from-emerald-200 via-purple-200 to-pink-200 transition group-hover:scale-105 dark:from-zinc-800 dark:via-zinc-700 dark:to-zinc-800"
                  />
                </div>
                <div class="p-6 sm:p-8">
                  <h2
                    class="text-2xl font-bold leading-snug tracking-tight text-zinc-900 group-hover:underline dark:text-zinc-50"
                  >
                    {{ hero.title }}
                  </h2>
                  <p
                    v-if="hero.excerpt"
                    class="mt-2 line-clamp-3 text-zinc-600 dark:text-zinc-300"
                  >
                    {{ hero.excerpt }}
                  </p>
                  <div class="mt-3 text-xs text-zinc-500 dark:text-zinc-400">
                    {{ dateStr(hero) }}
                  </div>
                </div>
              </Link>
            </article>

            <!-- Right rail: top stories -->
            <div class="flex flex-col gap-6">
              <article
                v-for="p in topList"
                :key="p.id"
                class="flex gap-4 rounded-xl border border-zinc-200 bg-white p-4 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950 dark:hover:bg-zinc-900"
              >
                <div class="hidden h-20 w-32 flex-none rounded-md bg-zinc-200 dark:bg-zinc-800 md:block" />
                <div class="min-w-0">
                  <h3 class="font-semibold text-zinc-900 dark:text-zinc-50">
                    <Link :href="hrefFor(p)" class="hover:underline">
                      {{ p.title }}
                    </Link>
                  </h3>
                  <p v-if="p.excerpt" class="mt-1 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-300">
                    {{ p.excerpt }}
                  </p>
                  <div class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                    {{ dateStr(p) }}
                  </div>
                </div>
              </article>
            </div>
          </section>

          <!-- Subscribe banner -->
          <section
            class="my-12 rounded-2xl border border-yellow-300/50 bg-yellow-300/90 p-8 text-center text-zinc-900 dark:border-yellow-400/60 dark:bg-yellow-300"
          >
            <h3 class="text-xl font-semibold">Get the best of our blog delivered to you daily.</h3>
            <p class="mt-1 text-sm">No spam. Just top stories and updates.</p>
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
              <article
                v-for="p in writers"
                :key="p.id"
                class="rounded-xl border border-zinc-200 bg-white p-4 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950 dark:hover:bg-zinc-900"
              >
                <div class="aspect-[4/3] w-full rounded-md bg-zinc-200 dark:bg-zinc-800" />
                <h3 class="mt-3 font-semibold leading-tight text-zinc-900 dark:text-zinc-50">
                  <Link :href="hrefFor(p)" class="hover:underline">{{ p.title }}</Link>
                </h3>
                <p v-if="p.excerpt" class="mt-1 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-300">
                  {{ p.excerpt }}
                </p>
              </article>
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
            <div
              class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950"
            >
              <article
                v-for="p in latest"
                :key="p.id"
                class="grid gap-4 p-6 md:grid-cols-[1fr_200px] md:items-center border-b last:border-b-0 border-zinc-200 dark:border-zinc-800"
              >
                <div>
                  <h3 class="font-semibold text-zinc-900 dark:text-zinc-50">
                    <Link :href="hrefFor(p)" class="hover:underline">{{ p.title }}</Link>
                  </h3>
                  <p v-if="p.excerpt" class="mt-1 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-300">
                    {{ p.excerpt }}
                  </p>
                  <div class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                    {{ dateStr(p) }}
                  </div>
                </div>
                <div class="aspect-[4/3] w-full rounded-md bg-zinc-200 dark:bg-zinc-800"></div>
              </article>
            </div>
          </section>

          <!-- Infinite scroll sentinel and statuses for Latest -->
          <div ref="sentinel" class="h-8"></div>
          <div v-if="loading" class="text-center text-sm text-zinc-500">Loading...</div>
          <div v-else-if="!items.length" class="text-sm text-zinc-500">No posts found.</div>
        </section>

        <!-- Right sidebar -->
        <aside class="space-y-6">
          <!-- Search card -->
          <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
            <div class="mb-2 text-sm font-medium">Search</div>
            <div class="flex items-center gap-2">
              <input v-model="query" @keyup.enter="submitSearch" type="text" placeholder="Search posts..." class="w-full rounded border px-3 py-2" />
              <button @click="submitSearch" class="rounded bg-zinc-900 px-3 py-2 text-white">Search</button>
              <button v-if="query" @click="resetSearch" title="Clear" class="rounded border px-2 py-2 text-zinc-600">×</button>
            </div>
          </div>

          <!-- Categories card -->
          <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
            <div class="mb-2 text-sm font-medium">Categories</div>
            <div class="max-h-[420px] overflow-auto pr-1">
              <div v-for="row in flatCategories" :key="row.node.id" class="flex items-center gap-2 py-1">
                <button
                  v-if="(row.node.children?.length ?? 0) > 0"
                  @click="toggleExpand(row.node.id)"
                  class="flex h-6 w-6 items-center justify-center rounded border text-xs"
                  :title="expanded.has(row.node.id) ? 'Collapse' : 'Expand'"
                >{{ expanded.has(row.node.id) ? '-' : '+' }}</button>
                <span v-else class="h-6 w-6"></span>
                <span :style="{ paddingLeft: `${row.depth * 12}px` }" class="truncate">{{ row.node.name }}</span>
                <span class="ml-auto text-xs text-zinc-500">{{ row.node.total_count }}</span>
              </div>
            </div>
          </div>

          <!-- Tags card -->
          <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
            <div class="mb-2 text-sm font-medium">Tags</div>
            <div class="flex flex-wrap gap-2">
              <span v-for="t in tags" :key="t.id" class="rounded-full border border-zinc-200 px-3 py-1 text-xs dark:border-zinc-800">
                #{{ t.name }} <span class="text-zinc-500">({{ t.posts_count }})</span>
              </span>
            </div>
          </div>
        </aside>
      </div>
    </div>
  </BlogLayout>
</template>
