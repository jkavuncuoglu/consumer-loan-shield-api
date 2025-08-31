<script setup lang="ts">
const props = defineProps<{
    flatCategories: Array<{ node: { id: number; slug: string; name: string; total_count: number; children?: any[] }; depth: number }>;
    expanded: Set<number>;
}>();

const emit = defineEmits<{
    (e: 'toggle-expand', id: number): void;
    (e: 'filter-category', slug: string): void;
}>();
</script>

<template>
    <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
        <div class="mb-2 text-sm font-medium">Categories</div>
        <div class="max-h-[420px] overflow-auto pr-1">
            <div v-for="row in props.flatCategories" :key="row.node.id" class="flex items-center gap-2 py-1">
                <template v-if="row.node.total_count > 0">
                <button
                    v-if="(row.node.children?.length ?? 0) > 0"
                    @click="emit('toggle-expand', row.node.id)"
                    class="flex h-6 w-6 items-center justify-center rounded border text-xs"
                    :title="props.expanded.has(row.node.id) ? 'Collapse' : 'Expand'"
                >
                    {{ props.expanded.has(row.node.id) ? '-' : '+' }}
                </button>
                <span v-else class="h-6 w-6"></span>
                <button
                    v-if="row.node.total_count > 0"
                    :style="{ paddingLeft: `${row.depth * 12}px` }"
                    class="truncate text-left hover:underline"
                    @click="emit('filter-category', row.node.slug)"
                >
                    {{ row.node.name }}
                </button>
                <span class="ml-auto text-xs text-zinc-500">{{ row.node.total_count }}</span>
                </template>
            </div>
        </div>
    </div>
</template>
