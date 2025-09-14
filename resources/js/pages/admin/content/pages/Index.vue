<template>
  <AdminLayout>
    <div class="space-y-6 p-4">
      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-foreground">Pages</h1>
          <p class="text-muted-foreground">Manage your website pages</p>
        </div>
        <Link
          :href="route('admin.content.pages.create')"
          class="inline-flex items-center px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors"
        >
          <Icon name="plus" class="h-4 w-4 mr-2" />
          New Page
        </Link>
      </div>

      <!-- Tabs -->
      <div class="border-b border-zinc-200 dark:border-zinc-800">
        <nav class="-mb-px flex gap-6">
          <button
            type="button"
            class="border-b-2 px-2 py-2 text-sm"
            :class="activeTab === 'active' ? 'border-primary text-primary' : 'border-transparent text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200'"
            @click="switchTab('active')"
          >
            Active Pages
          </button>
          <button
            type="button"
            class="border-b-2 px-2 py-2 text-sm"
            :class="activeTab === 'archived' ? 'border-primary text-primary' : 'border-transparent text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200'"
            @click="switchTab('archived')"
          >
            Archived Pages
          </button>
        </nav>
      </div>

      <!-- Filters -->
      <div class="flex items-center space-x-4">
        <div class="flex-1">
          <input
            v-model="filters.search"
            type="text"
            placeholder="Search pages..."
            class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
            @input="debouncedSearch"
          />
        </div>
        <select
          v-model="filters.status"
          class="px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
          @change="applyFilters"
        >
          <option value="">All Status</option>
          <option value="published">Published</option>
          <option value="draft">Draft</option>
          <option value="deleted">Deleted</option>
        </select>
        <select
          v-model="filters.sort"
          class="px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
          @change="applyFilters"
        >
          <option value="newest">Newest First</option>
          <option value="oldest">Oldest First</option>
          <option value="title_az">Title A-Z</option>
          <option value="title_za">Title Z-A</option>
          <option value="updated">Recently Updated</option>
        </select>
      </div>

      <!-- Pages Table -->
      <div class="bg-card border border-border rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-muted/50 border-b border-border">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">
                  Title
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">
                  Status
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">
                  Author
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">
                  Template
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">
                  Updated
                </th>
                <th class="px-6 py-3 text-right text-xs font-medium text-muted-foreground uppercase tracking-wider">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border">
              <tr v-for="page in pages" :key="page.id" class="hover:bg-muted/30">
                <td class="px-6 py-4">
                  <div class="flex items-center space-x-3">
                    <div>
                      <div class="flex items-center space-x-2">
                        <Link
                          :href="route('admin.content.pages.edit', page.id)"
                          class="font-medium text-foreground hover:text-primary"
                        >
                          {{ page.title }}
                        </Link>
                        <span v-if="page.is_homepage" class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-primary/10 text-primary">
                          Homepage
                        </span>
                      </div>
                      <div class="text-sm text-muted-foreground">
                        /{{ page.slug }}
                      </div>
                    </div>
                  </div>
                </td>
                <td class="px-6 py-4">
                  <span
                    class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium"
                    :class="{
                      'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-400': page.status === 'published',
                      'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-400': page.status === 'draft',
                      'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-400': page.deleted_at
                    }"
                  >
                    {{ page.deleted_at ? 'Deleted' : page.status }}
                  </span>
                </td>
                <td class="px-6 py-4 text-sm text-muted-foreground">
                  {{ page.author?.name || 'Unknown' }}
                </td>
                <td class="px-6 py-4 text-sm text-muted-foreground">
                  {{ page.template }}
                </td>
                <td class="px-6 py-4 text-sm text-muted-foreground">
                  {{ formatDate(page.updated_at) }}
                </td>
                <td class="px-6 py-4 text-right">
                  <div class="flex items-center justify-end space-x-2">
                    <Link
                      v-if="!page.deleted_at"
                      :href="route('pages.show', page.slug)"
                      target="_blank"
                      class="text-muted-foreground hover:text-foreground"
                      title="View Page"
                    >
                      <Icon name="external-link" class="h-4 w-4" />
                    </Link>
                    <Link
                      :href="route('admin.content.pages.edit', page.id)"
                      class="text-muted-foreground hover:text-foreground"
                      title="Edit Page"
                    >
                      <Icon name="edit" class="h-4 w-4" />
                    </Link>
                    <button
                      v-if="!page.deleted_at && !page.is_homepage"
                      @click="setAsHomepage(page.id)"
                      class="text-muted-foreground hover:text-foreground"
                      title="Set as Homepage"
                    >
                      <Icon name="home" class="h-4 w-4" />
                    </button>
                    <button
                      v-if="page.deleted_at"
                      @click="restorePage(page.id)"
                      class="text-green-600 hover:text-green-700"
                      title="Restore Page"
                    >
                      <Icon name="undo" class="h-4 w-4" />
                    </button>
                    <button
                      v-else-if="!page.is_homepage"
                      @click="deletePage(page.id)"
                      class="text-red-600 hover:text-red-700"
                      title="Delete Page"
                    >
                      <Icon name="trash" class="h-4 w-4" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="pagination.last_page > 1" class="px-6 py-4 border-t border-border">
          <Pagination :pagination="pagination" />
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/layouts/AdminLayout.vue'
import Icon from '@/components/Icon.vue'
import Pagination from '@/components/Pagination.vue'
import { debounce } from 'lodash'

interface Page {
  id: number
  title: string
  slug: string
  status: string
  template: string
  is_homepage: boolean
  author?: {
    name: string
  }
  updated_at: string
  deleted_at?: string
}

interface Props {
  pages: Page[]
  pagination: {
    current_page: number
    last_page: number
    per_page: number
    total: number
    from: number
    to: number
  }
  search?: string
  sort: string
}

const props = defineProps<Props>()

const initialStatus = (new URL(window.location.href)).searchParams.get('status') || ''
const filters = reactive({
  search: props.search || '',
  status: initialStatus,
  sort: props.sort || 'newest'
})

// Tabs: derive initial from filters.status
const activeTab = ref<'active' | 'archived'>(filters.status === 'deleted' ? 'archived' : 'active')

function switchTab(tab: 'active' | 'archived') {
  activeTab.value = tab
  filters.status = tab === 'archived' ? 'deleted' : ''
  applyFilters()
}

const debouncedSearch = debounce(() => {
  applyFilters()
}, 300)

const applyFilters = () => {
  router.get(route('admin.content.pages.index'), filters, {
    preserveState: true,
    replace: true
  })
}

const setAsHomepage = (id: number) => {
  if (confirm('Set this page as the homepage?')) {
    router.post(route('admin.content.pages.set-homepage', id), {}, {
      preserveScroll: true
    })
  }
}

const deletePage = (id: number) => {
  if (confirm('Are you sure you want to delete this page?')) {
    router.delete(route('admin.content.pages.destroy', id), {
      preserveScroll: true
    })
  }
}

const restorePage = (id: number) => {
  router.post(route('admin.content.pages.restore', id), {}, {
    preserveScroll: true
  })
}

const formatDate = (date: string) => {
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
}
</script>
