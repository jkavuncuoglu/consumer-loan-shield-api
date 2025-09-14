<template>
  <AdminLayout>
    <div class="space-y-6 p-4">
      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-foreground">Edit Template</h1>
          <p class="text-muted-foreground">{{ template.name }}</p>
        </div>
        <div class="flex items-center space-x-2">
          <Link
            :href="route('admin.content.templates.show', template.id)"
            class="inline-flex items-center px-4 py-2 border border-border rounded-md hover:bg-accent transition-colors"
          >
            <Icon name="eye" class="h-4 w-4 mr-2" />
            Preview
          </Link>
          <Link
            :href="route('admin.content.templates.index')"
            class="inline-flex items-center px-4 py-2 border border-border rounded-md hover:bg-accent transition-colors"
          >
            <Icon name="arrow-left" class="h-4 w-4 mr-2" />
            Back to Templates
          </Link>
        </div>
      </div>

      <form @submit.prevent="submit" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <!-- Main Form -->
          <div class="lg:col-span-2 space-y-6">
            <!-- Basic Information -->
            <div class="bg-card border border-border rounded-lg p-6">
              <h2 class="text-lg font-medium text-foreground mb-4">Basic Information</h2>
              
              <div class="space-y-4">
                <div>
                  <label for="name" class="block text-sm font-medium text-foreground mb-2">
                    Template Name *
                  </label>
                  <input
                    id="name"
                    v-model="form.name"
                    type="text"
                    required
                    :disabled="template.is_system"
                    class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-50"
                    :class="{ 'border-red-500': errors.name }"
                  />
                  <p v-if="errors.name" class="mt-1 text-sm text-red-600">{{ errors.name }}</p>
                  <p v-if="template.is_system" class="mt-1 text-sm text-amber-600">
                    System templates cannot be renamed
                  </p>
                </div>

                <div>
                  <label for="description" class="block text-sm font-medium text-foreground mb-2">
                    Description
                  </label>
                  <textarea
                    id="description"
                    v-model="form.description"
                    rows="3"
                    class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                    :class="{ 'border-red-500': errors.description }"
                  ></textarea>
                  <p v-if="errors.description" class="mt-1 text-sm text-red-600">{{ errors.description }}</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <div>
                    <label for="type" class="block text-sm font-medium text-foreground mb-2">
                      Template Type *
                    </label>
                    <select
                      id="type"
                      v-model="form.type"
                      required
                      :disabled="template.is_system"
                      class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-50"
                    >
                      <option value="">Select type...</option>
                      <option v-for="(label, value) in types" :key="value" :value="value">
                        {{ label }}
                      </option>
                    </select>
                    <p v-if="errors.type" class="mt-1 text-sm text-red-600">{{ errors.type }}</p>
                  </div>

                  <div>
                    <label for="category" class="block text-sm font-medium text-foreground mb-2">
                      Category
                    </label>
                    <input
                      id="category"
                      v-model="form.category"
                      type="text"
                      list="categories"
                      class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                      :class="{ 'border-red-500': errors.category }"
                    />
                    <datalist id="categories">
                      <option v-for="category in categories" :key="category" :value="category" />
                    </datalist>
                    <p v-if="errors.category" class="mt-1 text-sm text-red-600">{{ errors.category }}</p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Template Content -->
            <div class="bg-card border border-border rounded-lg p-6">
              <h2 class="text-lg font-medium text-foreground mb-4">Template Content</h2>
              
              <div>
                <label for="content" class="block text-sm font-medium text-foreground mb-2">
                  Content *
                </label>
                <textarea
                  id="content"
                  v-model="form.content"
                  rows="15"
                  required
                  placeholder="Enter your template content here. Use {{variable_name}} for dynamic content."
                  class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary font-mono text-sm"
                  :class="{ 'border-red-500': errors.content }"
                ></textarea>
                <p v-if="errors.content" class="mt-1 text-sm text-red-600">{{ errors.content }}</p>
                <p class="mt-1 text-sm text-muted-foreground">
                  Use {{variable_name}} syntax for dynamic content that can be replaced when using the template.
                </p>
              </div>
            </div>

            <!-- Template Fields Schema -->
            <div class="bg-card border border-border rounded-lg p-6">
              <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-medium text-foreground">Template Fields</h2>
                <button
                  type="button"
                  @click="addField"
                  class="inline-flex items-center px-3 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors"
                >
                  <Icon name="plus" class="h-4 w-4 mr-2" />
                  Add Field
                </button>
              </div>

              <div v-if="form.fields_schema.length === 0" class="text-center py-8 text-muted-foreground">
                <Icon name="form-input" class="h-8 w-8 mx-auto mb-2" />
                <p>No fields defined. Add fields to make your template dynamic.</p>
              </div>

              <div v-else class="space-y-4">
                <div
                  v-for="(field, index) in form.fields_schema"
                  :key="index"
                  class="border border-border rounded-lg p-4"
                >
                  <div class="flex items-center justify-between mb-3">
                    <h3 class="font-medium text-foreground">Field {{ index + 1 }}</h3>
                    <button
                      type="button"
                      @click="removeField(index)"
                      class="text-red-600 hover:text-red-700"
                    >
                      <Icon name="trash" class="h-4 w-4" />
                    </button>
                  </div>

                  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                      <label class="block text-sm font-medium text-foreground mb-1">
                        Field Name *
                      </label>
                      <input
                        v-model="field.name"
                        type="text"
                        required
                        placeholder="e.g., title, description"
                        class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                      />
                    </div>

                    <div>
                      <label class="block text-sm font-medium text-foreground mb-1">
                        Field Type *
                      </label>
                      <select
                        v-model="field.type"
                        required
                        class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                      >
                        <option value="text">Text</option>
                        <option value="textarea">Textarea</option>
                        <option value="email">Email</option>
                        <option value="url">URL</option>
                        <option value="number">Number</option>
                        <option value="select">Select</option>
                        <option value="checkbox">Checkbox</option>
                        <option value="radio">Radio</option>
                        <option value="date">Date</option>
                        <option value="datetime">DateTime</option>
                      </select>
                    </div>

                    <div>
                      <label class="block text-sm font-medium text-foreground mb-1">
                        Label *
                      </label>
                      <input
                        v-model="field.label"
                        type="text"
                        required
                        placeholder="e.g., Page Title"
                        class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                      />
                    </div>
                  </div>

                  <div class="mt-3 flex items-center space-x-4">
                    <label class="flex items-center space-x-2">
                      <input
                        v-model="field.required"
                        type="checkbox"
                        class="rounded border-border text-primary focus:ring-primary"
                      />
                      <span class="text-sm text-foreground">Required</span>
                    </label>
                  </div>

                  <!-- Options for select/radio fields -->
                  <div v-if="field.type === 'select' || field.type === 'radio'" class="mt-3">
                    <label class="block text-sm font-medium text-foreground mb-1">
                      Options (one per line)
                    </label>
                    <textarea
                      v-model="field.optionsText"
                      rows="3"
                      placeholder="Option 1&#10;Option 2&#10;Option 3"
                      class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                      @input="updateFieldOptions(field)"
                    ></textarea>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Sidebar -->
          <div class="space-y-6">
            <!-- Preview Image -->
            <div class="bg-card border border-border rounded-lg p-6">
              <h2 class="text-lg font-medium text-foreground mb-4">Preview Image</h2>
              
              <div class="space-y-4">
                <div
                  class="border-2 border-dashed border-border rounded-lg p-6 text-center"
                  :class="{ 'border-primary': dragOver }"
                  @dragover.prevent="dragOver = true"
                  @dragleave.prevent="dragOver = false"
                  @drop.prevent="handleDrop"
                >
                  <div v-if="previewImage || template.preview_image_url">
                    <img 
                      :src="previewImage || template.preview_image_url" 
                      alt="Preview" 
                      class="max-w-full h-32 mx-auto rounded" 
                    />
                    <button
                      type="button"
                      @click="removePreviewImage"
                      class="mt-2 text-sm text-red-600 hover:text-red-700"
                    >
                      Remove Image
                    </button>
                  </div>
                  <div v-else>
                    <Icon name="image" class="h-8 w-8 mx-auto mb-2 text-muted-foreground" />
                    <p class="text-sm text-muted-foreground mb-2">
                      Drag and drop an image here, or click to select
                    </p>
                    <input
                      ref="fileInput"
                      type="file"
                      accept="image/*"
                      class="hidden"
                      @change="handleFileSelect"
                    />
                    <button
                      type="button"
                      @click="$refs.fileInput.click()"
                      class="text-sm text-primary hover:text-primary/80"
                    >
                      Choose File
                    </button>
                  </div>
                </div>
                <p v-if="errors.preview_image" class="text-sm text-red-600">{{ errors.preview_image }}</p>
              </div>
            </div>

            <!-- Tags -->
            <div class="bg-card border border-border rounded-lg p-6">
              <h2 class="text-lg font-medium text-foreground mb-4">Tags</h2>
              
              <div class="space-y-3">
                <div class="flex flex-wrap gap-2">
                  <span
                    v-for="(tag, index) in form.tags"
                    :key="index"
                    class="inline-flex items-center px-2 py-1 bg-secondary text-secondary-foreground rounded text-sm"
                  >
                    {{ tag }}
                    <button
                      type="button"
                      @click="removeTag(index)"
                      class="ml-1 text-secondary-foreground/60 hover:text-secondary-foreground"
                    >
                      <Icon name="x" class="h-3 w-3" />
                    </button>
                  </span>
                </div>
                
                <div class="flex space-x-2">
                  <input
                    v-model="newTag"
                    type="text"
                    placeholder="Add tag..."
                    class="flex-1 px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
                    @keydown.enter.prevent="addTag"
                  />
                  <button
                    type="button"
                    @click="addTag"
                    class="px-3 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors"
                  >
                    Add
                  </button>
                </div>
              </div>
            </div>

            <!-- Settings -->
            <div class="bg-card border border-border rounded-lg p-6">
              <h2 class="text-lg font-medium text-foreground mb-4">Settings</h2>
              
              <div class="space-y-3">
                <label class="flex items-center space-x-2">
                  <input
                    v-model="form.is_active"
                    type="checkbox"
                    :disabled="template.is_system"
                    class="rounded border-border text-primary focus:ring-primary disabled:opacity-50"
                  />
                  <span class="text-sm text-foreground">Active</span>
                </label>
                <p v-if="template.is_system" class="text-sm text-amber-600">
                  System templates are always active
                </p>
              </div>
            </div>

            <!-- Actions -->
            <div class="bg-card border border-border rounded-lg p-6">
              <div class="space-y-3">
                <button
                  type="submit"
                  :disabled="processing"
                  class="w-full inline-flex justify-center items-center px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 disabled:opacity-50 transition-colors"
                >
                  <Icon v-if="processing" name="loader" class="h-4 w-4 mr-2 animate-spin" />
                  Update Template
                </button>
                
                <Link
                  :href="route('admin.content.templates.index')"
                  class="w-full inline-flex justify-center items-center px-4 py-2 border border-border rounded-md hover:bg-accent transition-colors"
                >
                  Cancel
                </Link>
              </div>
            </div>
          </div>
        </div>
      </form>
    </div>
  </AdminLayout>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useForm, Link } from '@inertiajs/vue3'
