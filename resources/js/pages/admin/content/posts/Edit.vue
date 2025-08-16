<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    post: any | null;
    statuses: string[];
    categories: { id: number; name: string }[];
    tags: { id: number; name: string }[];
}>();

const form = useForm({
    title: props.post?.title ?? '',
    slug: props.post?.slug ?? '',
    excerpt: props.post?.excerpt ?? '',
    content: props.post?.content ?? '',
    status: props.post?.status ?? props.statuses[0],
    category_id: props.post?.category_id ?? null,
    tags: (props.post?.tags ?? []).map((t: any) => t.id),
    scheduled_at: props.post?.scheduled_at ?? null,
    published_at: props.post?.published_at ?? null,
});
</script>

<template>
    <AdminLayout title="Edit Post">
        <div class="space-y-4 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">{{ props.post ? 'Edit Post' : 'New Post' }}</h1>
                <Link :href="route('admin.content.posts.index')" class="text-sm underline">Back</Link>
            </div>

            <form
                class="grid gap-3"
                @submit.prevent="
                    props.post ? form.put(route('admin.content.posts.update', props.post.id)) : form.post(route('admin.content.posts.store'))
                "
            >
                <input v-model="form.title" type="text" placeholder="Title" class="rounded border p-2" />
                <input v-model="form.slug" type="text" placeholder="Slug (optional)" class="rounded border p-2" />
                <textarea v-model="form.excerpt" placeholder="Excerpt" class="rounded border p-2"></textarea>
                <textarea v-model="form.content" placeholder="Content (markdown / rich text)" class="h-40 rounded border p-2"></textarea>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                    <select v-model="form.status" class="w-full rounded border p-2">
                        <option v-for="s in props.statuses" :key="s" :value="s">{{ s }}</option>
                    </select>
                    <select v-model="form.category_id" class="w-full rounded border p-2">
                        <option :value="null">No category</option>
                        <option v-for="c in props.categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                    <select v-model="form.tags" multiple class="w-full rounded border p-2">
                        <option v-for="t in props.tags" :key="t.id" :value="t.id">{{ t.name }}</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <input v-model="form.scheduled_at" type="datetime-local" class="rounded border p-2" placeholder="Schedule at" />
                    <input v-model="form.published_at" type="datetime-local" class="rounded border p-2" placeholder="Published at" />
                </div>

                <button type="submit" class="w-fit rounded bg-primary px-3 py-2 text-white">Save</button>
            </form>
        </div>
    </AdminLayout>
</template>
