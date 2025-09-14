<template>
  <AdminLayout>
    <div class="space-y-6 p-4">
      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-foreground">Navigation</h1>
          <p class="text-muted-foreground">Manage your website navigation menus</p>
        </div>
      </div>

      <!-- Menu Location Tabs -->
      <div class="border-b border-border">
        <nav class="-mb-px flex space-x-8">
          <button
            v-for="(label, location) in locations"
            :key="location"
            @click="activeLocation = location"
            class="py-2 px-1 border-b-2 font-medium text-sm transition-colors"
            :class="{
              'border-primary text-primary': activeLocation === location,
              'border-transparent text-muted-foreground hover:text-foreground hover:border-border': activeLocation !== location
            }"
          >
            {{ label }}
          </button>
        </nav>
      </div>

      <!-- Navigation Items -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Navigation Tree -->
        <div class="space-y-4">
          <div class="flex items-center justify-between">
            <h2 class="text-lg font-medium text-foreground">Menu Items</h2>
            <button
              @click="showAddForm = true"
              class="inline-flex items-center px-3 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors"
            >
              <Icon name="plus" class="h-4 w-4 mr-2" />
              Add Item
            </button>
          </div>

          <div class="bg-card border border-border rounded-lg">
            <div v-if="currentNavigation.length === 0" class="p-8 text-center text-muted-foreground">
              <Icon name="menu" class="h-12 w-12 mx-auto mb-4 opacity-50" />
              <p>No navigation items found for {{ locations[activeLocation] }}</p>
              <p class="text-sm">Add your first menu item to get started.</p>
            </div>
            <div v-else class="p-4">
              <NavigationTree
                :items="currentNavigation"
                @edit="editItem"
                @delete="deleteItem"
                @reorder="reorderItems"
              />
            </div>
          </div>
        </div>

        <!-- Add/Edit Form -->
        <div v-if="showAddForm || editingItem" class="space-y-4">
          <div class="flex items-center justify-between">
            <h2 class="text-lg font-medium text-foreground">
              {{ editingItem ? 'Edit Menu Item' : 'Add Menu Item' }}
            </h2>
            <button
              @click="cancelForm"
              class="text-muted-foreground hover:text-foreground"
            >
              <Icon name="x" class="h-5 w-5" />
            </button>
          </div>

          <form @submit.prevent="submitForm" class="bg-card border border-border rounded-lg p-4 space-y-4">
            <!-- Name -->
            <div>
              <label for="name" class="block text-sm font-medium text-foreground mb-2">
                Name *
              </label>
              <input
                id="name"
                v-model="form.name"
                type="text"
                required
                class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                :class="{ 'border-red-500': errors.name }"
              />
              <p v-if="errors.name" class="mt-1 text-sm text-red-600">{{ errors.name }}</p>
            </div>

            <!-- Type -->
            <div>
              <label for="type" class="block text-sm font-medium text-foreground mb-2">
                Type *
              </label>
              <select
                id="type"
                v-model="form.type"
                required
                class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                @change="onTypeChange"
              >
                <option value="custom">Custom Link</option>
                <option value="page">Page</option>
                <option value="post">Post</option>
                <option value="external">External Link</option>
              </select>
            </div>

            <!-- Page Selection -->
            <div v-if="form.type === 'page'">
              <label for="page_id" class="block text-sm font-medium text-foreground mb-2">
                Select Page *
              </label>
              <select
                id="page_id"
                v-model="form.page_id"
                required
                class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
              >
                <option value="">Choose a page...</option>
                <option v-for="page in pages" :key="page.id" :value="page.id">
                  {{ page.title }}
                </option>
              </select>
            </div>

            <!-- Post Selection -->
            <div v-if="form.type === 'post'">
              <label for="post_id" class="block text-sm font-medium text-foreground mb-2">
                Select Post *
              </label>
              <select
                id="post_id"
                v-model="form.post_id"
                required
                class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
              >
                <option value="">Choose a post...</option>
                <option v-for="post in posts" :key="post.id" :value="post.id">
                  {{ post.title }}
                </option>
              </select>
            </div>

            <!-- URL -->
            <div v-if="form.type === 'custom' || form.type === 'external'">
              <label for="url" class="block text-sm font-medium text-foreground mb-2">
                URL *
              </label>
              <input
                id="url"
                v-model="form.url"
                type="url"
                required
                class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                :class="{ 'border-red-500': errors.url }"
              />
              <p v-if="errors.url" class="mt-1 text-sm text-red-600">{{ errors.url }}</p>
            </div>

            <!-- Parent -->
            <div>
              <label for="parent_id" class="block text-sm font-medium text-foreground mb-2">
                Parent Item
              </label>
              <select
                id="parent_id"
                v-model="form.parent_id"
                class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
              >
                <option value="">None (Top Level)</option>
                <option
                  v-for="item in availableParents"
                  :key="item.id"
                  :value="item.id"
                  :disabled="item.id === editingItem?.id"
                >
                  {{ item.name }}
                </option>
              </select>
            </div>

            <!-- Target -->
            <div>
              <label for="target" class="block text-sm font-medium text-foreground mb-2">
                Target
              </label>
              <select
                id="target"
                v-model="form.target"
                class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
              >
                <option value="_self">Same Window</option>
                <option value="_blank">New Window</option>
              </select>
            </div>

            <!-- CSS Class -->
            <div>
              <label for="css_class" class="block text-sm font-medium text-foreground mb-2">
                CSS Class
              </label>
              <input
                id="css_class"
                v-model="form.css_class"
                type="text"
                class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
              />
            </div>

            <!-- Icon -->
            <div>
              <label for="icon" class="block text-sm font-medium text-foreground mb-2">
                Icon
              </label>
              <input
                id="icon"
                v-model="form.icon"
                type="text"
                placeholder="e.g., home, user, settings"
                class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
              />
            </div>

            <!-- Active -->
            <div>
              <label class="flex items-center space-x-2">
                <input
                  v-model="form.is_active"
                  type="checkbox"
                  class="rounded border-border text-primary focus:ring-primary"
                />
                <span class="text-sm text-foreground">Active</span>
              </label>
            </div>

            <!-- Submit -->
            <div class="flex space-x-2">
              <button
                type="submit"
                :disabled="processing"
                class="flex-1 inline-flex justify-center items-center px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 disabled:opacity-50 transition-colors"
              >
                <Icon v-if="processing" name="loader" class="h-4 w-4 mr-2 animate-spin" />
                {{ editingItem ? 'Update' : 'Add' }} Item
              </button>
              <button
                type="button"
                @click="cancelForm"
                class="px-4 py-2 border border-border rounded-md hover:bg-accent transition-colors"
              >
                Cancel
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup lang="ts">
import { ref, reactive, computed } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import AdminLayout from '@/layouts/AdminLayout.vue'
import Icon from '@/components/Icon.vue'
import NavigationTree from '@/components/NavigationTree.vue'

