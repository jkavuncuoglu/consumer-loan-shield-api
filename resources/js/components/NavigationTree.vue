<template>
  <div class="space-y-2">
    <draggable
      v-model="localItems"
      group="navigation"
      item-key="id"
      handle=".drag-handle"
      @end="onDragEnd"
    >
      <template #item="{ element: item, index }">
        <div class="bg-background border border-border rounded-lg">
          <div class="flex items-center justify-between p-3">
            <div class="flex items-center space-x-3">
              <button class="drag-handle cursor-move text-muted-foreground hover:text-foreground">
                <Icon name="grip-vertical" class="h-4 w-4" />
              </button>
              
              <div class="flex items-center space-x-2">
                <Icon v-if="item.icon" :name="item.icon" class="h-4 w-4 text-muted-foreground" />
                <span class="font-medium text-foreground">{{ item.name }}</span>
                <span
                  v-if="!item.is_active"
                  class="px-2 py-1 text-xs bg-gray-100 text-gray-600 rounded"
                >
                  Inactive
                </span>
              </div>
            </div>

            <div class="flex items-center space-x-2">
              <span class="text-sm text-muted-foreground">
                {{ getItemTypeLabel(item) }}
              </span>
              
              <div class="flex items-center space-x-1">
                <button
                  @click="$emit('edit', item)"
                  class="p-1 text-muted-foreground hover:text-foreground rounded"
                  title="Edit"
                >
                  <Icon name="edit" class="h-4 w-4" />
                </button>
                
                <button
                  @click="$emit('delete', item)"
                  class="p-1 text-red-600 hover:text-red-700 rounded"
                  title="Delete"
                >
                  <Icon name="trash" class="h-4 w-4" />
                </button>
              </div>
            </div>
          </div>

          <!-- Children -->
          <div v-if="item.children && item.children.length > 0" class="pl-8 pb-3 pr-3">
            <NavigationTree
              :items="item.children"
              @edit="$emit('edit', $event)"
              @delete="$emit('delete', $event)"
              @reorder="$emit('reorder', $event)"
            />
          </div>
        </div>
      </template>
    </draggable>
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import draggable from 'vuedraggable'
import Icon from '@/components/Icon.vue'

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
  items: NavigationItem[]
}

const props = defineProps<Props>()

const emit = defineEmits<{
  edit: [item: NavigationItem]
  delete: [item: NavigationItem]
  reorder: [items: Array<{ id: number; sort_order: number; parent_id?: number }>]
}>()

const localItems = ref([...props.items])

watch(() => props.items, (newItems) => {
  localItems.value = [...newItems]
}, { deep: true })

const onDragEnd = () => {
  const reorderedItems = flattenItems(localItems.value).map((item, index) => ({
    id: item.id,
    sort_order: index + 1,
    parent_id: item.parent_id || null,
  }))
  
  emit('reorder', reorderedItems)
}

const flattenItems = (items: NavigationItem[], parentId?: number): Array<NavigationItem & { parent_id?: number }> => {
  let result: Array<NavigationItem & { parent_id?: number }> = []
  
  items.forEach(item => {
    const flatItem = { ...item, parent_id: parentId }
    result.push(flatItem)
    
    if (item.children && item.children.length > 0) {
      result = result.concat(flattenItems(item.children, item.id))
    }
  })
  
  return result
}

const getItemTypeLabel = (item: NavigationItem) => {
  switch (item.type) {
    case 'page':
      return 'Page'
    case 'post':
      return 'Post'
    case 'external':
      return 'External Link'
    case 'custom':
      return 'Custom Link'
    default:
      return item.type
  }
}
</script>