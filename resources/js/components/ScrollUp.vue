<script setup lang="ts">
import { ChevronUpIcon } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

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
    right: '1.25rem', // 20px ~ right-5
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
        class="fixed z-40 inline-flex h-11 w-11 items-center justify-center rounded-sm border border-[#e5e7eb] bg-white/90 text-[#1b1b18] opacity-35 shadow-md transition hover:bg-white hover:opacity-100 focus-visible:ring-2 focus-visible:ring-emerald-500/50 focus-visible:outline-none dark:border-[#3E3E3A] dark:bg-[#1f1f1f]/90 dark:text-[#EDEDEC]"
        :style="{
            bottom: styleVars.bottom,
            right: styleVars.right,
            display: isVisible ? 'inline-flex' : 'none',
            transform: isVisible ? 'scale(1)' : 'scale(0.9)',
            pointerEvents: isVisible ? 'auto' : 'none',
        }"
        @click="scrollToTop"
    >
        <ChevronUpIcon :size="20" />
    </button>
</template>

<style scoped>
/**** No additional CSS; positioning is handled by inline style vars to allow custom offsets. ****/
</style>
