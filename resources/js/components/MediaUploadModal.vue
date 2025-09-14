<template>
  <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
    <div class="bg-card border border-border rounded-lg w-full max-w-2xl mx-4 max-h-[90vh] overflow-hidden">
      <div class="flex items-center justify-between p-6 border-b border-border">
        <h2 class="text-lg font-semibold text-foreground">Upload Files</h2>
        <button
          @click="$emit('close')"
          class="text-muted-foreground hover:text-foreground"
        >
          <Icon name="x" class="h-5 w-5" />
        </button>
      </div>

      <div class="p-6 space-y-6">
        <!-- Upload Area -->
        <div
          class="border-2 border-dashed border-border rounded-lg p-8 text-center transition-colors"
          :class="{
            'border-primary bg-primary/5': dragOver,
            'border-green-500 bg-green-50': uploadComplete
          }"
          @dragover.prevent="dragOver = true"
          @dragleave.prevent="dragOver = false"
          @drop.prevent="handleDrop"
        >
          <div v-if="!uploading && !uploadComplete">
            <Icon name="upload-cloud" class="h-12 w-12 mx-auto mb-4 text-muted-foreground" />
            <h3 class="text-lg font-medium text-foreground mb-2">
              Drop files here or click to browse
            </h3>
            <p class="text-muted-foreground mb-4">
              Support for images, documents, videos, and audio files up to 50MB each
            </p>
            <input
              ref="fileInput"
              type="file"
              multiple
              accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
              class="hidden"
              @change="handleFileSelect"
            />
            <button
              @click="$refs.fileInput.click()"
              class="inline-flex items-center px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors"
            >
              <Icon name="folder-open" class="h-4 w-4 mr-2" />
              Choose Files
            </button>
          </div>

          <div v-else-if="uploading" class="space-y-4">
            <Icon name="loader" class="h-12 w-12 mx-auto animate-spin text-primary" />
            <h3 class="text-lg font-medium text-foreground">Uploading files...</h3>
            <div class="w-full bg-muted rounded-full h-2">
              <div
                class="bg-primary h-2 rounded-full transition-all duration-300"
                :style="{ width: `${uploadProgress}%` }"
              ></div>
            </div>
            <p class="text-sm text-muted-foreground">
              {{ uploadedCount }} of {{ totalFiles }} files uploaded
            </p>
          </div>

          <div v-else class="space-y-4">
            <Icon name="check-circle" class="h-12 w-12 mx-auto text-green-500" />
            <h3 class="text-lg font-medium text-foreground">Upload Complete!</h3>
            <p class="text-muted-foreground">
              {{ uploadedCount }} files uploaded successfully
            </p>
          </div>
        </div>

        <!-- Upload Options -->
        <div v-if="!uploading && !uploadComplete" class="space-y-4">
          <div>
            <label for="folder" class="block text-sm font-medium text-foreground mb-2">
              Folder
            </label>
            <input
              id="folder"
              v-model="uploadOptions.folder"
              type="text"
              placeholder="e.g., images, documents"
              class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
            />
            <p class="mt-1 text-sm text-muted-foreground">
              Leave empty to upload to the root folder
            </p>
          </div>

          <div>
            <label for="alt_text" class="block text-sm font-medium text-foreground mb-2">
              Alt Text (for images)
            </label>
            <input
              id="alt_text"
              v-model="uploadOptions.alt_text"
              type="text"
              placeholder="Describe the image for accessibility"
              class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
            />
          </div>
        </div>

        <!-- Selected Files Preview -->
        <div v-if="selectedFiles.length > 0 && !uploading && !uploadComplete" class="space-y-2">
          <h4 class="font-medium text-foreground">Selected Files ({{ selectedFiles.length }})</h4>
          <div class="max-h-40 overflow-y-auto space-y-2">
            <div
              v-for="(file, index) in selectedFiles"
              :key="index"
              class="flex items-center justify-between p-2 bg-muted rounded"
            >
              <div class="flex items-center space-x-2">
                <Icon :name="getFileIcon(file.type)" class="h-4 w-4 text-muted-foreground" />
                <span class="text-sm">{{ file.name }}</span>
                <span class="text-xs text-muted-foreground">({{ formatFileSize(file.size) }})</span>
              </div>
              <button
                @click="removeFile(index)"
                class="text-red-600 hover:text-red-700"
              >
                <Icon name="x" class="h-4 w-4" />
              </button>
            </div>
          </div>
        </div>

        <!-- Error Messages -->
        <div v-if="errors.length > 0" class="space-y-2">
          <h4 class="font-medium text-red-600">Upload Errors</h4>
          <div class="space-y-1">
            <p
              v-for="(error, index) in errors"
              :key="index"
              class="text-sm text-red-600"
            >
              {{ error }}
            </p>
          </div>
        </div>
      </div>

      <!-- Actions -->
      <div class="flex items-center justify-end space-x-2 p-6 border-t border-border">
        <button
          v-if="uploadComplete"
          @click="$emit('uploaded')"
          class="px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors"
        >
          Done
        </button>
        <template v-else>
          <button
            @click="$emit('close')"
            class="px-4 py-2 border border-border rounded-md hover:bg-accent transition-colors"
            :disabled="uploading"
          >
            Cancel
          </button>
          <button
            @click="uploadFiles"
            :disabled="selectedFiles.length === 0 || uploading"
            class="px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 disabled:opacity-50 transition-colors"
          >
            <Icon v-if="uploading" name="loader" class="h-4 w-4 mr-2 animate-spin" />
            Upload {{ selectedFiles.length }} {{ selectedFiles.length === 1 ? 'File' : 'Files' }}
          </button>
        </template>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import Icon from '@/components/Icon.vue'

