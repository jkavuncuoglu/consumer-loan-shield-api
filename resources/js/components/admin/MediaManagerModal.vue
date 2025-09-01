<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';

interface MediaItem {
  id: number;
  title?: string | null;
  url?: string | null;
  type?: string | null;
  mime_type?: string | null;
  created_at?: string | null;
}

const props = defineProps<{
  modelValue: boolean;
}>();

const emit = defineEmits<{
  (e: 'update:modelValue', v: boolean): void;
  (e: 'selected', payload: { id: number; url: string; alt: string; title?: string; caption?: string }): void;
}>();

const open = ref<boolean>(props.modelValue);
watch(
  () => props.modelValue,
  (v) => {
    open.value = v;
    if (v) {
      resetAndLoad();
    }
  },
);
watch(open, (v) => emit('update:modelValue', v));

const items = ref<MediaItem[]>([]);
const page = ref(1);
const perPage = ref(24);
const hasMore = ref(false);
const loading = ref(false);
const q = ref('');

function normalizeUrl(u?: string | null): string | null {
  if (!u) return null;
  try {
    const parsed = new URL(u, window.location.origin);
    return parsed.pathname + parsed.search; // use relative path to avoid localhost origin issues
  } catch {
    return u;
  }
}

async function load(reset = false) {
  if (loading.value) return;
  loading.value = true;
  try {
    const url = new URL('/admin/media/json', window.location.origin);
    url.searchParams.set('per_page', String(perPage.value));
    url.searchParams.set('page', String(page.value));
    if (q.value) url.searchParams.set('q', q.value);
    const resp = await fetch(url.toString(), {
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    });
    const data = await resp.json();
    const records: MediaItem[] = (data?.data || []).map((m: MediaItem) => ({
      ...m,
      url: normalizeUrl(m.url),
    }));
    if (reset) items.value = records; else items.value = [...items.value, ...records];
    const current = data?.meta?.current_page ?? page.value;
    const last = data?.meta?.last_page ?? current;
    hasMore.value = current < last;
  } catch {
    // swallow
  } finally {
    loading.value = false;
  }
}

function resetAndLoad() {
  items.value = [];
  page.value = 1;
  hasMore.value = false;
  load(true);
}

function close() {
  open.value = false;
}

function onScroll(e: Event) {
  const el = e.target as HTMLElement | null;
  if (!el || loading.value || !hasMore.value) return;
  if (el.scrollTop + el.clientHeight >= el.scrollHeight - 100) {
    page.value += 1;
    load(false);
  }
}

const step = ref<'list' | 'meta'>('list');
const selected = ref<MediaItem | null>(null);
const alt = ref('');
const title = ref('');
const caption = ref('');

function choose(m: MediaItem) {
  selected.value = m;
  alt.value = '';
  title.value = '';
  caption.value = '';
  step.value = 'meta';
}

function backToList() {
  step.value = 'list';
  selected.value = null;
}

async function uploadFile() {
  const input = document.createElement('input');
  input.type = 'file';
  input.onchange = async () => {
    const file = input.files?.[0];
    if (!file) return;
    const fd = new FormData();
    fd.append('file', file);
    loading.value = true;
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
        // swallow error for now; could add UX message
      } else {
        // refresh list to include new upload
        resetAndLoad();
      }
    } finally {
      loading.value = false;
    }
  };
  input.click();
}

async function confirm() {
  const id = selected.value?.id;
  const url = selected.value?.url || '';
  if (!id || !url) return;

  // Update media metadata (optional, best effort)
  try {
    const token = (document.querySelector('meta[name=\"csrf-token\"]') as HTMLMetaElement)?.content;
    await fetch(`/admin/media/${encodeURIComponent(String(id))}`, {
      method: 'PATCH',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Content-Type': 'application/json',
        ...(token ? { 'X-CSRF-TOKEN': token } : {}),
      },
      credentials: 'same-origin',
      body: JSON.stringify({ alt: alt.value || '', seo_title: title.value || '', caption: caption.value || '' }),
    });
  } catch {}

  // Emit selection
  emit('selected', { id, url, alt: alt.value || '', title: title.value || undefined, caption: caption.value || undefined });

  // Reset modal to the beginning before closing
  step.value = 'list';
  selected.value = null;
  alt.value = '';
  title.value = '';
  caption.value = '';

  close();
}

onMounted(() => {
  if (open.value) resetAndLoad();
});
</script>

