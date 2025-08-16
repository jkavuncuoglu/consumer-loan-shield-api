<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import BlogLayout from '@/layouts/BlogLayout.vue';

interface Post {
  id: number;
  title: string;
  slug: string;
  excerpt?: string | null;
  published_at?: string | null;
}

const props = defineProps<{ posts: { data: Post[] } }>();

const items = computed<Post[]>(() => props.posts?.data ?? []);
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
</script>

<template>
  <BlogLayout>
    <div class="mx-auto max-w-7xl px-4 py-8 md:px-6 lg:px-8">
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
                class="h-full w-full bg-gradient-to-br from-blue-200 via-purple-200 to-pink-200 transition group-hover:scale-105 dark:from-zinc-800 dark:via-zinc-700 dark:to-zinc-800"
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
        <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-50">Latest</h2>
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
    </div>
  </BlogLayout>
</template>
