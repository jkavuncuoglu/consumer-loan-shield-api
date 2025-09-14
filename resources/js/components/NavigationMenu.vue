<template>
  <div class="flex items-center space-x-8 p-4">
    <template v-for="item in items" :key="item.id">
      <div v-if="item.children && item.children.length > 0" class="relative group">
        <button
          class="flex items-center space-x-1 text-sm font-medium text-muted-foreground hover:text-foreground transition-colors"
          :class="item.css_class"
        >
          <Icon v-if="item.icon" :name="item.icon" class="h-4 w-4" />
          <span>{{ item.name }}</span>
          <Icon name="chevron-down" class="h-4 w-4" />
        </button>

        <!-- Dropdown Menu -->
        <div class="absolute left-0 mt-2 w-48 rounded-md shadow-lg bg-background border border-border opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-50">
          <div class="py-1">
            <template v-for="child in item.children" :key="child.id">
              <Link
                v-if="child.is_active"
                :href="child.url"
                :target="child.target"
                class="flex items-center space-x-2 px-4 py-2 text-sm text-muted-foreground hover:text-foreground hover:bg-accent transition-colors"
                :class="child.css_class"
              >
                <Icon v-if="child.icon" :name="child.icon" class="h-4 w-4" />
                <span>{{ child.name }}</span>
              </Link>
            </template>
          </div>
        </div>
      </div>

      <Link
        v-else-if="item.is_active"
        :href="item.url"
        :target="item.target"
        class="flex items-center space-x-1 text-sm font-medium text-muted-foreground hover:text-foreground transition-colors"
        :class="item.css_class"
      >
        <Icon v-if="item.icon" :name="item.icon" class="h-4 w-4" />
        <span>{{ item.name }}</span>
      </Link>
    </template>
  </div>
</template>

<script setup lang="ts">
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
</script>
