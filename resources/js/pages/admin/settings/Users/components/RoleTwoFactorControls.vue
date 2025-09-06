<script setup lang="ts">
import { Label } from '@/components/ui/label';

const props = defineProps<{
  roles: Array<{ id: number | string; name: string } | any>;
  roleId: string | number | null | undefined;
}>();

const emit = defineEmits<{
  (e: 'update:roleId', value: string | number | null): void;
  (e: 'disable2fa'): void;
}>();

function onChange(e: Event) {
  const value = (e.target as HTMLSelectElement).value;
  emit('update:roleId', value);
}
</script>

<template>
  <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div class="grid gap-2">
      <Label for="role">Role</Label>
      <select
        id="role"
        :value="props.roleId as any"
        @change="onChange"
        class="mt-1 block w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm focus:ring-2 focus:ring-zinc-400 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-white"
      >
        <option value="">None</option>
        <option
          v-for="r in props.roles"
          :key="r.id ?? r"
          :value="r.id ?? r"
        >
          {{ r.name ?? r }}
        </option>
      </select>
    </div>
    <div class="mt-7 flex items-center gap-3">
      <button type="button" class="btn" @click="$emit('disable2fa')">Disable 2FA</button>
    </div>
  </div>
</template>
