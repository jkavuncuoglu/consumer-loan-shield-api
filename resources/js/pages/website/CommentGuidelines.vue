<script setup lang="ts">
import BlogLayout from '@/layouts/BlogLayout.vue';

const props = defineProps<{ snippet?: string }>();
</script>

<template>
    <BlogLayout title="Comment Guidelines">
        <div class="prose dark:prose-invert mx-auto max-w-3xl p-6">
            <h1>Comment Guidelines</h1>
            <p>
                {{
                    props.snippet ||
                    'Be respectful, stay on topic, avoid profanity or hate speech, and do not post links or ads. We moderate for safety and quality.'
                }}
            </p>
            <ul>
                <li>Be respectful and constructive.</li>
                <li>Stay on topic related to the post.</li>
                <li>No harassment, hate speech, or personal attacks.</li>
                <li>No ads, spam, or self-promotional links.</li>
                <li>We may edit or remove comments that violate these rules.</li>
            </ul>
            <p class="text-sm text-muted-foreground">Thank you for helping keep the discussion helpful and safe.</p>
        </div>
    </BlogLayout>
</template>