defineEmits<{
  close: []
  uploaded: []
}>()

const fileInput = ref<HTMLInputElement>()
const selectedFiles = ref<File[]>([])
const dragOver = ref(false)
const uploading = ref(false)
const uploadComplete = ref(false)
const uploadProgress = ref(0)
const uploadedCount = ref(0)
const totalFiles = ref(0)
const errors = ref<string[]>([])

const uploadOptions = reactive({
  folder: '',
  alt_text: '',
})

const handleFileSelect = (event: Event) => {
  const files = Array.from((event.target as HTMLInputElement).files || [])
  addFiles(files)
}

const handleDrop = (event: DragEvent) => {
  dragOver.value = false
  const files = Array.from(event.dataTransfer?.files || [])
  addFiles(files)
}

const addFiles = (files: File[]) => {
  const validFiles = files.filter(file => {
    // Check file size (50MB limit)
    if (file.size > 50 * 1024 * 1024) {
      errors.value.push(`${file.name} is too large (max 50MB)`)
      return false
    }
    return true
  })

  selectedFiles.value = [...selectedFiles.value, ...validFiles]
}

const removeFile = (index: number) => {
  selectedFiles.value.splice(index, 1)
}

const uploadFiles = async () => {
  if (selectedFiles.value.length === 0) return

  uploading.value = true
  uploadProgress.value = 0
  uploadedCount.value = 0
  totalFiles.value = selectedFiles.value.length
  errors.value = []

  const formData = new FormData()
  selectedFiles.value.forEach(file => {
    formData.append('files[]', file)
  })

  if (uploadOptions.folder) {
    formData.append('folder', uploadOptions.folder)
  }

  if (uploadOptions.alt_text) {
    formData.append('alt_text', uploadOptions.alt_text)
  }

  try {
    const response = await fetch(route('admin.media.store'), {
      method: 'POST',
      body: formData,
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      },
    })

    if (response.ok) {
      uploadComplete.value = true
      uploadedCount.value = selectedFiles.value.length
      uploadProgress.value = 100
    } else {
      const errorData = await response.json()
      errors.value.push(errorData.error || 'Upload failed')
    }
  } catch (error) {
    errors.value.push('Network error occurred during upload')
  } finally {
    uploading.value = false
  }
}

const getFileIcon = (type: string) => {
  if (type.startsWith('image/')) return 'image'
  if (type.startsWith('video/')) return 'video'
  if (type.startsWith('audio/')) return 'music'
  if (type === 'application/pdf') return 'file-text'
  return 'file'
}

const formatFileSize = (bytes: number) => {
  const units = ['B', 'KB', 'MB', 'GB']
  let size = bytes
  let unitIndex = 0
  
  while (size >= 1024 && unitIndex < units.length - 1) {
    size /= 1024
    unitIndex++
  }
  
  return `${size.toFixed(1)} ${units[unitIndex]}`
}
</script>