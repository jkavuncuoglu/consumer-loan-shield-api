<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';

const props = defineProps<{ tag: any | null }>();

const form = useForm({
    name: props.tag?.name ?? '',
    slug: props.tag?.slug ?? '',
    description: props.tag?.description ?? '',
});
</script>

<template>
    <AdminLayout title="Edit Tag">
        <div class="space-y-4 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">{{ props.tag ? 'Edit Tag' : 'New Tag' }}</h1>
                <Link :href="route('admin.content.tags.index')" class="text-sm underline">Back</Link>
            </div>

            <form
                class="grid gap-3"
                @submit.prevent="
                    props.tag ? form.put(route('admin.content.tags.update', props.tag.id)) : form.post(route('admin.content.tags.store'))
                "
            >
                <input v-model="form.name" type="text" placeholder="Name" class="rounded border p-2" />
                <input v-model="form.slug" type="text" placeholder="Slug (optional)" class="rounded border p-2" />
                <textarea v-model="form.description" placeholder="Description" class="rounded border p-2"></textarea>
                <button type="submit" class="w-fit rounded bg-primary px-3 py-2 text-white">Save</button>
            </form>
        </div>
    </AdminLayout>
</template>
