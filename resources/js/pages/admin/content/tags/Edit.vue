<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';

const props = defineProps<{ tag: any|null }>();

const form = useForm({
  name: props.tag?.name ?? '',
  slug: props.tag?.slug ?? '',
  description: props.tag?.description ?? '',
});
</script>

<template>
    <AdminLayout title="Edit Tag">
      <div class="p-6 space-y-4">
        <div class="flex items-center justify-between">
          <h1 class="text-xl font-semibold">{{ props.tag ? 'Edit Tag' : 'New Tag' }}</h1>
          <Link :href="route('admin.content.tags.index')" class="text-sm underline">Back</Link>
        </div>

        <form class="grid gap-3" @submit.prevent="props.tag ? form.put(route('admin.content.tags.update', props.tag.id)) : form.post(route('admin.content.tags.store'))">
          <input v-model="form.name" type="text" placeholder="Name" class="border p-2 rounded" />
          <input v-model="form.slug" type="text" placeholder="Slug (optional)" class="border p-2 rounded" />
          <textarea v-model="form.description" placeholder="Description" class="border p-2 rounded"></textarea>
          <button type="submit" class="px-3 py-2 bg-primary text-white rounded w-fit">Save</button>
        </form>
      </div>
    </AdminLayout>
</template>
