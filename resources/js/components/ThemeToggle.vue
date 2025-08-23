<script setup lang="ts">
import { initializeTheme, updateTheme } from '@/composables/useAppearance';
import { MonitorCogIcon, MoonIcon, SunIcon } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

// Local persistent key
const STORAGE_KEY = 'appearance';

type Appearance = 'light' | 'dark' | 'system';

const appearance = ref<Appearance>('system');

function readStoredAppearance(): Appearance | null {
    if (typeof window === 'undefined') return null;
    const v = window.localStorage.getItem(STORAGE_KEY);
    if (v === 'light' || v === 'dark' || v === 'system') return v as Appearance;
    return null;
}

function storeAppearance(v: Appearance) {
    if (typeof window === 'undefined') return;
    window.localStorage.setItem(STORAGE_KEY, v);
}

function applyAppearance(v: Appearance) {
    appearance.value = v;
    updateTheme(v);
    storeAppearance(v);
}

function cycleAppearance() {
    const order: Appearance[] = ['light', 'dark', 'system'];
    const idx = order.indexOf(appearance.value);
    const next = order[(idx + 1) % order.length];
    applyAppearance(next);
}

onMounted(() => {
    // Initialize system listeners and base theme
    initializeTheme();

    // Sync local state with stored preference (falls back to 'system')
    const saved = readStoredAppearance() ?? 'system';
    appearance.value = saved;
    // Make sure DOM matches current preference on first mount
    updateTheme(saved);
});
</script>

<template>
    <!--
    This component exposes a single root <button>. Any attributes (class, style, etc.)
    passed to <ThemeToggle> will fall through to this button to allow styling variants.
  -->
    <button
        type="button"
        @click="cycleAppearance"
        :title="`Switch theme (current: ${appearance})`"
        class="inline-flex items-center justify-center rounded-full text-[#1b1b18] hover:border hover:border-neutral-200 dark:text-[#EDEDEC] dark:hover:border-neutral-700"
    >
        <SunIcon v-if="appearance === 'light'" :size="12" />
        <MoonIcon v-else-if="appearance === 'dark'" :size="12" />
        <MonitorCogIcon v-else :size="16" />
    </button>
</template>

<style scoped></style>
