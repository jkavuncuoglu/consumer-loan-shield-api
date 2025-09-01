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
    scheduled_at?: string | null;
    published_at?: string | null;
}

const props = defineProps<{
    statuses: string[]; // ['draft','in_review','approved','scheduled','published']
    columns: Record<string, PostLite[]>;
}>();

// Local mutable board state
const board = reactive<Record<string, PostLite[]>>({ ...props.columns });

// DnD state
const dragging = ref<{ post: PostLite; from: string } | null>(null);

// Scheduling modal state
const showScheduleModal = ref(false);
const schedulingTarget = ref<string>('scheduled');
const schedulingFrom = ref<string>('approved');
const schedulingPost = ref<PostLite | null>(null);
const scheduleDate = ref(''); // yyyy-mm-dd
const scheduleTime = ref(''); // HH:mm
const scheduleErrors = ref<string | null>(null);
const submitting = ref(false);

function moveBetweenColumns(from: string, to: string, postId: number, patch?: Partial<PostLite>) {
    if (from === to) return;
    const fromList = board[from] || [];
    const toList = board[to] || (board[to] = []);
    const idx = fromList.findIndex((p) => p.id === postId);
    if (idx !== -1) {
        const [card] = fromList.splice(idx, 1);
        toList.unshift({ ...card, editorial_status: to, ...(patch || {}) });
    }
}

function patchCard(column: string, postId: number, patch: Partial<PostLite>) {
    const list = board[column] || [];
    const idx = list.findIndex((p) => p.id === postId);
    if (idx !== -1) {
        list[idx] = { ...list[idx], ...patch };
    }
}

function formatDateTime(s: string) {
    try {
        const d = new Date(s);
        if (isNaN(d.getTime())) return s;
        return d.toLocaleString();
    } catch {
        return s;
    }
}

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
    dragging.value = null;
    if (from === toStatus) return;

    const token = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content;

    // For moves to Scheduled, do not optimistically move; let server decide (may require scheduling modal)
    if (toStatus === 'scheduled') {
        try {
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
            const data = await res.json().catch(() => ({} as any));
            if (data && data.requires_schedule) {
                // Open modal to capture schedule; keep card in original column until confirmed
                scheduleErrors.value = null;
                const today = new Date();
                scheduleDate.value = today.toISOString().slice(0, 10);
                scheduleTime.value = today.toTimeString().slice(0, 5);
                schedulingPost.value = post;
                schedulingTarget.value = 'scheduled';
                schedulingFrom.value = from;
                showScheduleModal.value = true;
                return;
            }
            const effective = data?.effective_status || 'scheduled';
            const patch = { scheduled_at: data?.scheduled_at ?? null, published_at: data?.published_at ?? null } as Partial<PostLite>;
            // Move card per effective status
            moveBetweenColumns(from, effective, post.id, patch);
        } catch {
            // ignore; no move
        }
        return;
    }

    // Optimistic move for other statuses
    const optimisticPatch = (toStatus === 'draft' || toStatus === 'in_review' || toStatus === 'approved') ? ({ scheduled_at: null } as Partial<PostLite>) : undefined;
    moveBetweenColumns(from, toStatus, post.id, optimisticPatch);

    try {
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
        const data = await res.json().catch(() => ({} as any));
        const effective = data?.effective_status || toStatus;
        const patch = { scheduled_at: data?.scheduled_at ?? null, published_at: data?.published_at ?? null } as Partial<PostLite>;
        if (effective !== toStatus) {
            // Adjust if server changed status (e.g., to published)
            moveBetweenColumns(toStatus, effective, post.id, patch);
        } else {
            // Same column: only update timestamps
            patchCard(toStatus, post.id, patch);
        }
    } catch {
        // rollback
        moveBetweenColumns(toStatus, from, post.id);
    }
}