interface NavigationItem {
  id: number
  name: string
  type: string
  url?: string
  target: string
  parent_id?: number
  sort_order: number
  is_active: boolean
  menu_location: string
  css_class?: string
  icon?: string
  page_id?: number
  post_id?: number
  children?: NavigationItem[]
}

interface Props {
  navigation: Record<string, NavigationItem[]>
  locations: Record<string, string>
  pages: Array<{ id: number; title: string; slug: string }>
  posts: Array<{ id: number; title: string; slug: string }>
  errors?: Record<string, string>
}

const props = defineProps<Props>()

const activeLocation = ref('main')
const showAddForm = ref(false)
const editingItem = ref<NavigationItem | null>(null)
const processing = ref(false)

const form = useForm({
  name: '',
  type: 'custom',
  url: '',
  target: '_self',
  parent_id: null as number | null,
  menu_location: activeLocation.value,
  css_class: '',
  icon: '',
  page_id: null as number | null,
  post_id: null as number | null,
  is_active: true
})

const currentNavigation = computed(() => {
  return props.navigation[activeLocation.value] || []
})

const availableParents = computed(() => {
  const items = currentNavigation.value || []
  const flatten = (items: NavigationItem[]): NavigationItem[] => {
    let result: NavigationItem[] = []
    for (const item of items) {
      result.push(item)
      if (item.children) {
        result = result.concat(flatten(item.children))
      }
    }
    return result
  }
  return flatten(items).filter(item => !item.parent_id) // Only top-level items can be parents
})

const onTypeChange = () => {
  form.page_id = null
  form.post_id = null
  form.url = ''
}

const editItem = (item: NavigationItem) => {
  editingItem.value = item
  showAddForm.value = false

  form.name = item.name
  form.type = item.type
  form.url = item.url || ''
  form.target = item.target
  form.parent_id = item.parent_id || null
  form.menu_location = item.menu_location
  form.css_class = item.css_class || ''
  form.icon = item.icon || ''
  form.page_id = item.page_id || null
  form.post_id = item.post_id || null
  form.is_active = item.is_active
}

const deleteItem = (item: NavigationItem) => {
  if (confirm(`Are you sure you want to delete "${item.name}"?`)) {
    router.delete(route('admin.content.navigation.destroy', item.id), {
      preserveScroll: true
    })
  }
}

const reorderItems = (items: Array<{ id: number; sort_order: number; parent_id?: number }>) => {
  router.post(route('admin.content.navigation.reorder'), { items }, {
    preserveScroll: true
  })
}

const submitForm = () => {
  form.menu_location = activeLocation.value
  processing.value = true

  if (editingItem.value) {
    form.put(route('admin.content.navigation.update', editingItem.value.id), {
      onSuccess: () => {
        cancelForm()
      },
      onFinish: () => {
        processing.value = false
      }
    })
  } else {
    form.post(route('admin.content.navigation.store'), {
      onSuccess: () => {
        cancelForm()
      },
      onFinish: () => {
        processing.value = false
      }
    })
  }
}

const cancelForm = () => {
  showAddForm.value = false
  editingItem.value = null
  form.reset()
  form.clearErrors()
}
</script>
