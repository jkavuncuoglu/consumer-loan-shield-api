<script setup lang="ts">
import { ref, onMounted, onBeforeUnmount } from 'vue';

const props = defineProps<{ label?: string }>();
const open = ref(false);

function toggle(e: MouseEvent) {
  e.stopPropagation();
  open.value = !open.value;
}

function onDocClick() {
  if (open.value) open.value = false;
}

onMounted(() => document.addEventListener('click', onDocClick));
onBeforeUnmount(() => document.removeEventListener('click', onDocClick));
</script>

<template>
  <span class="relative inline-flex items-center align-middle select-none">
    <button type="button"
            class="ml-1 inline-flex h-5 w-5 items-center justify-center rounded-full border border-zinc-300 bg-white text-xs text-zinc-700 hover:bg-zinc-50 focus:outline-none focus:ring-2 focus:ring-emerald-400 dark:bg-zinc-800 dark:text-zinc-200 dark:border-zinc-700"
            :aria-label="props.label || 'Info'"
            @click.stop="toggle">
      ⓘ
    </button>
    <div v-if="open"
         class="absolute z-50 mt-2 w-72 max-w-[80vw] rounded-md border border-zinc-200 bg-white p-3 text-sm text-zinc-800 shadow-lg dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
         role="dialog"
         @click.stop>
      <slot />
    </div>
  </span>
</template>

<style scoped>
/***** simple popover arrow *****/
.divider { height: 1px; background: rgba(0,0,0,0.06); }
</style>
