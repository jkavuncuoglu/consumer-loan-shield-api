<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Link } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';

interface PostLite {
    id: number;
    title: string;
    slug: string;
    post_status?: string;
    editorial_status?: string;
}

const props = defineProps<{
    statuses: string[]; // ['draft','in_review','approved','scheduled','published']
    columns: Record<string, PostLite[]>;
}>();

// Local mutable board state
const board = reactive<Record<string, PostLite[]>>({ ...props.columns });

// DnD state
const dragging = ref<{ post: PostLite; from: string } | null>(null);

function onDragStart(post: PostLite, from: string, e: DragEvent) {
    dragging.value = { post, from };
    e.dataTransfer?.setData('text/plain', String(post.id));
    e.dataTransfer?.setDragImage?.(createGhost(post.title), 0, 0);
}

function createGhost(text: string) {
    const el = document.createElement('div');
    el.textContent = text;
    el.style.cssText =
        'position:fixed; top:-1000px; left:-1000px; padding:6px 10px; background:#111827; color:white; border-radius:6px; font-size:12px;';
    document.body.appendChild(el);
    return el;
}

function onDragOver(e: DragEvent) {
    e.preventDefault();
}

async function onDrop(toStatus: string) {
    if (!dragging.value) return;
    const { post, from } = dragging.value;
    if (from === toStatus) {
        dragging.value = null;
        return;
    }
    // Optimistic UI: move card locally
    const fromList = board[from] || [];
    const toList = board[toStatus] || (board[toStatus] = []);
    const idx = fromList.findIndex((p) => p.id === post.id);
    if (idx !== -1) fromList.splice(idx, 1);
    toList.unshift({ ...post, editorial_status: toStatus });
    dragging.value = null;

    const rollback = () => {
        const toIdx = (board[toStatus] || []).findIndex((p) => p.id === post.id);
        if (toIdx !== -1) board[toStatus].splice(toIdx, 1);
        (board[from] || (board[from] = [])).unshift(post);
    };

    try {
        const token = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content;
        const res = await fetch(route('admin.content.editorial.status'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(token ? { 'X-CSRF-TOKEN': token } : {}),
            },
            credentials: 'same-origin',
            body: JSON.stringify({ post_id: post.id, status: toStatus }),
        });
        if (!res.ok) throw new Error('Failed');
    } catch {
        rollback();
    }
}

function editHref(id: number) {
    return route('admin.content.posts.edit', id);
}

function statusLabel(s: string) {
    switch (s) {
        case 'in_review':
            return 'In Review';
        default:
            return s.charAt(0).toUpperCase() + s.slice(1);
    }
}
</script>

<template>
    <AdminLayout title="Editorial Board">
        <div class="space-y-4 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold text-zinc-900 dark:text-zinc-100">Editorial Board</h1>
                <div class="text-sm text-muted-foreground">Drag a card to change its editorial status.</div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3 xl:grid-cols-5">
                <div
                    v-for="s in props.statuses"
                    :key="s"
                    class="flex min-h-[300px] flex-col rounded border border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900"
                    @dragover.prevent="onDragOver"
                    @drop.prevent="onDrop(s)"
                >
                    <div class="border-b border-zinc-200 px-3 py-2 font-medium dark:border-zinc-700">
                        {{ statusLabel(s) }}
                        <span class="ml-1 text-xs text-muted-foreground">({{ (board[s] || []).length }})</span>
                    </div>

                    <div class="flex-1 space-y-2 p-2">
                        <div
                            v-for="p in board[s] || []"
                            :key="p.id"
                            class="cursor-move rounded border border-zinc-200 bg-white p-3 shadow-sm dark:border-zinc-700 dark:bg-zinc-800"
                            draggable="true"
                            @dragstart="(e) => onDragStart(p, s, e)"
                        >
                            <div class="line-clamp-2 text-sm font-medium">{{ p.title }}</div>
                            <div class="mt-2 flex items-center justify-between text-xs text-muted-foreground">
                                <span>#{{ p.id }}</span>
                                <Link :href="editHref(p.id)" class="hover:underline">Edit</Link>
                            </div>
                        </div>
                        <div v-if="(board[s] || []).length === 0" class="p-2 text-xs text-muted-foreground">No posts</div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
