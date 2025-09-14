<template>
  <div class="border border-border rounded-lg">
    <div class="flex items-center justify-between p-4" :class="{ 'bg-muted/50': !item.is_active }">
      <div class="flex items-center space-x-3">
        <div class="flex items-center space-x-2">
          <Icon name="grip-vertical" class="h-4 w-4 text-muted-foreground cursor-move" />
          <Icon v-if="item.icon" :name="item.icon" class="h-4 w-4" />
        </div>
        
        <div>
          <div class="flex items-center space-x-2">
            <span class="font-medium" :class="{ 'text-muted-foreground': !item.is_active }">
              {{ item.name }}
            </span>
            <span v-if="!item.is_active" class="text-xs text-muted-foreground">(Inactive)</span>
          </div>
          <div class="text-sm text-muted-foreground">
            {{ getItemDescription(item) }}
          </div>
        </div>
      </div>

      <div class="flex items-center space-x-2">
        <button
          @click="$emit('edit', item)"
          class="inline-flex items-center justify-center rounded-md h-8 w-8 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
          title="Edit"
        >
          <Icon name="edit" class="h-4 w-4" />
        </button>
        
        <button
          @click="$emit('delete', item.id)"
          class="inline-flex items-center justify-center rounded-md h-8 w-8 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring text-destructive"
          title="Delete"
        >
          <Icon name="trash" class="h-4 w-4" />
        </button>
      </div>
    </div>

    <!-- Children -->
    <div v-if="item.children && item.children.length > 0" class="border-t border-border">
      <div class="pl-8 space-y-2 py-2">
        <NavigationItem
          v-for="child in item.children"
          :key="child.id"
          :item="child"
          :level="level + 1"
          @edit="$emit('edit', $event)"
          @delete="$emit('delete', $event)"
          @reorder="$emit('reorder', $event)"
        />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import Icon from '@/components/Icon.vue'

interface NavigationItem {
  id: number
  name: string
  type: string
  url: string | null
  target: string
  parent_id: number | null
  sort_order: number
  is_active: boolean
  menu_location: string
  css_class: string | null
  icon: string | null
  page_id: number | null
  post_id: number | null
  children?: NavigationItem[]
}

interface Props {
  item: NavigationItem
  level: number
}

const props = defineProps<Props>()

defineEmits<{
  edit: [item: NavigationItem]
  delete: [id: number]
  reorder: [items: any[]]
}>()

const getItemDescription = (item: NavigationItem): string => {
  switch (item.type) {
    case 'page':
      return 'Page Link'
    case 'post':
      return 'Post Link'
    case 'external':
      return `External: ${item.url}`
    case 'custom':
      return `Custom: ${item.url}`
    default:
      return item.type
  }
}
</script>