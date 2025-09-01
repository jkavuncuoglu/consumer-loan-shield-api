<script setup lang="ts">
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';

const uploading = ref(false);
const error = ref<string | null>(null);

// Sidebar state
const sidebarOpen = ref(false);
const loadingDetails = ref(false);
const selectedId = ref<number | null>(null);
const form = reactive({
    id: 0,
    title: '',
    file_name: '',
    url: '',
    type: '',
    mime_type: '',
    size: 0,
    meta: {
        alt: '',
        seo_title: '',
        seo_description: '',
        caption: '',
    } as Record<string, any>,
    created_at: '',
    updated_at: '',
});

const props = defineProps<{
    items: {
        data: Array<{ id: number; title: string | null; type: string | null; url?: string | null; created_at?: string | null }>;
        links: Array<any>;
        meta: any;
    };
}>();

// Delete confirmation dialog
const showDeleteConfirm = ref(false);
function requestDelete() {
    const id = selectedId.value ?? form.id;
    if (!(typeof id === 'number' && isFinite(id) && id > 0)) return;
    showDeleteConfirm.value = true;
}
async function confirmDelete() {
    const id = selectedId.value ?? form.id;
    if (typeof id === 'number' && isFinite(id) && id > 0) {
        await destroy(id);
    }
    showDeleteConfirm.value = false;
}
function cancelDelete() {
    showDeleteConfirm.value = false;
}

async function uploadFile() {
    const input = document.createElement('input');
    input.type = 'file';
    input.onchange = async () => {
        const file = input.files?.[0];
        if (!file) return;
        const fd = new FormData();
        fd.append('file', file);
        uploading.value = true;
        error.value = null;
        try {
            const token = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content;
            const resp = await fetch('/admin/media', {
                method: 'POST',
                body: fd,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(token ? { 'X-CSRF-TOKEN': token } : {}),
                },
                credentials: 'same-origin',
            });
            if (!resp.ok) {
                const data = await resp.json().catch(() => null);
                throw new Error(data?.message || 'Upload failed');
            }
            router.reload({ only: ['items'] });
        } catch (e: any) {
            error.value = e?.message || 'Upload failed';
        } finally {
            uploading.value = false;
        }
    };
    input.click();
}

