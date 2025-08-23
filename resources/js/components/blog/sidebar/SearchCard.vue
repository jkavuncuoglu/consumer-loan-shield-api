<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    query: string;
}>();

const emit = defineEmits<{
    (e: 'update:query', value: string): void;
    (e: 'submit-search'): void;
    (e: 'reset-search'): void;
}>();

const modelQuery = computed({
    get: () => props.query,
    set: (val: string) => emit('update:query', val),
});
</script>

<template>
    <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
        <div class="mb-2 text-sm font-medium">Search</div>
        <div class="flex items-center gap-2">
            <input
                v-model="modelQuery"
                @keyup.enter="emit('submit-search')"
                type="text"
                placeholder="Search posts..."
                class="w-full rounded border px-3 py-2"
            />
            <button @click="emit('submit-search')" class="rounded bg-zinc-900 px-3 py-2 text-white">Search</button>
            <button v-if="modelQuery" @click="emit('reset-search')" title="Clear" class="rounded border px-2 py-2 text-zinc-600">×</button>
        </div>
    </div>
</template>
