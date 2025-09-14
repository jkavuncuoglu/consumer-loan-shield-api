<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { computed } from 'vue'

interface PaginationData {
  current_page: number
  last_page: number
  per_page?: number
  total?: number
  from?: number
  to?: number
}

const props = defineProps<{ pagination: PaginationData }>()

const canPrev = computed(() => (props.pagination?.current_page || 1) > 1)
const canNext = computed(() => (props.pagination?.current_page || 1) < (props.pagination?.last_page || 1))

function goTo(page: number) {
  if (page < 1 || page > (props.pagination?.last_page || 1)) return
  const url = new URL(window.location.href)
  url.searchParams.set('page', String(page))
  // Preserve existing filters in query string by navigating to full URL
  router.visit(url.toString(), { method: 'get', preserveState: true, replace: true, preserveScroll: true })
}
</script>

<template>
  <div class="flex items-center justify-between gap-2 text-sm">
    <div class="text-muted-foreground">
      <template v-if="pagination.from != null && pagination.to != null && pagination.total != null">
        Showing {{ pagination.from }}–{{ pagination.to }} of {{ pagination.total }}
      </template>
      <template v-else>
        Page {{ pagination.current_page }} of {{ pagination.last_page }}
      </template>
    </div>
    <div class="flex items-center gap-2">
      <button
        type="button"
        class="rounded border px-3 py-1 disabled:opacity-50"
        :disabled="!canPrev"
        @click="goTo(pagination.current_page - 1)"
      >
        Previous
      </button>
      <button
        type="button"
        class="rounded border px-3 py-1 disabled:opacity-50"
        :disabled="!canNext"
        @click="goTo(pagination.current_page + 1)"
      >
        Next
      </button>
    </div>
  </div>
</template>
