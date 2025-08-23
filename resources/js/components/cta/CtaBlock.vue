<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    cta: {
        id: number;
        slug: string;
        title: string;
        description?: string | null;
        type: 'button' | 'banner' | 'inline' | 'sidebar';
        cta_text?: string | null;
        cta_url?: string | null;
        image?: string | null;
        position?: 'top' | 'middle' | 'bottom' | 'sidebar' | 'custom';
    };
    trackingEnabled?: boolean;
}>();

const isSidebar = computed(() => props.cta.type === 'sidebar');
const isBanner = computed(() => props.cta.type === 'banner');
const isButton = computed(() => props.cta.type === 'button');
const isInline = computed(() => props.cta.type === 'inline');

function onClick() {
    if (!props.trackingEnabled) return;
    try {
        navigator.sendBeacon?.(`/api/ctas/${props.cta.id}/click`);
    } catch {}
}
</script>

<template>
    <div
        class="cta-block"
        :class="[
            isSidebar ? 'rounded border bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900' : '',
            isBanner ? 'rounded bg-indigo-50 p-6 text-indigo-900 dark:bg-indigo-900/30 dark:text-indigo-100' : '',
            isInline ? 'inline-flex items-center gap-3 py-2' : '',
            isButton ? 'my-4' : '',
        ]"
    >
        <div v-if="cta.image && (isBanner || isSidebar)" class="mb-3">
            <img :src="cta.image" :alt="cta.title" class="h-auto max-w-full rounded" />
        </div>
        <div v-if="cta.title" class="mb-2 font-semibold" :class="isInline ? 'text-sm' : 'text-base'">{{ cta.title }}</div>
        <div v-if="cta.description" class="mb-3 text-sm text-gray-700 dark:text-gray-300" v-html="cta.description"></div>

        <div v-if="cta.cta_url && (cta.cta_text || isBanner || isInline || isSidebar)">
            <a
                :href="cta.cta_url"
                target="_blank"
                rel="nofollow sponsored noopener"
                @click="onClick"
                :class="[
                    isButton || isBanner
                        ? 'inline-block rounded bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700'
                        : isInline
                          ? 'text-indigo-600 hover:underline'
                          : isSidebar
                            ? 'inline-block rounded bg-indigo-600 px-3 py-2 text-white hover:bg-indigo-700'
                            : '',
                ]"
            >
                {{ cta.cta_text || 'Learn more' }}
            </a>
        </div>
    </div>
</template>

<style scoped>
.cta-block {
    width: 100%;
}
</style>