import AdminLayout from '@/layouts/AdminLayout.vue'
import Icon from '@/components/Icon.vue'

interface Template {
  id: number
  name: string
  description?: string
  type: string
  content: string
  fields_schema?: Array<{
    name: string
    type: string
    label: string
    required: boolean
    options?: string[]
  }>
  preview_image_url?: string
  category?: string
  tags?: string[]
  is_active: boolean
  is_system: boolean
}

interface Props {
  template: Template
  types: Record<string, string>
  categories: string[]
  errors?: Record<string, string>
}

const props = defineProps<Props>()

const form = useForm({
  name: props.template.name,
  description: props.template.description || '',
  type: props.template.type,
  content: props.template.content,
  fields_schema: [] as Array<{
    name: string
    type: string
    label: string
    required: boolean
    options?: string[]
    optionsText?: string
  }>,
  preview_image: null as File | null,
  category: props.template.category || '',
  tags: [...(props.template.tags || [])],
  is_active: props.template.is_active,
})

const processing = ref(false)
const previewImage = ref<string | null>(null)
const dragOver = ref(false)
const newTag = ref('')
const errors = ref(props.errors || {})

onMounted(() => {
  // Initialize fields schema with optionsText for editing
  if (props.template.fields_schema) {
    form.fields_schema = props.template.fields_schema.map(field => ({
      ...field,
      optionsText: field.options ? field.options.join('\n') : '',
    }))
  }
})

