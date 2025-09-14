<template>
  <AdminLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-foreground">{{ headerTitle }}</h1>
          <p v-if="entity?.title" class="text-muted-foreground">{{ entity.title }}</p>
        </div>
        <div class="flex items-center space-x-2">
          <Link
            v-if="showViewLink && entity && !entity.deleted_at"
            :href="viewHref"
            target="_blank"
            class="inline-flex items-center px-4 py-2 border border-border rounded-md hover:bg-accent transition-colors"
          >
            <Icon name="external-link" class="h-4 w-4 mr-2" />
            View
          </Link>
          <Link
            :href="route(indexRouteName)"
            class="inline-flex items-center px-4 py-2 border border-border rounded-md hover:bg-accent transition-colors"
          >
            <Icon name="arrow-left" class="h-4 w-4 mr-2" />
            Back
          </Link>
        </div>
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
                :class="{ 'border-red-500': errors?.title }"
              />
              <p v-if="errors?.title" class="mt-1 text-sm text-red-600">{{ errors.title }}</p>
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
                :class="{ 'border-red-500': errors?.slug }"
              />
              <p v-if="errors?.slug" class="mt-1 text-sm text-red-600">{{ errors.slug }}</p>
            </div>

            <!-- Content -->
            <div>
              <label for="content" class="block text-sm font-medium text-foreground mb-2">
                Content *
              </label>
              <MarkdownEditor
                v-model="form.content"
                :placeholder="`Write your ${type === 'posts' ? 'story' : 'page content'} in Markdown...`"
                :class="{ 'border-red-500': errors?.content }"
              />
              <p v-if="errors?.content" class="mt-1 text-sm text-red-600">{{ errors.content }}</p>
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
                :class="{ 'border-red-500': errors?.excerpt }"
              ></textarea>
              <p class="mt-1 text-sm text-muted-foreground">Brief description for search results and social media</p>
              <p v-if="errors?.excerpt" class="mt-1 text-sm text-red-600">{{ errors.excerpt }}</p>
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

                <div v-if="supportsHomepage">
                  <label class="flex items-center space-x-2">
                    <input
                      v-model="form.is_homepage"
                      type="checkbox"
                      class="rounded border-border text-primary focus:ring-primary"
                    />
                    <span class="text-sm text-foreground">Set as homepage</span>
                  </label>
                </div>

                <div class="flex space-x-2">
                  <button
                    type="submit"
                    :disabled="processing"
                    class="flex-1 inline-flex justify-center items-center px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 disabled:opacity-50 transition-colors"
                  >
                    <Icon v-if="processing" name="loader" class="h-4 w-4 mr-2 animate-spin" />
                    {{ submitLabel }}
                  </button>
                </div>

                <div v-if="entity?.deleted_at" class="pt-4 border-t border-border">
                  <button
                    type="button"
                    @click="restoreEntity"
                    class="w-full inline-flex justify-center items-center px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors"
                  >
                    <Icon name="undo" class="h-4 w-4 mr-2" />
                    Restore
                  </button>
                </div>

                <div v-else class="pt-4 border-t border-border">
                  <button
                    type="button"
                    @click="deleteEntity"
                    class="w-full inline-flex justify-center items-center px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors"
                  >
                    <Icon name="trash" class="h-4 w-4 mr-2" />
                    Delete
                  </button>
                </div>
              </div>
            </div>

            <!-- Template (optional) -->
            <div v-if="hasTemplates" class="bg-card border border-border rounded-lg p-4">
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

            <!-- Info -->
            <div v-if="entity" class="bg-card border border-border rounded-lg p-4">
              <h3 class="font-medium text-foreground mb-4">Info</h3>
              <div class="space-y-2 text-sm text-muted-foreground">
                <div>
                  <span class="font-medium">Author:</span> {{ entity.author?.name || 'Unknown' }}
                </div>
                <div>
                  <span class="font-medium">Created:</span> {{ formatDate(entity.created_at) }}
                </div>
                <div>
                  <span class="font-medium">Updated:</span> {{ formatDate(entity.updated_at) }}
                </div>
                <div v-if="entity.published_at">
                  <span class="font-medium">Published:</span> {{ formatDate(entity.published_at) }}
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
import { Link, useForm, router } from '@inertiajs/vue3'
import AdminLayout from '@/layouts/AdminLayout.vue'
import Icon from '@/components/Icon.vue'
import MarkdownEditor from '@/components/MarkdownEditor.vue'
import { computed } from 'vue'

interface Author { name?: string }
interface Entity {
  id: number
  title: string
  slug: string
  content: string
  excerpt?: string
  status: string
  meta_title?: string
  meta_description?: string
  meta_keywords?: string
  canonical_url?: string
  template?: string
  is_homepage?: boolean
  author?: Author
  created_at: string
  updated_at: string
  published_at?: string
  deleted_at?: string
}

interface Props {
  entity: Entity
  templates?: Record<string, string>
  errors?: Record<string, string>
  type: 'posts' | 'pages'
}

const props = defineProps<Props>()
const templates = computed(() => props.templates || {})
const hasTemplates = computed(() => Object.keys(templates.value).length > 0)
const supportsHomepage = computed(() => props.type === 'pages')
const indexRouteName = computed(() => `admin.content.${props.type}.index`)
const updateRouteName = computed(() => `admin.content.${props.type}.update`)
const destroyRouteName = computed(() => `admin.content.${props.type}.destroy`)
const restoreRouteName = computed(() => `admin.content.${props.type}.restore`)

const form = useForm({
  title: props.entity?.title ?? '',
  slug: props.entity?.slug ?? '',
  content: props.entity?.content ?? '',
  excerpt: props.entity?.excerpt ?? '',
  status: props.entity?.status ?? 'draft',
  meta_title: props.entity?.meta_title ?? '',
  meta_description: props.entity?.meta_description ?? '',
  meta_keywords: props.entity?.meta_keywords ?? '',
  canonical_url: props.entity?.canonical_url ?? '',
  template: props.entity?.template ?? (hasTemplates.value ? Object.keys(templates.value)[0] : ''),
  is_homepage: props.entity?.is_homepage ?? false,
})

const errors = computed(() => props.errors || {})
const processing = computed(() => form.processing)
const submitLabel = computed(() => (props.type === 'posts' ? 'Update Post' : 'Update Page'))
const headerTitle = computed(() => (props.entity?.id ? (props.type === 'posts' ? 'Edit Post' : 'Edit Page') : (props.type === 'posts' ? 'New Post' : 'New Page')))
const showViewLink = computed(() => props.type === 'pages')
const viewHref = computed(() => props.type === 'pages' ? route('pages.show', props.entity.slug) : '#')

const submit = () => {
  form.put(route(updateRouteName.value, props.entity.id))
}

const deleteEntity = () => {
  if (confirm('Are you sure you want to delete this item?')) {
    router.delete(route(destroyRouteName.value, props.entity.id))
  }
}

const restoreEntity = () => {
  router.post(route(restoreRouteName.value, props.entity.id))
}

const formatDate = (date?: string) => {
  if (!date) return '-'
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
}
</script>
