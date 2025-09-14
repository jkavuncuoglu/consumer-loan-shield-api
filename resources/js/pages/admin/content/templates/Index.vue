<template>
  <AdminLayout>
    <div class="space-y-6 p-4">
      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-foreground">Content Templates</h1>
          <p class="text-muted-foreground">Manage reusable content templates and layouts</p>
        </div>
        <Link
          :href="route('admin.content.templates.create')"
          class="inline-flex items-center px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors"
        >
          <Icon name="plus" class="h-4 w-4 mr-2" />
          Create Template
        </Link>
      </div>

      <!-- Filters -->
      <div class="bg-card border border-border rounded-lg p-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
          <div>
            <label class="block text-sm font-medium text-foreground mb-2">Search</label>
            <input
              v-model="filters.search"
              type="text"
              placeholder="Search templates..."
              class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
              @input="debouncedSearch"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-foreground mb-2">Type</label>
            <select
              v-model="filters.type"
              class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
              @change="applyFilters"
            >
              <option value="">All Types</option>
              <option v-for="(label, value) in types" :key="value" :value="value">
                {{ label }}
              </option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-foreground mb-2">Category</label>
            <select
              v-model="filters.category"
              class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
              @change="applyFilters"
            >
              <option value="">All Categories</option>
              <option v-for="category in categories" :key="category" :value="category">
                {{ category }}
              </option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-foreground mb-2">Status</label>
            <select
              v-model="filters.status"
              class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
              @change="applyFilters"
            >
              <option value="">All Status</option>
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Templates Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div
          v-for="template in templates.data"
          :key="template.id"
          class="bg-card border border-border rounded-lg overflow-hidden hover:shadow-lg transition-shadow"
        >
          <!-- Preview Image -->
          <div class="aspect-video bg-muted relative">
            <img
              v-if="template.preview_image_url"
              :src="template.preview_image_url"
              :alt="template.name"
              class="w-full h-full object-cover"
            />
            <div v-else class="flex items-center justify-center h-full">
              <Icon name="image" class="h-12 w-12 text-muted-foreground" />
            </div>
            
            <!-- Status Badge -->
            <div class="absolute top-2 right-2">
              <span
                class="px-2 py-1 text-xs rounded-full"
                :class="{
                  'bg-green-100 text-green-800': template.is_active,
                  'bg-gray-100 text-gray-800': !template.is_active
                }"
              >
                {{ template.is_active ? 'Active' : 'Inactive' }}
              </span>
            </div>

            <!-- System Badge -->
            <div v-if="template.is_system" class="absolute top-2 left-2">
              <span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800">
                System
              </span>
            </div>
          </div>

          <!-- Content -->
          <div class="p-4">
            <div class="flex items-start justify-between mb-2">
              <h3 class="font-semibold text-foreground truncate">{{ template.name }}</h3>
              <div class="flex items-center space-x-1 ml-2">
                <!-- Actions Dropdown -->
                <div class="relative">
                  <button
                    @click="toggleDropdown(template.id)"
                    class="p-1 hover:bg-accent rounded"
                  >
                    <Icon name="more-vertical" class="h-4 w-4" />
                  </button>
                  <div
                    v-if="activeDropdown === template.id"
                    class="absolute right-0 mt-1 w-48 bg-popover border border-border rounded-md shadow-lg z-10"
                  >
                    <Link
                      :href="route('admin.content.templates.show', template.id)"
                      class="block px-4 py-2 text-sm hover:bg-accent"
                    >
                      <Icon name="eye" class="h-4 w-4 mr-2 inline" />
                      View
                    </Link>
                    <Link
                      :href="route('admin.content.templates.edit', template.id)"
                      class="block px-4 py-2 text-sm hover:bg-accent"
                    >
                      <Icon name="edit" class="h-4 w-4 mr-2 inline" />
                      Edit
                    </Link>
                    <button
                      @click="duplicateTemplate(template)"
                      class="block w-full text-left px-4 py-2 text-sm hover:bg-accent"
                    >
                      <Icon name="copy" class="h-4 w-4 mr-2 inline" />
                      Duplicate
                    </button>
                    <button
                      v-if="!template.is_system"
                      @click="toggleActive(template)"
                      class="block w-full text-left px-4 py-2 text-sm hover:bg-accent"
                    >
                      <Icon :name="template.is_active ? 'eye-off' : 'eye'" class="h-4 w-4 mr-2 inline" />
                      {{ template.is_active ? 'Deactivate' : 'Activate' }}
                    </button>
                    <div class="border-t border-border"></div>
                    <button
                      v-if="!template.is_system"
                      @click="deleteTemplate(template)"
                      class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-accent"
                    >
                      <Icon name="trash" class="h-4 w-4 mr-2 inline" />
                      Delete
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <p v-if="template.description" class="text-sm text-muted-foreground mb-3 line-clamp-2">
              {{ template.description }}
            </p>

            <div class="flex items-center justify-between text-xs text-muted-foreground">
              <div class="flex items-center space-x-2">
                <span class="px-2 py-1 bg-accent rounded">{{ types[template.type] }}</span>
                <span v-if="template.category" class="px-2 py-1 bg-accent rounded">
                  {{ template.category }}
                </span>
              </div>
              <span>{{ formatDate(template.updated_at) }}</span>
            </div>

            <!-- Tags -->
            <div v-if="template.tags && template.tags.length" class="mt-2 flex flex-wrap gap-1">
              <span
                v-for="tag in template.tags.slice(0, 3)"
                :key="tag"
                class="px-2 py-1 text-xs bg-secondary text-secondary-foreground rounded"
              >
                {{ tag }}
              </span>
              <span
                v-if="template.tags.length > 3"
                class="px-2 py-1 text-xs bg-secondary text-secondary-foreground rounded"
              >
                +{{ template.tags.length - 3 }}
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Empty State -->
      <div v-if="templates.data.length === 0" class="text-center py-12">
        <Icon name="layout-template" class="h-12 w-12 mx-auto mb-4 text-muted-foreground" />
        <h3 class="text-lg font-medium text-foreground mb-2">No templates found</h3>
        <p class="text-muted-foreground mb-4">
          {{ hasFilters ? 'Try adjusting your filters' : 'Create your first content template to get started' }}
        </p>
        <Link
          v-if="!hasFilters"
          :href="route('admin.content.templates.create')"
          class="inline-flex items-center px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors"
        >
          <Icon name="plus" class="h-4 w-4 mr-2" />
          Create Template
        </Link>
      </div>

      <!-- Pagination -->
      <div v-if="templates.data.length > 0" class="flex justify-center">
        <Pagination :links="templates.links" />
      </div>
    </div>
  </AdminLayout>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/layouts/AdminLayout.vue'
