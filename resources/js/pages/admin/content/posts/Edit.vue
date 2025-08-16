<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import SeoPanel from './SeoPanel.vue';

const props = defineProps<{
    post: any | null;
    statuses: string[];
    categories: { id: number; name: string }[];
    tags: { id: number; name: string }[];
}>();

const form = useForm({
    title: props.post?.title ?? '',
    slug: props.post?.slug ?? '',
    excerpt: props.post?.excerpt ?? '',
    content: props.post?.content ?? '',
    status: props.post?.status ?? props.statuses[0],
    category_id: props.post?.category_id ?? null,
    tags: (props.post?.tags ?? []).map((t: any) => t.id),
    scheduled_at: props.post?.scheduled_at ?? null,
    published_at: props.post?.published_at ?? null,

    // SEO fields
    canonical_url: props.post?.canonical_url ?? '',
    meta_description: props.post?.meta_description ?? (props.post?.excerpt ?? ''),
    og_title: props.post?.og_title ?? (props.post?.title ?? ''),
    og_description: props.post?.og_description ?? (props.post?.excerpt ?? ''),
    og_image: props.post?.og_image ?? '',
    twitter_card: props.post?.twitter_card ?? 'summary_large_image',
    twitter_title: props.post?.twitter_title ?? (props.post?.title ?? ''),
    twitter_description: props.post?.twitter_description ?? (props.post?.excerpt ?? ''),
    twitter_image: props.post?.twitter_image ?? '',

    // Schema handling
    auto_schema: props.post?.auto_schema ?? true,
    schema_json: props.post?.schema_json ?? '',
});

const sidebarOpen = ref(true);
function toggleSidebar() {
  sidebarOpen.value = !sidebarOpen.value;
}
</script>

<template>
  <AdminLayout title="Edit Post">
    <div class="space-y-4 p-6 text-zinc-900 dark:text-zinc-100">
      <!-- Header -->
      <div class="flex items-center justify-between gap-3">
        <h1 class="text-xl font-semibold">{{ props.post ? 'Edit Post' : 'New Post' }}</h1>
        <div class="flex items-center gap-2">
          <button
            type="button"
            @click="toggleSidebar"
            class="rounded-md border border-zinc-300 bg-white px-3 py-1.5 text-sm text-zinc-800 shadow-sm hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
          >
            {{ sidebarOpen ? 'Focus mode' : 'Show sidebar' }}
          </button>
          <Link :href="route('admin.content.posts.index')" class="text-sm underline">Back</Link>
        </div>
      </div>

      <!-- Form -->
      <form
        class="grid grid-cols-1 gap-6 md:grid-cols-10"
        @submit.prevent="
          props.post ? form.put(route('admin.content.posts.update', props.post.id)) : form.post(route('admin.content.posts.store'))
        "
      >
        <!-- Left: Title & Content (70%) -->
        <div class="md:col-span-7">
          <div class="space-y-4">
            <input
              v-model="form.title"
              type="text"
              placeholder="Title"
              class="w-full rounded-md border border-zinc-300 bg-white p-3 text-lg font-semibold text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
            />

            <textarea
              v-model="form.content"
              placeholder="Write your story..."
              class="min-h-[48vh] w-full rounded-md border border-zinc-300 bg-white p-4 text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
            ></textarea>

            <!-- When sidebar hidden, surface a Submit button here -->
            <div v-if="!sidebarOpen" class="flex justify-end">
              <button type="submit" :disabled="form.processing" class="rounded bg-primary px-4 py-2 text-white">
                {{ form.processing ? 'Saving...' : 'Save' }}
              </button>
            </div>
          </div>
        </div>

        <!-- Right: Sidebar (30%) -->
        <aside
          v-show="sidebarOpen"
          class="md:col-span-3 md:sticky md:top-4 space-y-4"
        >
          <!-- Sticky panel header with Save -->
          <div class="rounded-lg border border-zinc-200 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-950">
            <div class="flex items-center justify-between">
              <span class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Post settings</span>
              <button type="submit" :disabled="form.processing" class="rounded bg-primary px-3 py-1.5 text-sm text-white">
                {{ form.processing ? 'Saving...' : 'Save' }}
              </button>
            </div>
          </div>

          <!-- Slug -->
          <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
            <label class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-200">Slug</label>
            <input
              v-model="form.slug"
              type="text"
              placeholder="Slug (optional)"
              class="w-full rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
            />
          </div>

          <!-- Excerpt -->
          <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
            <label class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-200">Excerpt</label>
            <textarea
              v-model="form.excerpt"
              placeholder="Short summary shown in lists and previews"
              class="w-full rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
            ></textarea>
          </div>

          <!-- Status / Category / Tags -->
          <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
            <div class="grid gap-3">
              <div>
                <label class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-200">Status</label>
                <select
                  v-model="form.status"
                  class="w-full rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                >
                  <option v-for="s in props.statuses" :key="s" :value="s">{{ s }}</option>
                </select>
              </div>

              <div>
                <label class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-200">Category</label>
                <select
                  v-model="form.category_id"
                  class="w-full rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                >
                  <option :value="null">No category</option>
                  <option v-for="c in props.categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
              </div>

              <div>
                <label class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-200">Tags</label>
                <select
                  v-model="form.tags"
                  multiple
                  class="w-full rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                >
                  <option v-for="t in props.tags" :key="t.id" :value="t.id">{{ t.name }}</option>
                </select>
              </div>
            </div>
          </div>

          <!-- Scheduling -->
          <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
            <div class="grid grid-cols-1 gap-3">
              <div>
                <label class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-200">Schedule at</label>
                <input
                  v-model="form.scheduled_at"
                  type="datetime-local"
                  class="w-full rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                />
              </div>
              <div>
                <label class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-200">Published at</label>
                <input
                  v-model="form.published_at"
                  type="datetime-local"
                  class="w-full rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                />
              </div>
            </div>
          </div>

          <!-- SEO -->
          <SeoPanel :form="form" />
        </aside>
      </form>

      <!-- Floating open button when hidden (small helper) -->
      <button
        v-if="!sidebarOpen"
        type="button"
        @click="toggleSidebar"
        class="fixed bottom-4 right-4 rounded-full border border-zinc-300 bg-white px-4 py-2 text-sm text-zinc-800 shadow-md hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
      >
        Show sidebar
      </button>
    </div>
  </AdminLayout>
</template>
