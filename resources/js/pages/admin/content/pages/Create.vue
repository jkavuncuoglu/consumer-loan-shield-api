<template>
  <AdminLayout>
    <div class="space-y-6 p-4">
      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-foreground">Create Page</h1>
          <p class="text-muted-foreground">Create a new page for your website</p>
        </div>
        <Link
          :href="route('admin.content.pages.index')"
          class="inline-flex items-center px-4 py-2 border border-border rounded-md hover:bg-accent transition-colors"
        >
          <Icon name="arrow-left" class="h-4 w-4 mr-2" />
          Back to Pages
        </Link>
      </div>

      <!-- Form -->
      <form @submit.prevent="submit" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <!-- Main Content -->
          <div class="lg:col-span-2 space-y-6">
            <!-- Title -->
            <div>
              <label for="title" class="block text-sm font-medium text-foreground mb-2">
                Title *
              </label>
              <input
                id="title"
                v-model="form.title"
                type="text"
                required
                class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                :class="{ 'border-red-500': errors.title }"
              />
              <p v-if="errors.title" class="mt-1 text-sm text-red-600">{{ errors.title }}</p>
            </div>

            <!-- Slug -->
            <div>
              <label for="slug" class="block text-sm font-medium text-foreground mb-2">
                Slug
              </label>
              <input
                id="slug"
                v-model="form.slug"
                type="text"
                class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                :class="{ 'border-red-500': errors.slug }"
              />
              <p class="mt-1 text-sm text-muted-foreground">Leave empty to auto-generate from title</p>
              <p v-if="errors.slug" class="mt-1 text-sm text-red-600">{{ errors.slug }}</p>
            </div>

            <!-- Content -->
            <div>
              <label for="content" class="block text-sm font-medium text-foreground mb-2">
                Content *
              </label>
              <textarea
                id="content"
                v-model="form.content"
                rows="15"
                required
                class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                :class="{ 'border-red-500': errors.content }"
              ></textarea>
              <p v-if="errors.content" class="mt-1 text-sm text-red-600">{{ errors.content }}</p>
            </div>

            <!-- Excerpt -->
            <div>
              <label for="excerpt" class="block text-sm font-medium text-foreground mb-2">
                Excerpt
              </label>
              <textarea
                id="excerpt"
                v-model="form.excerpt"
                rows="3"
                class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                :class="{ 'border-red-500': errors.excerpt }"
              ></textarea>
              <p class="mt-1 text-sm text-muted-foreground">Brief description for search results and social media</p>
              <p v-if="errors.excerpt" class="mt-1 text-sm text-red-600">{{ errors.excerpt }}</p>
            </div>
          </div>

          <!-- Sidebar -->
          <div class="space-y-6">
            <!-- Publish -->
            <div class="bg-card border border-border rounded-lg p-4">
              <h3 class="font-medium text-foreground mb-4">Publish</h3>
              <div class="space-y-4">
                <div>
                  <label for="status" class="block text-sm font-medium text-foreground mb-2">
                    Status
                  </label>
                  <select
                    id="status"
                    v-model="form.status"
                    class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                  >
                    <option value="draft">Draft</option>
                    <option value="published">Published</option>
                  </select>
                </div>

                <div>
                  <label class="flex items-center space-x-2">
                    <input
                      v-model="form.is_homepage"
                      type="checkbox"
                      class="rounded border-border text-primary focus:ring-primary"
                    />
                    <span class="text-sm text-foreground">Set as homepage</span>
                  </label>
                </div>

                <button
                  type="submit"
                  :disabled="processing"
                  class="w-full inline-flex justify-center items-center px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 disabled:opacity-50 transition-colors"
                >
                  <Icon v-if="processing" name="loader" class="h-4 w-4 mr-2 animate-spin" />
                  Create Page
                </button>
              </div>
            </div>

            <!-- Template -->
            <div class="bg-card border border-border rounded-lg p-4">
              <h3 class="font-medium text-foreground mb-4">Template</h3>
              <select
                v-model="form.template"
                class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
              >
                <option v-for="(label, value) in templates" :key="value" :value="value">
                  {{ label }}
                </option>
              </select>
            </div>

            <!-- SEO -->
            <div class="bg-card border border-border rounded-lg p-4">
              <h3 class="font-medium text-foreground mb-4">SEO</h3>
              <div class="space-y-4">
                <div>
                  <label for="meta_title" class="block text-sm font-medium text-foreground mb-2">
                    Meta Title
                  </label>
                  <input
                    id="meta_title"
                    v-model="form.meta_title"
                    type="text"
                    class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                  />
                </div>

                <div>
                  <label for="meta_description" class="block text-sm font-medium text-foreground mb-2">
                    Meta Description
                  </label>
                  <textarea
                    id="meta_description"
                    v-model="form.meta_description"
                    rows="3"
                    class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                  ></textarea>
                </div>

                <div>
                  <label for="meta_keywords" class="block text-sm font-medium text-foreground mb-2">
                    Meta Keywords
                  </label>
                  <input
                    id="meta_keywords"
                    v-model="form.meta_keywords"
                    type="text"
                    class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                  />
                </div>

                <div>
                  <label for="canonical_url" class="block text-sm font-medium text-foreground mb-2">
                    Canonical URL
                  </label>
                  <input
                    id="canonical_url"
                    v-model="form.canonical_url"
                    type="url"
                    class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                  />
                </div>
              </div>
            </div>
          </div>
        </div>
      </form>
    </div>
  </AdminLayout>
</template>

<script setup lang="ts">
import { reactive } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import AdminLayout from '@/layouts/AdminLayout.vue'
import Icon from '@/components/Icon.vue'

interface Props {
  templates: Record<string, string>
  errors?: Record<string, string>
}

const props = defineProps<Props>()

const form = useForm({
  title: '',
  slug: '',
  content: '',
  excerpt: '',
  status: 'draft',
  meta_title: '',
  meta_description: '',
  meta_keywords: '',
  canonical_url: '',
  template: 'default',
  is_homepage: false
})

const submit = () => {
  form.post(route('admin.content.pages.store'))
}
</script>
