<template>
  <div class="space-y-1">
    <template v-for="item in items" :key="item.id">
      <div v-if="item.is_active">
        <div v-if="item.children && item.children.length > 0">
          <button
            @click="toggleSubmenu(item.id)"
            class="flex items-center justify-between w-full px-3 py-2 text-base font-medium text-muted-foreground hover:text-foreground hover:bg-accent rounded-md transition-colors"
            :class="item.css_class"
          >
            <div class="flex items-center space-x-2">
              <Icon v-if="item.icon" :name="item.icon" class="h-5 w-5" />
              <span>{{ item.name }}</span>
            </div>
            <Icon 
              name="chevron-down" 
              class="h-4 w-4 transition-transform"
              :class="{ 'rotate-180': openSubmenus.includes(item.id) }"
            />
          </button>

          <!-- Submenu -->
          <div v-if="openSubmenus.includes(item.id)" class="ml-4 mt-1 space-y-1">
            <template v-for="child in item.children" :key="child.id">
              <Link
                v-if="child.is_active"
                :href="child.url"
                :target="child.target"
                @click="$emit('close')"
                class="flex items-center space-x-2 px-3 py-2 text-sm text-muted-foreground hover:text-foreground hover:bg-accent rounded-md transition-colors"
                :class="child.css_class"
              >
                <Icon v-if="child.icon" :name="child.icon" class="h-4 w-4" />
                <span>{{ child.name }}</span>
              </Link>
            </template>
          </div>
        </div>

        <Link
          v-else
          :href="item.url"
          :target="item.target"
          @click="$emit('close')"
          class="flex items-center space-x-2 px-3 py-2 text-base font-medium text-muted-foreground hover:text-foreground hover:bg-accent rounded-md transition-colors"
          :class="item.css_class"
        >
          <Icon v-if="item.icon" :name="item.icon" class="h-5 w-5" />
          <span>{{ item.name }}</span>
        </Link>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import Icon from '@/components/Icon.vue'

interface NavigationItem {
  id: number
  name: string
  url: string
  target: string
  css_class?: string
  icon?: string
  is_active: boolean
  type: string
  children?: NavigationItem[]
}

interface Props {
  items: NavigationItem[]
}

const props = defineProps<Props>()
const emit = defineEmits<{
  close: []
}>()

const openSubmenus = ref<number[]>([])

const toggleSubmenu = (itemId: number) => {
  const index = openSubmenus.value.indexOf(itemId)
  if (index > -1) {
    openSubmenus.value.splice(index, 1)
  } else {
    openSubmenus.value.push(itemId)
  }
}
</script>