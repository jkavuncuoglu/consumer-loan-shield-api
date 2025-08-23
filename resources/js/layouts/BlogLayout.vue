<script setup lang="ts">
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import PageLayout from '@/layouts/PageLayout.vue';
import { computed } from 'vue';

type Crumb = { title: string; href?: string };

const props = defineProps<{
    breadcrumbs?: Crumb[];
}>();

const titleCase = (s: string) =>
    decodeURIComponent(s || '')
        .replace(/[-_]+/g, ' ')
        .replace(/\s+/g, ' ')
        .trim()
        .replace(/\b\w/g, (m) => m.toUpperCase());

const builtCrumbs = computed<Crumb[]>(() => {
    if (props.breadcrumbs && props.breadcrumbs.length) return props.breadcrumbs;

    // Auto-build from current path: /blog/seg1/seg2/...
    const items: Crumb[] = [{ title: 'Home', href: '/' }];

    if (typeof window === 'undefined') {
        // SSR-safe fallback
        items.push({ title: 'Blog' });
        return items;
    }

    const path = window.location.pathname.replace(/^\//, '').replace(/\/$/, '');
    const parts = path.split('/').filter(Boolean);
    const blogIdx = parts.indexOf('blog');

    if (blogIdx === -1) {
        // Not under /blog, just return Home
        return items;
    }

    // Always include Blog
    const uptoBlog = '/' + parts.slice(0, blogIdx + 1).join('/');
    // If there are segments after 'blog', Blog is a link; otherwise it's the current page
    if (parts.length > blogIdx + 1) {
        items.push({ title: 'Blog', href: uptoBlog });
    } else {
        items.push({ title: 'Blog' });
    }

    // Build remaining segments cumulatively
    let acc = uptoBlog;
    for (let i = blogIdx + 1; i < parts.length; i++) {
        acc += '/' + parts[i];
        const isLast = i === parts.length - 1;
        const title = titleCase(parts[i]);
        items.push(isLast ? { title } : { title, href: acc });
    }

    return items;
});
</script>

<template>
    <PageLayout>
        <div class="min-h-screen bg-white text-gray-900 transition-colors dark:bg-[#0b0f17] dark:text-gray-100">
            <main class="mx-auto px-4 py-10">
                <div class="mb-6">
                    <Breadcrumbs :breadcrumbs="builtCrumbs" />
                </div>
                <slot />
            </main>
        </div>
    </PageLayout>
</template>

<style scoped></style>
