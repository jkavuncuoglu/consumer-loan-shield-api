<template>
  <AdminLayout>
    <div class="space-y-6 p-4">
      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-foreground">Media Library</h1>
          <p class="text-muted-foreground">Manage your files, images, and documents</p>
        </div>
        <div class="flex items-center space-x-2">
          <button
            @click="showUploadModal = true"
            class="inline-flex items-center px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors"
          >
            <Icon name="upload" class="h-4 w-4 mr-2" />
            Upload Files
          </button>
          <button
            @click="showCreateFolderModal = true"
            class="inline-flex items-center px-4 py-2 border border-border rounded-md hover:bg-accent transition-colors"
          >
            <Icon name="folder-plus" class="h-4 w-4 mr-2" />
            New Folder
          </button>
        </div>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
        <div class="bg-card border border-border rounded-lg p-4">
          <div class="flex items-center space-x-2">
            <Icon name="files" class="h-5 w-5 text-blue-500" />
            <div>
              <p class="text-sm text-muted-foreground">Total Files</p>
              <p class="text-lg font-semibold">{{ stats.total_files.toLocaleString() }}</p>
            </div>
          </div>
        </div>
        <div class="bg-card border border-border rounded-lg p-4">
          <div class="flex items-center space-x-2">
            <Icon name="image" class="h-5 w-5 text-green-500" />
            <div>
              <p class="text-sm text-muted-foreground">Images</p>
              <p class="text-lg font-semibold">{{ stats.images.toLocaleString() }}</p>
            </div>
          </div>
        </div>
        <div class="bg-card border border-border rounded-lg p-4">
          <div class="flex items-center space-x-2">
            <Icon name="file-text" class="h-5 w-5 text-orange-500" />
            <div>
              <p class="text-sm text-muted-foreground">Documents</p>
              <p class="text-lg font-semibold">{{ stats.documents.toLocaleString() }}</p>
            </div>
          </div>
        </div>
        <div class="bg-card border border-border rounded-lg p-4">
          <div class="flex items-center space-x-2">
            <Icon name="video" class="h-5 w-5 text-purple-500" />
            <div>
              <p class="text-sm text-muted-foreground">Videos</p>
              <p class="text-lg font-semibold">{{ stats.videos.toLocaleString() }}</p>
            </div>
          </div>
        </div>
        <div class="bg-card border border-border rounded-lg p-4">
          <div class="flex items-center space-x-2">
            <Icon name="hard-drive" class="h-5 w-5 text-red-500" />
            <div>
              <p class="text-sm text-muted-foreground">Storage Used</p>
              <p class="text-lg font-semibold">{{ formatBytes(stats.total_size) }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Filters and Actions -->
      <div class="bg-card border border-border rounded-lg p-4">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
          <div class="grid grid-cols-1 md:grid-cols-4 gap-4 flex-1">
            <div>
              <input
                v-model="filters.search"
                type="text"
                placeholder="Search files..."
                class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                @input="debouncedSearch"
              />
            </div>
            <div>
              <select
                v-model="filters.type"
                class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                @change="applyFilters"
              >
                <option value="">All Types</option>
                <option value="image">Images</option>
                <option value="video">Videos</option>
                <option value="audio">Audio</option>
                <option value="application">Documents</option>
              </select>
            </div>
            <div>
              <select
                v-model="filters.folder"
                class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                @change="applyFilters"
              >
                <option value="">All Folders</option>
                <option v-for="folder in folders" :key="folder" :value="folder">
                  {{ folder }}
                </option>
              </select>
            </div>
            <div class="flex space-x-2">
              <button
                @click="viewMode = 'grid'"
                class="p-2 border border-border rounded-md hover:bg-accent transition-colors"
                :class="{ 'bg-accent': viewMode === 'grid' }"
              >
                <Icon name="grid" class="h-4 w-4" />
              </button>
              <button
                @click="viewMode = 'list'"
                class="p-2 border border-border rounded-md hover:bg-accent transition-colors"
                :class="{ 'bg-accent': viewMode === 'list' }"
              >
                <Icon name="list" class="h-4 w-4" />
              </button>
            </div>
          </div>

          <!-- Bulk Actions -->
          <div v-if="selectedItems.length > 0" class="flex items-center space-x-2">
            <span class="text-sm text-muted-foreground">
              {{ selectedItems.length }} selected
            </span>
            <button
              @click="showBulkMoveModal = true"
              class="px-3 py-2 border border-border rounded-md hover:bg-accent transition-colors"
            >
              <Icon name="folder" class="h-4 w-4 mr-1" />
              Move
            </button>
            <button
              @click="bulkDelete"
              class="px-3 py-2 border border-red-300 text-red-600 rounded-md hover:bg-red-50 transition-colors"
            >
              <Icon name="trash" class="h-4 w-4 mr-1" />
              Delete
            </button>
          </div>
        </div>
      </div>

      <!-- Media Grid/List -->
      <div v-if="viewMode === 'grid'" class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
        <div
          v-for="item in media.data"
          :key="item.id"
          class="bg-card border border-border rounded-lg overflow-hidden hover:shadow-lg transition-shadow cursor-pointer"
          :class="{ 'ring-2 ring-primary': selectedItems.includes(item.id) }"
          @click="selectItem(item.id)"
        >
          <!-- Media Preview -->
          <div class="aspect-square bg-muted relative">
            <img
              v-if="item.type === 'image'"
              :src="item.url"
              :alt="item.alt_text || item.name"
              class="w-full h-full object-cover"
            />
            <div v-else class="flex items-center justify-center h-full">
              <Icon
                :name="getFileIcon(item.type)"
                class="h-12 w-12 text-muted-foreground"
              />
            </div>

            <!-- Selection Checkbox -->
            <div class="absolute top-2 left-2">
              <input
                type="checkbox"
                :checked="selectedItems.includes(item.id)"
                class="rounded border-border text-primary focus:ring-primary"
                @click.stop="toggleSelection(item.id)"
              />
            </div>

            <!-- Actions -->
            <div class="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity">
              <div class="relative">
                <button
                  @click.stop="toggleDropdown(item.id)"
                  class="p-1 bg-black/50 text-white rounded hover:bg-black/70"
                >
                  <Icon name="more-vertical" class="h-4 w-4" />
                </button>
                <div
                  v-if="activeDropdown === item.id"
                  class="absolute right-0 mt-1 w-48 bg-popover border border-border rounded-md shadow-lg z-10"
                >
                  <button
                    @click.stop="viewItem(item)"
                    class="block w-full text-left px-4 py-2 text-sm hover:bg-accent"
                  >
                    <Icon name="eye" class="h-4 w-4 mr-2 inline" />
                    View Details
                  </button>
                  <button
                    @click.stop="editItem(item)"
                    class="block w-full text-left px-4 py-2 text-sm hover:bg-accent"
                  >
                    <Icon name="edit" class="h-4 w-4 mr-2 inline" />
                    Edit
                  </button>
                  <button
                    @click.stop="copyUrl(item.url)"
                    class="block w-full text-left px-4 py-2 text-sm hover:bg-accent"
                  >
                    <Icon name="copy" class="h-4 w-4 mr-2 inline" />
                    Copy URL
                  </button>
                  <div class="border-t border-border"></div>
                  <button
                    @click.stop="deleteItem(item)"
                    class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-accent"
                  >
                    <Icon name="trash" class="h-4 w-4 mr-2 inline" />
                    Delete
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Media Info -->
          <div class="p-3">
            <h3 class="font-medium text-sm truncate" :title="item.name">{{ item.name }}</h3>
            <div class="flex items-center justify-between mt-1 text-xs text-muted-foreground">
              <span>{{ item.human_size }}</span>
              <span>{{ formatDate(item.created_at) }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- List View -->
      <div v-else class="bg-card border border-border rounded-lg overflow-hidden">
        <table class="w-full">
          <thead class="bg-muted">
            <tr>
              <th class="w-12 p-3">
                <input
                  type="checkbox"
                  :checked="allSelected"
                  @change="toggleSelectAll"
                  class="rounded border-border text-primary focus:ring-primary"
                />
              </th>
              <th class="text-left p-3">Name</th>
              <th class="text-left p-3">Type</th>
              <th class="text-left p-3">Size</th>
              <th class="text-left p-3">Folder</th>
              <th class="text-left p-3">Date</th>
              <th class="w-12 p-3">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="item in media.data"
              :key="item.id"
              class="border-t border-border hover:bg-accent/50"
              :class="{ 'bg-accent/30': selectedItems.includes(item.id) }"
            >
              <td class="p-3">
                <input
                  type="checkbox"
                  :checked="selectedItems.includes(item.id)"
                  @change="toggleSelection(item.id)"
                  class="rounded border-border text-primary focus:ring-primary"
                />
              </td>
              <td class="p-3">
                <div class="flex items-center space-x-3">
                  <div class="w-10 h-10 bg-muted rounded flex items-center justify-center">
                    <img
                      v-if="item.type === 'image'"
                      :src="item.url"
                      :alt="item.alt_text || item.name"
                      class="w-full h-full object-cover rounded"
                    />
                    <Icon
                      v-else
                      :name="getFileIcon(item.type)"
                      class="h-5 w-5 text-muted-foreground"
                    />
                  </div>
                  <div>
                    <p class="font-medium">{{ item.name }}</p>
                    <p class="text-sm text-muted-foreground">{{ item.original_name }}</p>
                  </div>
                </div>
              </td>
              <td class="p-3">
                <span class="px-2 py-1 bg-secondary text-secondary-foreground rounded text-xs">
                  {{ item.type }}
                </span>
              </td>
              <td class="p-3 text-sm">{{ item.human_size }}</td>
              <td class="p-3 text-sm">{{ item.folder || '-' }}</td>
              <td class="p-3 text-sm">{{ formatDate(item.created_at) }}</td>
              <td class="p-3">
                <div class="relative">
                  <button
                    @click="toggleDropdown(item.id)"
                    class="p-1 hover:bg-accent rounded"
                  >
                    <Icon name="more-vertical" class="h-4 w-4" />
                  </button>
                  <div
                    v-if="activeDropdown === item.id"
                    class="absolute right-0 mt-1 w-48 bg-popover border border-border rounded-md shadow-lg z-10"
                  >
                    <button
                      @click="viewItem(item)"
                      class="block w-full text-left px-4 py-2 text-sm hover:bg-accent"
                    >
                      <Icon name="eye" class="h-4 w-4 mr-2 inline" />
                      View Details
                    </button>
                    <button
                      @click="editItem(item)"
                      class="block w-full text-left px-4 py-2 text-sm hover:bg-accent"
                    >
                      <Icon name="edit" class="h-4 w-4 mr-2 inline" />
                      Edit
                    </button>
                    <button
                      @click="copyUrl(item.url)"
                      class="block w-full text-left px-4 py-2 text-sm hover:bg-accent"
                    >
                      <Icon name="copy" class="h-4 w-4 mr-2 inline" />
                      Copy URL
                    </button>
                    <div class="border-t border-border"></div>
                    <button
                      @click="deleteItem(item)"
                      class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-accent"
                    >
                      <Icon name="trash" class="h-4 w-4 mr-2 inline" />
                      Delete
                    </button>
                  </div>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Empty State -->
      <div v-if="media.data.length === 0" class="text-center py-12">
        <Icon name="folder-open" class="h-12 w-12 mx-auto mb-4 text-muted-foreground" />
        <h3 class="text-lg font-medium text-foreground mb-2">No files found</h3>
        <p class="text-muted-foreground mb-4">
          {{ hasFilters ? 'Try adjusting your filters' : 'Upload your first file to get started' }}
        </p>
        <button
          v-if="!hasFilters"
          @click="showUploadModal = true"
          class="inline-flex items-center px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors"
        >
          <Icon name="upload" class="h-4 w-4 mr-2" />
          Upload Files
        </button>
      </div>

      <!-- Pagination -->
      <div v-if="media.data.length > 0" class="flex justify-center">
        <Pagination :links="media.links" />
      </div>
    </div>

    <!-- Upload Modal -->
    <MediaUploadModal
      v-if="showUploadModal"
      @close="showUploadModal = false"
      @uploaded="handleUploaded"
    />

    <!-- Create Folder Modal -->
    <CreateFolderModal
      v-if="showCreateFolderModal"
      @close="showCreateFolderModal = false"
      @created="handleFolderCreated"
    />

    <!-- Bulk Move Modal -->
    <BulkMoveModal
      v-if="showBulkMoveModal"
      :selected-items="selectedItems"
      :folders="folders"
      @close="showBulkMoveModal = false"
      @moved="handleBulkMoved"
    />
  </AdminLayout>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AdminLayout from '@/layouts/AdminLayout.vue'
import Icon from '@/components/Icon.vue'
import Pagination from '@/components/Pagination.vue'
import MediaUploadModal from '@/components/MediaUploadModal.vue'
import CreateFolderModal from '@/components/CreateFolderModal.vue'
import BulkMoveModal from '@/components/BulkMoveModal.vue'
import { debounce } from 'lodash'

interface MediaItem {
  id: number
  name: string
  original_name: string
  url: string
  type: string
  mime_type: string
  size: number
  human_size: string
  width?: number
  height?: number
  alt_text?: string
  description?: string
  folder?: string
  is_optimized: boolean
  created_at: string
}

interface Props {
  media: {
    data: MediaItem[]
    links: any[]
  }
  folders: string[]
  stats: {
    total_files: number
    total_size: number
    images: number
    documents: number
    videos: number
    audio: number
  }
  filters: {
    search?: string
    type?: string
    folder?: string
    date_from?: string
    date_to?: string
  }
}

const props = defineProps<Props>()

const filters = ref({ ...props.filters })
const viewMode = ref<'grid' | 'list'>('grid')
const selectedItems = ref<number[]>([])
const activeDropdown = ref<number | null>(null)
const showUploadModal = ref(false)
const showCreateFolderModal = ref(false)
const showBulkMoveModal = ref(false)

const hasFilters = computed(() => {
  return Object.values(filters.value).some(value => value && value !== '')
})

const allSelected = computed(() => {
  return props.media.data.length > 0 && selectedItems.value.length === props.media.data.length
})

const debouncedSearch = debounce(() => {
  applyFilters()
}, 300)

const applyFilters = () => {
  router.get(route('admin.media.index'), filters.value, {
    preserveState: true,
    preserveScroll: true,
  })
}

const selectItem = (id: number) => {
  toggleSelection(id)
}

const toggleSelection = (id: number) => {
  const index = selectedItems.value.indexOf(id)
  if (index > -1) {
    selectedItems.value.splice(index, 1)
  } else {
    selectedItems.value.push(id)
  }
}

const toggleSelectAll = () => {
  if (allSelected.value) {
    selectedItems.value = []
  } else {
    selectedItems.value = props.media.data.map(item => item.id)
  }
}

const toggleDropdown = (itemId: number) => {
  activeDropdown.value = activeDropdown.value === itemId ? null : itemId
}

const viewItem = (item: MediaItem) => {
  router.get(route('admin.media.show', item.id))
  activeDropdown.value = null
}

const editItem = (item: MediaItem) => {
  // Open edit modal or navigate to edit page
  activeDropdown.value = null
}

const copyUrl = async (url: string) => {
  try {
    await navigator.clipboard.writeText(url)
    // Show success toast
  } catch (err) {
    console.error('Failed to copy URL:', err)
  }
  activeDropdown.value = null
}

const deleteItem = (item: MediaItem) => {
  if (confirm(`Are you sure you want to delete "${item.name}"?`)) {
    router.delete(route('admin.media.destroy', item.id), {
      preserveScroll: true,
    })
  }
  activeDropdown.value = null
}

const bulkDelete = () => {
  if (confirm(`Are you sure you want to delete ${selectedItems.value.length} items?`)) {
    router.post(route('admin.media.bulk-delete'), {
      ids: selectedItems.value
    }, {
      preserveScroll: true,
      onSuccess: () => {
        selectedItems.value = []
      }
    })
  }
}

const handleUploaded = () => {
  showUploadModal.value = false
  router.reload({ only: ['media', 'stats'] })
}

const handleFolderCreated = () => {
  showCreateFolderModal.value = false
  router.reload({ only: ['folders'] })
}

const handleBulkMoved = () => {
  showBulkMoveModal.value = false
  selectedItems.value = []
  router.reload({ only: ['media'] })
}

const getFileIcon = (type: string) => {
  switch (type) {
    case 'image': return 'image'
    case 'video': return 'video'
    case 'audio': return 'music'
    case 'document': return 'file-text'
    default: return 'file'
  }
}

const formatBytes = (bytes: number) => {
  const units = ['B', 'KB', 'MB', 'GB', 'TB']
  let size = bytes
  let unitIndex = 0
  
  while (size >= 1024 && unitIndex < units.length - 1) {
    size /= 1024
    unitIndex++
  }
  
  return `${size.toFixed(1)} ${units[unitIndex]}`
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