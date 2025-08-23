<script setup lang="ts">
const props = defineProps<{
    title?: string;
    message?: string;
    confirmText?: string;
    cancelText?: string;
}>();

const emit = defineEmits<{
    (e: 'confirm'): void;
    (e: 'cancel'): void;
}>();
</script>

<template>
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true">
        <div class="w-full max-w-md overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-xl dark:border-zinc-800 dark:bg-zinc-950">
            <div class="border-b border-zinc-200 p-3 dark:border-zinc-800">
                <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ props.title || 'Confirm' }}</h3>
            </div>
            <div class="p-4">
                <p class="text-sm text-zinc-700 dark:text-zinc-300">
                    {{ props.message || 'Are you sure?' }}
                </p>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-zinc-200 p-3 dark:border-zinc-800">
                <button
                    type="button"
                    class="rounded border border-zinc-300 bg-white px-3 py-1.5 text-xs font-medium text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                    @click="emit('cancel')"
                >
                    {{ props.cancelText || 'Cancel' }}
                </button>
                <button type="button" class="rounded bg-red-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-red-700" @click="emit('confirm')">
                    {{ props.confirmText || 'Delete' }}
                </button>
            </div>
        </div>
    </div>
</template>
