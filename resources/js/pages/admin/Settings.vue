<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{ title?: string; settings: Record<string, any> }>();
const form = useForm({
  site_name: props.settings.site_name,
  maintenance_mode: props.settings.maintenance_mode,
  dark_mode_default: props.settings.dark_mode_default,
});

const submit = () => form.post(route('admin.settings.update'));
</script>

<template>
  <AdminLayout :title="title || 'Admin Settings'">
    <Head title="Admin Settings" />
    <section class="p-6 space-y-6 max-w-2xl">
      <h1 class="text-2xl font-semibold">Settings</h1>
      <form @submit.prevent="submit" class="space-y-4">
        <div>
          <label class="block text-sm font-medium">Site Name</label>
          <input v-model="form.site_name" class="input input-bordered w-full" />
        </div>
        <div class="flex items-center gap-2">
          <input id="mm" type="checkbox" v-model="form.maintenance_mode" class="checkbox" />
          <label for="mm">Maintenance Mode</label>
        </div>
        <div class="flex items-center gap-2">
          <input id="dm" type="checkbox" v-model="form.dark_mode_default" class="checkbox" />
          <label for="dm">Default to Dark Mode</label>
        </div>
        <button class="btn btn-primary" type="submit" :disabled="form.processing">Save</button>
      </form>
    </section>
  </AdminLayout>
</template>