function openDetails(id: number) {
    selectedId.value = id;
    sidebarOpen.value = true;
    loadingDetails.value = true;
    error.value = null;
    fetch(`/admin/media/${id}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    })
        .then(async (r) => {
            if (!r.ok) throw new Error('Failed to load details');
            const d = await r.json();
            form.id = d.id;
            form.title = d.title || '';
            form.file_name = d.file_name || d.name || '';
            form.url = d.url || '';
            form.type = d.type || '';
            form.mime_type = d.mime_type || '';
            form.size = d.size || 0;
            form.meta.alt = d.meta?.alt || '';
            form.meta.seo_title = d.meta?.seo_title || '';
            form.meta.seo_description = d.meta?.seo_description || '';
            form.meta.caption = d.meta?.caption || '';
            form.created_at = d.created_at || '';
            form.updated_at = d.updated_at || '';
        })
        .catch((e) => {
            error.value = e?.message || 'Failed to load details';
            sidebarOpen.value = false;
        })
        .finally(() => (loadingDetails.value = false));
}

function closeDetails() {
    sidebarOpen.value = false;
    selectedId.value = null;
}

async function saveAttributes() {
    if (!selectedId.value) return;
    const token = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content;
    const resp = await fetch(`/admin/media/${selectedId.value}`, {
        method: 'PATCH',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/json',
            ...(token ? { 'X-CSRF-TOKEN': token } : {}),
        },
        credentials: 'same-origin',
        body: JSON.stringify({
            title: form.title,
            alt: form.meta.alt,
            seo_title: form.meta.seo_title,
            seo_description: form.meta.seo_description,
            caption: form.meta.caption,
        }),
    });
    if (resp.ok) {
        const d = await resp.json();
        form.updated_at = d.updated_at || form.updated_at;
    }
}

async function renameFile() {
    if (!selectedId.value || !form.file_name.trim()) return;
    const token = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content;
    const resp = await fetch(`/admin/media/${selectedId.value}/rename`, {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/json',
            ...(token ? { 'X-CSRF-TOKEN': token } : {}),
        },
        credentials: 'same-origin',
        body: JSON.stringify({ file_name: form.file_name }),
    });
    if (resp.ok) {
        const d = await resp.json();
        form.file_name = d.file_name || form.file_name;
        form.url = d.url || form.url;
    }
}

async function optimizeImage() {
    if (!selectedId.value) return;
    const token = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content;
    const resp = await fetch(`/admin/media/${selectedId.value}/optimize`, {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            ...(token ? { 'X-CSRF-TOKEN': token } : {}),
        },
        credentials: 'same-origin',
    });
    if (resp.ok) {
        const d = await resp.json();
        form.size = d.size || form.size;
        // Bust cache by appending a timestamp
        if (form.url) {
            const u = new URL(form.url, window.location.origin);
            u.searchParams.set('_', Date.now().toString());
            form.url = u.pathname + u.search;
        }
    }
}

async function destroy(id: number | null | undefined) {
    if (typeof id !== 'number' || !isFinite(id) || id <= 0) return;
    const token = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content;

    // Try primary endpoint with URL param
    const url = `/admin/media/${encodeURIComponent(String(id))}`;
    let ok = false;
    try {
        const resp = await fetch(url, {
            method: 'DELETE',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                ...(token ? { 'X-CSRF-TOKEN': token } : {}),
            },
            credentials: 'same-origin',
        });
        ok = resp.ok;
        // If method not allowed or not found, fall back to body-based delete
        if (!ok && (resp.status === 405 || resp.status === 404)) {
            const fallback = await fetch('/admin/media', {
                method: 'DELETE',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json',
                    ...(token ? { 'X-CSRF-TOKEN': token } : {}),
                },
                credentials: 'same-origin',
                body: JSON.stringify({ id }),
            });
            ok = fallback.ok;
        }
    } catch {
        // swallow and let ok remain false
    }

    if (ok) {
        router.reload({ only: ['items'] });
        if (id === selectedId.value) {
            closeDetails();
        }
    } else {
        // Optional: set error for UX feedback
        error.value = 'Failed to delete media. Please try again.';
    }
}
</script>

<template>
    <AdminLayout title="Media Manager">
        <div class="p-6">
            <div class="rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-950">
                <!-- Toolbar -->
                <div class="flex items-center justify-between border-b border-zinc-200 p-3 dark:border-zinc-800">
                    <h1 class="text-lg font-semibold text-zinc-800 dark:text-zinc-100">Media Manager</h1>
                    <button
                        type="button"
                        class="rounded bg-primary px-3 py-1.5 text-sm font-medium text-white ring-0 outline-none focus:ring-2 focus:ring-primary/30 disabled:opacity-60"
                        :disabled="uploading"
                        @click="uploadFile"
                    >
                        {{ uploading ? 'Uploading…' : 'Upload' }}
                    </button>
                </div>

                <div class="p-4">
                    <div
                        v-if="error"
                        class="mb-4 rounded-md border border-red-200 bg-red-50 p-2 text-sm text-red-700 dark:border-red-900/50 dark:bg-red-950/40 dark:text-red-300"
                    >
                        {{ error }}
                    </div>

                    <div class="grid grid-cols-2 gap-4 md:grid-cols-4 lg:grid-cols-6">
                        <button
                            v-for="m in props.items.data"
                            :key="m.id"
                            type="button"
                            class="overflow-hidden rounded border border-zinc-200 bg-white text-left shadow-sm transition hover:shadow-md dark:border-zinc-800 dark:bg-zinc-950"
                            @click="openDetails(m.id)"
                            title="Open details"
                        >
                            <div class="aspect-video bg-zinc-50 dark:bg-zinc-900">
                                <img v-if="m.url" :src="m.url" alt="" class="h-full w-full object-cover" />
                            </div>
                            <div class="p-2">
                                <div class="truncate text-sm text-zinc-800 dark:text-zinc-100">{{ m.title || '—' }}</div>
                                <div class="mt-1 flex items-center justify-between text-xs text-zinc-600 dark:text-zinc-400">
                                    <span>{{ m.type || 'file' }}</span>
                                    <span class="text-zinc-400 dark:text-zinc-500">{{ m.created_at || '' }}</span>
                                </div>
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Details Sidebar -->
        <div v-if="sidebarOpen" class="fixed inset-0 z-50 flex" role="dialog" aria-modal="true">
            <div class="flex-1 bg-black/30" @click="closeDetails"></div>
            <aside class="flex h-full w-full max-w-md flex-col border-l border-zinc-200 bg-white shadow-xl dark:border-zinc-800 dark:bg-zinc-950">
                <div
                    class="sticky top-0 z-10 flex items-center justify-between border-b border-zinc-200 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-950"
                >
                    <h2 class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">Media details</h2>
                    <button
                        type="button"
                        class="rounded px-2 py-1 text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-900"
                        @click="closeDetails"
                    >
                        Close
                    </button>
                </div>

                <div class="flex-1 space-y-4 overflow-y-auto p-4">
                    <div v-if="loadingDetails" class="text-sm text-zinc-500 dark:text-zinc-400">Loading…</div>

                    <template v-else>
                        <div class="overflow-hidden rounded border border-zinc-200 bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900">
                            <img v-if="form.url" :src="form.url" alt="" class="w-full object-contain" />
                        </div>

                        <div class="grid gap-3">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Title</label>
                                <input
                                    v-model="form.title"
                                    type="text"
                                    class="w-full rounded border border-zinc-300 bg-white p-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">File name (rename)</label>
                                <input
                                    v-model="form.file_name"
                                    type="text"
                                    class="w-full rounded border border-zinc-300 bg-white p-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                />
                                <button
                                    type="button"
                                    class="mt-2 rounded bg-zinc-900 px-3 py-1.5 text-xs text-white hover:bg-zinc-800 dark:bg-zinc-700 dark:hover:bg-zinc-600"
                                    @click="renameFile"
                                >
                                    Rename
                                </button>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Alt text</label>
                                <input
                                    v-model="form.meta.alt"
                                    type="text"
                                    class="w-full rounded border border-zinc-300 bg-white p-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">SEO Title</label>
                                <input
                                    v-model="form.meta.seo_title"
                                    type="text"
                                    class="w-full rounded border border-zinc-300 bg-white p-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">SEO Description</label>
                                <textarea
                                    v-model="form.meta.seo_description"
                                    rows="3"
                                    class="w-full rounded border border-zinc-300 bg-white p-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">Caption</label>
                                <input
                                    v-model="form.meta.caption"
                                    type="text"
                                    class="w-full rounded border border-zinc-300 bg-white p-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                />
                            </div>

                            <div class="flex items-center gap-2">
                                <button type="button" class="rounded bg-primary px-3 py-1.5 text-xs font-medium text-white" @click="saveAttributes">
                                    Save details
                                </button>
                                <button
                                    type="button"
                                    class="rounded bg-emerald-700 hover:bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700 hover:bg-emerald-600"
                                    @click="optimizeImage"
                                    v-if="form.type === 'image' || form.mime_type.startsWith('image/')"
                                >
                                    Optimize image
                                </button>
                                <button
                                    type="button"
                                    class="ml-auto rounded bg-red-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-red-700"
                                    @click="requestDelete"
                                    title="Delete media"
                                >
                                    Delete
                                </button>
                            </div>

                            <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                <div>MIME: {{ form.mime_type }}</div>
                                <div>Size: {{ (form.size / 1024).toFixed(1) }} KB</div>
                                <div>Updated: {{ form.updated_at }}</div>
                            </div>
                        </div>
                    </template>
                </div>
            </aside>
        </div>

        <!-- Delete Confirmation -->
        <ConfirmDialog
            v-if="showDeleteConfirm"
            title="Delete media"
            message="Delete this media? This cannot be undone."
            confirmText="Delete"
            cancelText="Cancel"
            @confirm="confirmDelete"
            @cancel="cancelDelete"
        />
    </AdminLayout>
</template>
