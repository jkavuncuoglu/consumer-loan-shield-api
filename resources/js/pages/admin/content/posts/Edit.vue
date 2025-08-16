<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ref, onMounted, onBeforeUnmount, watch, computed } from 'vue';
import EasyMDE from 'easymde';
import 'easymde/dist/easymde.min.css';
import MarkdownIt from 'markdown-it';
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

// Tabs: 'markdown' editor or 'visual' preview
const editorMode = ref<'markdown' | 'visual'>('markdown');

// Markdown editor setup
const md = new MarkdownIt({
  html: false,
  linkify: true,
  breaks: true,
});
const mdTextAreaRef = ref<HTMLTextAreaElement | null>(null);
let easyMde: EasyMDE | null = null;

onMounted(() => {
  if (mdTextAreaRef.value) {
    easyMde = new EasyMDE({
      element: mdTextAreaRef.value,
      initialValue: form.content || '',
      autoDownloadFontAwesome: false,
      status: false,
      placeholder: 'Write your story in Markdown...',
      spellChecker: false,
      toolbar: [
        'bold','italic','heading','|',
        'quote','unordered-list','ordered-list','|',
        'link','image','table','|',
        'horizontal-rule','preview','guide','undo','redo'
      ],
    });

    easyMde.codemirror.on('change', () => {
      form.content = easyMde?.value() ?? '';
    });
  }
});

watch(
  () => form.content,
  (val) => {
    if (easyMde && typeof val === 'string' && easyMde.value() !== val) {
      easyMde.value(val);
    }
  }
);

onBeforeUnmount(() => {
  if (easyMde) {
    // No explicit destroy API; remove listeners by letting component unmount
    easyMde = null;
  }
});

const previewHtml = computed(() => md.render(form.content || ''));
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
            class="rounded border border-zinc-300 bg-white px-3 py-1.5 text-sm text-zinc-800 shadow-sm hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
          >
            {{ sidebarOpen ? 'Focus mode' : 'Show sidebar' }}
          </button>
          <Link
            :href="route('admin.content.posts.index')"
            class="inline-flex items-center rounded bg-red-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500/30 dark:bg-red-600 dark:hover:bg-red-500"
          >
            Cancel
          </Link>
          <button
            type="submit"
            form="postEditForm"
            :disabled="form.processing"
            class="rounded bg-primary px-3 py-1.5 text-sm text-white"
          >
            {{ form.processing ? 'Saving...' : 'Save' }}
          </button>
        </div>
      </div>

      <!-- Form -->
      <form
        id="postEditForm"
        :class="['grid grid-cols-1 gap-6', sidebarOpen ? 'md:grid-cols-10' : 'md:grid-cols-1']"
        @submit.prevent="
          props.post ? form.put(route('admin.content.posts.update', props.post.id)) : form.post(route('admin.content.posts.store'))
        "
      >
        <!-- Left: Title & Content (70%) -->
        <div :class="[sidebarOpen ? 'md:col-span-7' : 'md:col-span-10']">
          <div class="space-y-4">
            <input
              v-model="form.title"
              type="text"
              placeholder="Title"
              class="w-full rounded-md border border-zinc-300 bg-white p-3 text-lg font-semibold text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
            />

            <!-- Editor tabs -->
            <div class="flex items-center gap-2 border-b border-zinc-200 pb-2 dark:border-zinc-800">
              <button
                type="button"
                :class="[
                  'rounded-md px-3 py-1.5 text-sm',
                  editorMode === 'markdown'
                    ? 'bg-zinc-200 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-100'
                    : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100'
                ]"
                @click="editorMode = 'markdown'"
              >
                Markdown
              </button>
              <button
                type="button"
                :class="[
                  'rounded-md px-3 py-1.5 text-sm',
                  editorMode === 'visual'
                    ? 'bg-zinc-200 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-100'
                    : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100'
                ]"
                @click="editorMode = 'visual'"
              >
                Visual
              </button>
            </div>

            <!-- Markdown editor -->
            <textarea
              v-show="editorMode === 'markdown'"
              ref="mdTextAreaRef"
              :class="[
                'w-full rounded-md border border-zinc-300 bg-white p-0 text-zinc-900 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100',
                sidebarOpen ? 'min-h-[48vh]' : 'min-h-[75vh]'
              ]"
            />

            <!-- Visual preview -->
            <div
              v-show="editorMode === 'visual'"
              :class="[
                'blog-content w-full rounded-md border border-zinc-300 bg-white p-4 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100',
                sidebarOpen ? 'min-h-[48vh]' : 'min-h-[75vh]'
              ]"
              v-html="previewHtml"
            />

          </div>
        </div>

        <!-- Right: Sidebar (30%) -->
        <aside
          v-show="sidebarOpen"
          class="md:col-span-3 md:sticky md:top-4 space-y-4"
        >
          <!-- Sticky panel header with Save -->
          <div class="rounded-lg border border-zinc-200 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-950">
            <div class="flex items-center justify-start">
              <span class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Post settings</span>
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

