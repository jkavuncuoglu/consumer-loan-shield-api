<script setup lang="ts">
const props = defineProps<{
    label: string;
    src?: string | null;
    description?: string;
}>();
const emit = defineEmits<{
    (e: 'click'): void;
}>();
</script>

<template>
    <div class="rounded-lg border border-zinc-200 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-950">
        <div class="mb-2 text-xs font-medium tracking-wide text-zinc-500 uppercase dark:text-zinc-400">
            {{ label }}
        </div>
        <button
            type="button"
            class="group block w-full overflow-hidden rounded-md border border-zinc-200 bg-zinc-50 hover:bg-zinc-100 dark:border-zinc-800 dark:bg-zinc-900 dark:hover:bg-zinc-800"
            @click="emit('click')"
            aria-label="Change image"
            title="Click to change"
        >
            <div class="flex items-center gap-3 p-2">
                <div class="h-16 w-28 flex-shrink-0 overflow-hidden rounded bg-zinc-200 dark:bg-zinc-800">
                    <img v-if="src" :src="src" alt="" class="h-full w-full object-cover" />
                    <div v-else class="flex h-full w-full items-center justify-center text-xs text-zinc-500">No image</div>
                </div>
                <div class="text-left">
                    <div class="text-sm text-zinc-800 dark:text-zinc-200">Click to change</div>
                    <div v-if="description" class="text-xs text-zinc-500 dark:text-zinc-400">
                        {{ description }}
                    </div>
                    <div v-else class="max-w-[20rem] truncate text-xs text-zinc-500 dark:text-zinc-400">
                        {{ src || '—' }}
                    </div>
                </div>
            </div>
        </button>
    </div>
</template>