<template>
  <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" @click.self="close">
    <div class="w-full max-w-5xl overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-2xl dark:border-zinc-800 dark:bg-zinc-950">
      <div class="flex items-center justify-between border-b border-zinc-200 p-3 dark:border-zinc-800">
        <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
          <span v-if="step==='list'">Select image from Media Manager</span>
          <span v-else>Image details</span>
        </div>
        <div class="flex items-center gap-2">
          <button v-if="step==='list'" type="button" class="rounded border border-zinc-300 bg-white px-3 py-1.5 text-xs text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800" @click="() => window.open('/admin/media', '_blank')">Open Full Manager</button>
          <button v-if="step==='meta'" type="button" class="rounded border border-zinc-300 bg-white px-3 py-1.5 text-xs text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800" @click="backToList">Back</button>
          <button type="button" class="rounded p-1 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-zinc-100" @click="close" aria-label="Close" title="Close">
            ✕
          </button>
        </div>
      </div>

      <div v-if="step==='list'" class="flex items-center gap-2 border-b border-zinc-200 p-3 dark:border-zinc-800">
        <input v-model.trim="q" @keyup.enter="resetAndLoad" type="search" placeholder="Search media…" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-1.5 text-sm text-zinc-900 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
        <button type="button" class="rounded bg-primary px-3 py-1.5 text-xs font-medium text-white disabled:opacity-60" :disabled="loading" @click="resetAndLoad">Search</button>
      </div>

      <div v-if="step==='list'" class="max-h-[70vh] overflow-auto p-4" @scroll="onScroll">
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4">
          <button v-for="m in items" :key="m.id" type="button" class="group overflow-hidden rounded-lg border border-zinc-200 bg-white text-left shadow-sm hover:border-emerald-400 dark:border-zinc-800 dark:bg-zinc-950" @click="choose(m)">
            <div class="aspect-video w-full overflow-hidden bg-zinc-100 dark:bg-zinc-900">
              <img v-if="m.url" :src="m.url" alt="" class="h-full w-full object-cover transition duration-200 group-hover:scale-[1.02]" />
            </div>
            <div class="truncate px-2 py-1 text-xs text-zinc-600 dark:text-zinc-400">{{ m.title || m.type || '—' }}</div>
          </button>
        </div>
        <div v-if="loading" class="mt-4 text-center text-xs text-zinc-500 dark:text-zinc-400">Loading…</div>
        <div v-else-if="!items.length" class="mt-4 text-center text-xs text-zinc-500 dark:text-zinc-400">No media yet. Upload a file or open the full manager.</div>
      </div>

      <div v-else class="p-4">
        <div class="grid gap-4 md:grid-cols-2">
          <div class="rounded border border-zinc-200 p-2 dark:border-zinc-800">
            <div class="aspect-video bg-zinc-100 dark:bg-zinc-900">
              <img :src="selected?.url || ''" alt="" class="h-full w-full object-cover" />
            </div>
            <div class="mt-2 truncate text-xs text-zinc-500 dark:text-zinc-400">{{ selected?.url }}</div>
          </div>
          <div class="space-y-3">
            <div class="flex flex-col gap-1.5">
              <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Alt text</label>
              <input v-model="alt" type="text" class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" placeholder="Describe the image" />
            </div>
            <div class="flex flex-col gap-1.5">
              <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Title (optional)</label>
              <input v-model="title" type="text" class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" placeholder="Shown as tooltip in some renderers" />
            </div>
            <div class="flex flex-col gap-1.5">
              <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Caption (optional)</label>
              <input v-model="caption" type="text" class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" placeholder="Short caption below the image" />
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
              <button type="button" class="inline-flex items-center gap-2 rounded border border-zinc-300 bg-white px-3 py-1.5 text-sm text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800" @click="backToList">Back</button>
              <button type="button" class="inline-flex items-center gap-2 rounded bg-primary px-3 py-1.5 text-sm font-medium text-white disabled:opacity-60" @click="confirm">Use image</button>
            </div>
          </div>
        </div>
      </div>
      <div class="flex items-center justify-between border-t border-zinc-200 p-3 dark:border-zinc-800">
        <button type="button" class="rounded border border-zinc-300 bg-white px-3 py-1.5 text-xs text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800" @click="close">Cancel</button>
        <div>
          <button v-if="step==='list'" type="button" class="rounded bg-primary px-3 py-1.5 text-xs font-medium text-white" @click="uploadFile">Upload</button>
        </div>
      </div>
    </div>
  </div>
</template>