import Icon from '@/components/Icon.vue'
import Pagination from '@/components/Pagination.vue'
import { debounce } from 'lodash'

interface Template {
  id: number
  name: string
  description?: string
  type: string
  category?: string
  tags?: string[]
  is_active: boolean
  is_system: boolean
  preview_image_url?: string
  updated_at: string
}

interface Props {
  templates: {
    data: Template[]
    links: any[]
  }
  categories: string[]
  types: Record<string, string>
  filters: {
    search?: string
    type?: string
    category?: string
    status?: string
  }
}

const props = defineProps<Props>()

const filters = ref({ ...props.filters })
const activeDropdown = ref<number | null>(null)

const hasFilters = computed(() => {
  return Object.values(filters.value).some(value => value && value !== '')
})

const debouncedSearch = debounce(() => {
  applyFilters()
}, 300)

const applyFilters = () => {
  router.get(route('admin.content.templates.index'), filters.value, {
    preserveState: true,
    preserveScroll: true,
  })
}

const toggleDropdown = (templateId: number) => {
  activeDropdown.value = activeDropdown.value === templateId ? null : templateId
}

const duplicateTemplate = (template: Template) => {
  router.post(route('admin.content.templates.duplicate', template.id), {}, {
    preserveScroll: true,
  })
  activeDropdown.value = null
}

const toggleActive = (template: Template) => {
  router.post(route('admin.content.templates.toggle-active', template.id), {}, {
    preserveScroll: true,
  })
  activeDropdown.value = null
}

const deleteTemplate = (template: Template) => {
  if (confirm(`Are you sure you want to delete "${template.name}"?`)) {
    router.delete(route('admin.content.templates.destroy', template.id), {
      preserveScroll: true,
    })
  }
  activeDropdown.value = null
}

const formatDate = (date: string) => {
  return new Date(date).toLocaleDateString()
}

// Close dropdown when clicking outside
document.addEventListener('click', (e) => {
  if (!(e.target as Element).closest('.relative')) {
    activeDropdown.value = null
  }
})
</script>