const addField = () => {
  form.fields_schema.push({
    name: '',
    type: 'text',
    label: '',
    required: false,
    optionsText: '',
  })
}

const removeField = (index: number) => {
  form.fields_schema.splice(index, 1)
}

const updateFieldOptions = (field: any) => {
  if (field.optionsText) {
    field.options = field.optionsText.split('\n').filter((option: string) => option.trim())
  } else {
    field.options = []
  }
}

const handleFileSelect = (event: Event) => {
  const file = (event.target as HTMLInputElement).files?.[0]
  if (file) {
    form.preview_image = file
    const reader = new FileReader()
    reader.onload = (e) => {
      previewImage.value = e.target?.result as string
    }
    reader.readAsDataURL(file)
  }
}

const handleDrop = (event: DragEvent) => {
  dragOver.value = false
  const file = event.dataTransfer?.files[0]
  if (file && file.type.startsWith('image/')) {
    form.preview_image = file
    const reader = new FileReader()
    reader.onload = (e) => {
      previewImage.value = e.target?.result as string
    }
    reader.readAsDataURL(file)
  }
}

const removePreviewImage = () => {
  form.preview_image = null
  previewImage.value = null
}

const addTag = () => {
  if (newTag.value.trim() && !form.tags.includes(newTag.value.trim())) {
    form.tags.push(newTag.value.trim())
    newTag.value = ''
  }
}

const removeTag = (index: number) => {
  form.tags.splice(index, 1)
}

const submit = () => {
  processing.value = true
  
  // Clean up fields schema before submitting
  const cleanedSchema = form.fields_schema.map(field => {
    const { optionsText, ...cleanField } = field
    return cleanField
  })
  
  form.fields_schema = cleanedSchema
  
  form.post(route('admin.content.templates.update', props.template.id), {
    onFinish: () => {
      processing.value = false
    },
  })
}
</script>