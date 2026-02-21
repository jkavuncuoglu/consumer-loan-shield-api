<template>
  <div class="fixed inset-0 z-50 flex items-center justify-center">
    <div class="fixed inset-0 bg-black/50" @click="$emit('close')"></div>
    <div class="relative bg-card p-6 rounded-lg shadow-lg w-96">
      <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold">Create Folder</h3>
        <button @click="$emit('close')" class="text-muted-foreground hover:text-foreground">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
          </svg>
        </button>
      </div>

      <form @submit.prevent="createFolder">
        <div class="mb-4">
          <label class="block text-sm font-medium mb-2">Folder Name</label>
          <input
            v-model="folderName"
            type="text"
            class="w-full px-3 py-2 border border-border rounded-md focus:outline-none focus:ring-2 focus:ring-primary"
            placeholder="Enter folder name"
            required
          />
        </div>

        <div class="flex justify-end space-x-2">
          <button
            type="button"
            @click="$emit('close')"
            class="px-4 py-2 text-muted-foreground border border-border rounded-md hover:bg-accent"
          >
            Cancel
          </button>
          <button
            type="submit"
            class="px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90"
          >
            Create Folder
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'

defineEmits<{
  close: []
  folderCreated: [name: string]
}>()

const folderName = ref('')

const createFolder = () => {
  if (folderName.value.trim()) {
    // Emit folder creation event
    console.log('Creating folder:', folderName.value)
    // In a real implementation, you would call an API here
    // For now, just close the modal
    folderName.value = ''
    // $emit('folderCreated', folderName.value)
    // $emit('close')
  }
}
</script>