async function submitSchedule() {
    if (!schedulingPost.value) return;
    scheduleErrors.value = null;
    submitting.value = true;
    try {
        const token = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content;
        const dt = scheduleDate.value && scheduleTime.value ? `${scheduleDate.value} ${scheduleTime.value}:00` : '';
        const res = await fetch(route('admin.content.editorial.status'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(token ? { 'X-CSRF-TOKEN': token } : {}),
            },
            credentials: 'same-origin',
            body: JSON.stringify({ post_id: schedulingPost.value.id, status: 'scheduled', scheduled_at: dt }),
        });
        if (res.status === 422) {
            const err = await res.json().catch(() => null);
            scheduleErrors.value = err?.errors?.scheduled_at?.[0] || 'Invalid schedule time.';
            return;
        }
        if (!res.ok) throw new Error('Failed');
        const data = await res.json().catch(() => ({} as any));
        const effective = data?.effective_status || 'scheduled';
        const patch = { scheduled_at: data?.scheduled_at ?? null, published_at: data?.published_at ?? null } as Partial<PostLite>;
        moveBetweenColumns(schedulingFrom.value, effective, schedulingPost.value.id, patch);
        closeScheduleModal();
    } catch {
        scheduleErrors.value = 'Failed to schedule. Please try again.';
    } finally {
        submitting.value = false;
    }
}

async function scheduleNowAction() {
    if (!schedulingPost.value) return;
    scheduleErrors.value = null;
    submitting.value = true;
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
            body: JSON.stringify({ post_id: schedulingPost.value.id, status: 'scheduled', schedule_now: true }),
        });
        if (!res.ok) throw new Error('Failed');
        const data = await res.json().catch(() => ({} as any));
        const effective = data?.effective_status || 'published';
        moveBetweenColumns(schedulingFrom.value, effective, schedulingPost.value.id);
        closeScheduleModal();
    } catch {
        scheduleErrors.value = 'Failed to schedule now. Please try again.';
    } finally {
        submitting.value = false;
    }
}

function closeScheduleModal() {
    showScheduleModal.value = false;
    schedulingPost.value = null;
    schedulingTarget.value = 'scheduled';
    scheduleErrors.value = null;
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
                            <div class="mt-1 text-xs text-muted-foreground" v-if="p.scheduled_at">Scheduled: {{ formatDateTime(p.scheduled_at as string) }}</div>
                            <div class="mt-1 text-xs text-muted-foreground" v-else-if="s === 'published' && p.published_at">Published: {{ formatDateTime(p.published_at as string) }}</div>
                            <div class="mt-2 flex items-center justify-between text-xs text-muted-foreground">
                                <span>#{{ p.id }}</span>
                                <Link :href="editHref(p.id)" class="hover:underline">Edit</Link>
                            </div>
                        </div>
                        <div v-if="(board[s] || []).length === 0" class="p-2 text-xs text-muted-foreground">No posts</div>
                    </div>
                </div>
            </div>

            <!-- Schedule Modal -->
            <div v-if="showScheduleModal" class="fixed inset-0 z-50 flex items-center justify-center">
                <div class="absolute inset-0 bg-black/50" @click="closeScheduleModal"></div>
                <div class="relative z-10 w-full max-w-md rounded-md border border-zinc-200 bg-white p-4 shadow-lg dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="mb-3 text-lg font-semibold">Schedule Post</div>
                    <div class="mb-2 text-sm text-muted-foreground" v-if="schedulingPost">{{ schedulingPost.title }}</div>

                    <div class="space-y-3">
                        <div>
                            <label class="mb-1 block text-sm font-medium">Date</label>
                            <input v-model="scheduleDate" type="date" class="w-full rounded border border-zinc-300 p-2 dark:border-zinc-700 dark:bg-zinc-800" />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium">Time</label>
                            <input v-model="scheduleTime" type="time" step="60" class="w-full rounded border border-zinc-300 p-2 dark:border-zinc-700 dark:bg-zinc-800" />
                        </div>
                        <div v-if="scheduleErrors" class="text-sm text-red-600">{{ scheduleErrors }}</div>
                    </div>

                    <div class="mt-4 flex justify-end gap-2">
                        <button type="button" @click="closeScheduleModal" class="rounded border border-zinc-300 px-3 py-1.5 text-sm dark:border-zinc-700">
                            Cancel
                        </button>
                        <button type="button" :disabled="submitting" @click="scheduleNowAction" class="rounded border border-emerald-300 bg-emerald-700 hover:bg-emerald-600 px-3 py-1.5 text-sm text-white disabled:opacity-50">
                            {{ submitting ? 'Working...' : 'Schedule now' }}
                        </button>
                        <button type="button" :disabled="submitting" @click="submitSchedule" class="rounded bg-primary px-3 py-1.5 text-sm text-white disabled:opacity-50">
                            {{ submitting ? 'Saving...' : 'Schedule' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
