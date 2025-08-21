<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { ChevronUpIcon } from 'lucide-vue-next';

interface Props {
  /**
   * Vertical scroll (in px) after which the button becomes visible
   */
  threshold?: number;
  /**
   * Distance from the bottom of the viewport (e.g., '1rem', '16px', '24px')
   */
  bottom?: string;
  /**
   * Distance from the right of the viewport
   */
  right?: string;
  /**
   * Optional aria-label for the button
   */
  ariaLabel?: string;
}

const props = withDefaults(defineProps<Props>(), {
  threshold: 0,
  bottom: '1.25rem', // 20px ~ bottom-5
  right: '1.25rem',  // 20px ~ right-5
  ariaLabel: 'Scroll to top',
});

const isVisible = ref(false);
let ticking = false;

function onScroll() {
  // rAF throttle to avoid running too often
  if (!ticking) {
    ticking = true;
    requestAnimationFrame(() => {
      isVisible.value = window.scrollY > props.threshold;
      ticking = false;
    });
  }
}

function scrollToTop() {
  try {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  } catch {
    // Fallback for very old browsers
    window.scrollTo(0, 0);
  }
}

const styleVars = computed(() => ({
  bottom: props.bottom,
  right: props.right,
}));

onMounted(() => {
  // Use passive listener for performance
  window.addEventListener('scroll', onScroll, { passive: true });
  // Initialize visibility in case we mount on a scrolled page
  isVisible.value = window.scrollY > props.threshold;
});

onBeforeUnmount(() => {
  window.removeEventListener('scroll', onScroll as EventListener);
});
</script>

<template>
  <button
    type="button"
    :aria-label="ariaLabel"
    :title="ariaLabel"
    class="fixed z-40 inline-flex items-center justify-center rounded-sm shadow-md border transition
           h-11 w-11 bg-white/90 text-[#1b1b18] border-[#e5e7eb]
           hover:bg-white dark:bg-[#1f1f1f]/90 dark:text-[#EDEDEC] dark:border-[#3E3E3A]
           focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/50 opacity-35 hover:opacity-100"
    :style="{ bottom: styleVars.bottom, right: styleVars.right, display: isVisible ? 'inline-flex' : 'none', transform: isVisible ? 'scale(1)' : 'scale(0.9)', pointerEvents: isVisible ? 'auto' : 'none' }"
    @click="scrollToTop"
  >
    <ChevronUpIcon :size="20" />
  </button>
</template>

<style scoped>
/**** No additional CSS; positioning is handled by inline style vars to allow custom offsets. ****/
</style>