<style scoped>
/* Dark mode tweaks for MediumEditor toolbar */
:global(html.dark) .medium-editor-toolbar,
:global(html.dark) .medium-editor-toolbar-form,
:global(html.dark) .medium-editor-toolbar-actions {
  background-color: #09090b; /* zinc-950 */
  border-color: #3f3f46; /* zinc-700 */
}
:global(html.dark) .medium-editor-toolbar li button {
  color: #e4e4e7; /* zinc-200 */
}
:global(html.dark) .medium-editor-toolbar li .medium-editor-button-active {
  background-color: #27272a; /* zinc-800 */
}
:global(html.dark) .medium-editor-placeholder:after {
  color: #a1a1aa; /* zinc-400 */
}

/* Blog content typography — limited to .blog-content only */
:global(.blog-content) {
  line-height: 1.75;
}
:global(.blog-content h1) {
  margin: 1.5rem 0 0.75rem;
  font-weight: 800;
  font-size: 2.25rem; /* ~text-4xl */
  line-height: 1.2;
}
:global(.blog-content h2) {
  margin: 1.25rem 0 0.5rem;
  font-weight: 700;
  font-size: 1.875rem; /* ~text-3xl */
  line-height: 1.25;
}
:global(.blog-content h3) {
  margin: 1rem 0 0.5rem;
  font-weight: 700;
  font-size: 1.375rem; /* ~text-xl+ */
  line-height: 1.3;
}
:global(.blog-content p) {
  margin: 0.9rem 0;
}
:global(.blog-content a) {
  color: #2563eb; /* blue-600 */
  text-decoration: underline;
}
:global(html.dark) .blog-content a {
  color: #60a5fa; /* blue-400 */
}
:global(.blog-content ul),
:global(.blog-content ol) {
  margin: 0.75rem 0 0.75rem 1.25rem;
}
:global(.blog-content ul) {
  list-style: disc;
}
:global(.blog-content ol) {
  list-style: decimal;
}
:global(.blog-content blockquote) {
  margin: 1rem 0;
  padding: 0.5rem 1rem;
  border-left: 4px solid #e4e4e7; /* zinc-200 */
  color: #3f3f46; /* zinc-700 */
  background: #fafafa; /* zinc-50 */
  border-radius: 6px;
}
:global(html.dark) .blog-content blockquote {
  border-left-color: #3f3f46; /* zinc-700 */
  color: #d4d4d8; /* zinc-300 */
  background: #0b0b0c; /* near zinc-950 */
}
:global(.blog-content img) {
  border-radius: 0.75rem;
  box-shadow: 0 8px 24px rgba(0,0,0,.08);
  max-width: 100%;
  height: auto;
}
:global(html.dark) .blog-content img {
  box-shadow: 0 8px 24px rgba(0,0,0,.45);
}
:global(.blog-content code) {
  background: #f4f4f5; /* zinc-100 */
  padding: 0.125rem 0.375rem;
  border-radius: 0.375rem;
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;
}
:global(html.dark) .blog-content code {
  background: #27272a; /* zinc-800 */
}
:global(.blog-content pre) {
  background: #0a0a0a;
  color: #e5e7eb;
  padding: 1rem;
  border-radius: 0.5rem;
  overflow: auto;
}
</style>
