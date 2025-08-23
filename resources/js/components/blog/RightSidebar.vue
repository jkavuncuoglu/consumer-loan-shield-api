<script setup lang="ts">
import CategoriesCard from '@/components/blog/sidebar/CategoriesCard.vue';
import FeaturedGuideCard from '@/components/blog/sidebar/FeaturedGuideCard.vue';
import LoanCalculatorCard from '@/components/blog/sidebar/LoanCalculatorCard.vue';
import NewsletterSignupCard from '@/components/blog/sidebar/NewsletterSignupCard.vue';
import PopularPostsCard from '@/components/blog/sidebar/PopularPostsCard.vue';
import SearchCard from '@/components/blog/sidebar/SearchCard.vue';
import TagsCard from '@/components/blog/sidebar/TagsCard.vue';
import TestimonialsTrustCard from '@/components/blog/sidebar/TestimonialsTrustCard.vue';
import { computed } from 'vue';

type TagView = { id: number; name: string; slug: string; posts_count: number };

const props = defineProps<{
    query: string;
    flatCategories: Array<{ node: any; depth: number }>;
    expanded: Set<number>;
    tags: TagView[];
    popularPosts?: Array<{ id: number | string; title: string; slug: string }>;
}>();

const emit = defineEmits<{
    (e: 'update:query', value: string): void;
    (e: 'submit-search'): void;
    (e: 'reset-search'): void;
    (e: 'toggle-expand', id: number): void;
    (e: 'filter-category', slug: string): void;
}>();

const modelQuery = computed({
    get: () => props.query,
    set: (val: string) => emit('update:query', val),
});
</script>

<template>
    <!-- Right sidebar -->
    <aside class="sticky top-6 space-y-6">
        <SearchCard v-model:query="modelQuery" @submit-search="emit('submit-search')" @reset-search="emit('reset-search')" />
        <CategoriesCard
            :flat-categories="flatCategories"
            :expanded="expanded"
            @toggle-expand="(id: number) => emit('toggle-expand', id)"
            @filter-category="(slug: string) => emit('filter-category', slug)"
        />
        <TagsCard :tags="tags" />
        <PopularPostsCard :posts="popularPosts" />
        <FeaturedGuideCard />
        <LoanCalculatorCard />
        <NewsletterSignupCard />
        <TestimonialsTrustCard />
    </aside>
</template>
