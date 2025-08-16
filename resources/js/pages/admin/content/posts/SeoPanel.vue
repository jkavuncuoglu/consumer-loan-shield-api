<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
  form: any;
}>();

const schemaValid = computed<boolean>(() => {
  const v = props.form.schema_json;
  if (!v) return true;
  try {
    JSON.parse(v);
    return true;
  } catch {
    return false;
  }
});
</script>

<template>
  <div class="space-y-4">
    <!-- SEO Basics -->
    <section class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
      <h2 class="mb-2 text-sm font-semibold text-zinc-700 dark:text-zinc-300">SEO Basics</h2>
      <div class="grid gap-3 md:grid-cols-1">
        <div class="flex flex-col gap-2">
          <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Canonical URL</label>
          <input
            v-model="form.canonical_url"
            type="url"
            placeholder="https://example.com/your-post"
            class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
          />
          <p class="text-xs text-zinc-500 dark:text-zinc-400">Preferred URL for search engines.</p>
        </div>

        <div class="flex flex-col gap-2">
          <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Meta Description</label>
          <textarea
            v-model="form.meta_description"
            rows="3"
            maxlength="160"
            placeholder="Up to ~160 characters describing this post."
            class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
          />
          <div class="flex justify-between text-xs text-zinc-500 dark:text-zinc-400">
            <span>Shown in search snippets.</span>
            <span>{{ (form.meta_description || '').length }}/160</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Open Graph -->
    <section class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
      <h3 class="mb-2 text-sm font-semibold text-zinc-700 dark:text-zinc-300">Open Graph</h3>
      <div class="gap-3">
        <div class="flex flex-col gap-2">
          <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">OG Title</label>
          <input
            v-model="form.og_title"
            type="text"
            class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
            placeholder="Default: Post title"
          />
        </div>
        <div class="flex flex-col gap-2">
          <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">OG Description</label>
          <input
            v-model="form.og_description"
            type="text"
            class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
            placeholder="Default: Post excerpt"
          />
        </div>
        <div class="flex flex-col gap-2 md:col-span-3">
          <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">OG Image URL</label>
          <input
            v-model="form.og_image"
            type="url"
            class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
            placeholder="https://..."
          />
          <p class="text-xs text-zinc-500 dark:text-zinc-400">Recommended 1200×630 (or similar aspect) for large previews.</p>
        </div>
      </div>
    </section>

    <!-- Twitter -->
    <section class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
      <h3 class="mb-2 text-sm font-semibold text-zinc-700 dark:text-zinc-300">Twitter</h3>
      <div class="gap-3">
        <div class="flex flex-col gap-2">
          <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Card Type</label>
          <select
            v-model="form.twitter_card"
            class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
          >
            <option value="summary_large_image">summary_large_image</option>
            <option value="summary">summary</option>
            <option value="player">player</option>
            <option value="app">app</option>
          </select>
        </div>
        <div class="flex flex-col gap-2">
          <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Twitter Title</label>
          <input
            v-model="form.twitter_title"
            type="text"
            class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
            placeholder="Default: Post title"
          />
        </div>
        <div class="flex flex-col gap-2">
          <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Twitter Description</label>
          <input
            v-model="form.twitter_description"
            type="text"
            class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
            placeholder="Default: Post excerpt"
          />
        </div>
        <div class="flex flex-col gap-2">
          <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Twitter Image URL</label>
          <input
            v-model="form.twitter_image"
            type="url"
            class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
            placeholder="https://..."
          />
        </div>
      </div>
    </section>

    <!-- Schema -->
    <section class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
      <div class="mb-2 flex items-center justify-between">
        <h3 class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">Schema (JSON‑LD)</h3>
        <label class="flex items-center gap-2 text-xs text-zinc-600 dark:text-zinc-400">
          <input
            type="checkbox"
            v-model="form.auto_schema"
            class="h-4 w-4 rounded border-zinc-300 text-zinc-800 focus:ring-zinc-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
          />
          Auto‑generate
        </label>
      </div>

      <p v-if="form.auto_schema" class="text-xs text-zinc-600 dark:text-zinc-400">
        A BlogPosting schema will be generated automatically using the post title, excerpt, canonical URL, and publish dates.
        Disable to provide a custom JSON‑LD payload.
      </p>

      <div v-else class="space-y-2">
        <textarea
          v-model="form.schema_json"
          rows="6"
          class="w-full rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-500/30 focus:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
          placeholder='{"@context":"https://schema.org","@type":"BlogPosting",...}'
        />
        <div class="text-xs" :class="schemaValid ? 'text-green-600' : 'text-red-600'">
          {{ schemaValid ? 'Valid JSON' : 'Invalid JSON' }}
        </div>
        <p class="text-xs text-zinc-500 dark:text-zinc-400">
          Paste valid JSON‑LD. This will be embedded as a script[type="application/ld+json"].
        </p>
      </div>
    </section>
  </div>
</template>
