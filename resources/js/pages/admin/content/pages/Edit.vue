<template>
  <ContentEdit :entity="page" :templates="templates" :errors="errors" type="pages" />
</template>

<script setup lang="ts">
import ContentEdit from '@/pages/admin/content/shared/ContentEdit.vue'

interface Page {
  id: number
  title: string
  slug: string
  content: string
  excerpt?: string
  status: string
  meta_title?: string
  meta_description?: string
  meta_keywords?: string
  canonical_url?: string
  template: string
  is_homepage: boolean
  author?: {
    name: string
  }
  created_at: string
  updated_at: string
  published_at?: string
  deleted_at?: string
}

interface Props {
  page: Page
  templates: Record<string, string>
  errors?: Record<string, string>
}

defineProps<Props>()
</script>
