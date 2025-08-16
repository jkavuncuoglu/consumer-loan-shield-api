<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';

const props = defineProps<{ category: any | null }>();

const form = useForm({
    name: props.category?.name ?? '',
    slug: props.category?.slug ?? '',
    description: props.category?.description ?? '',
    meta_title: props.category?.meta_title ?? '',
    meta_description: props.category?.meta_description ?? '',
    meta_keywords: props.category?.meta_keywords ?? '',
    canonical_url: props.category?.canonical_url ?? '',
});
</script>

<template>
    <AdminLayout title="Edit Category">
        <div class="space-y-4 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">{{ props.category ? 'Edit Category' : 'New Category' }}</h1>
                <Link :href="route('admin.content.categories.index')" class="text-sm underline">Back</Link>
            </div>

            <form
                class="grid gap-3"
                @submit.prevent="
                    props.category
                        ? form.put(route('admin.content.categories.update', props.category.id))
                        : form.post(route('admin.content.categories.store'))
                "
            >
                <input v-model="form.name" type="text" placeholder="Name" class="rounded border p-2" />
                <input v-model="form.slug" type="text" placeholder="Slug (optional)" class="rounded border p-2" />
                <textarea v-model="form.description" placeholder="Description" class="rounded border p-2"></textarea>
                <input v-model="form.meta_title" type="text" placeholder="Meta title" class="rounded border p-2" />
                <textarea v-model="form.meta_description" placeholder="Meta description" class="rounded border p-2"></textarea>
                <input v-model="form.meta_keywords" type="text" placeholder="Meta keywords" class="rounded border p-2" />
                <input v-model="form.canonical_url" type="url" placeholder="Canonical URL" class="rounded border p-2" />
                <button type="submit" class="w-fit rounded bg-primary px-3 py-2 text-white">Save</button>
            </form>
        </div>
    </AdminLayout>
</template>
