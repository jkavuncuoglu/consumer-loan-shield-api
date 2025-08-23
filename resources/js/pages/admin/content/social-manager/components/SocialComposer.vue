<script setup lang="ts">
import { X as XIcon } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

type Platform = 'x' | 'facebook' | 'linkedin';
interface Account {
    id: number;
    platform: Platform;
    account_name: string;
    account_handle?: string | null;
}

const props = defineProps<{
    open: boolean;
    platforms: Platform[];
    accounts: Account[];
    initial?: {
        id?: number;
        platform?: Platform;
        account_id?: number | null;
        caption?: string;
        link_url?: string;
        image_path?: string;
        scheduled_at?: string;
        utm?: Record<string, string>;
    };
}>();
const emit = defineEmits<{ (e: 'close'): void; (e: 'saved'): void }>();

const limits: Record<Platform, number> = { x: 280, facebook: 2000, linkedin: 3000 };

const form = ref({
    platform: (props.initial?.platform ?? 'x') as Platform,
    account_id: props.initial?.account_id ?? (null as number | null),
    caption: props.initial?.caption ?? '',
    link_url: props.initial?.link_url ?? '',
    image_path: props.initial?.image_path ?? '',
    scheduled_at: props.initial?.scheduled_at ?? '',
    utm_source: '',
    utm_medium: 'social',
    utm_campaign: '',
});
const filteredAccounts = computed(() => props.accounts.filter((a) => a.platform === form.value.platform));
const captionCount = computed(() => (form.value.caption || '').length);
const captionLimit = computed(() => limits[form.value.platform]);

watch(
    () => form.value.platform,
    () => {
        const first = filteredAccounts.value[0];
        if (first) form.value.account_id = first.id;
    },
);

function buildUtm(): Record<string, string> {
    const src = form.value.platform;
    const camp = form.value.utm_campaign || 'social';
    return { utm_source: src, utm_medium: 'social', utm_campaign: camp };
}

async function save() {
    if (!form.value.account_id || !form.value.scheduled_at) return;
    const payload: any = {
        platform: form.value.platform,
        account_id: form.value.account_id,
        caption: form.value.caption || null,
        link_url: form.value.link_url || null,
        image_path: form.value.image_path || null,
        scheduled_at: form.value.scheduled_at,
        utm: buildUtm(),
    };
    try {
        await fetch(route('admin.social.posts.store'), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload),
        });
        emit('saved');
        emit('close');
    } catch {
        // basic fallback
    }
}
</script>

<template>
    <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-stretch justify-end bg-black/40"
        role="dialog"
        aria-modal="true"
        @click.self="$emit('close')"
    >
        <div class="h-full w-full max-w-xl overflow-auto border-l border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Compose Social Post</h3>
                <button
                    type="button"
                    class="rounded p-1 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-zinc-100"
                    @click="$emit('close')"
                >
                    <XIcon class="h-5 w-5" />
                </button>
            </div>

            <div class="grid gap-3">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Platform</label>
                        <select
                            v-model="form.platform"
                            class="w-full rounded border border-zinc-300 bg-white p-2 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        >
                            <option v-for="p in platforms" :key="p" :value="p">{{ p.toUpperCase() }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Account</label>
                        <select
                            v-model="form.account_id"
                            class="w-full rounded border border-zinc-300 bg-white p-2 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        >
                            <option v-for="a in filteredAccounts" :key="a.id" :value="a.id">
                                {{ a.account_name }} <span v-if="a.account_handle">({{ a.account_handle }})</span>
                            </option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Caption</label>
                    <textarea
                        v-model="form.caption"
                        :maxlength="captionLimit"
                        rows="4"
                        class="w-full rounded border border-zinc-300 bg-white p-2 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        placeholder="Write your post..."
                    />
                    <div class="mt-1 text-right text-xs" :class="captionCount > captionLimit ? 'text-red-600' : 'text-zinc-500 dark:text-zinc-400'">
                        {{ captionCount }}/{{ captionLimit }}
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Link URL</label>
                    <input
                        v-model="form.link_url"
                        type="url"
                        class="w-full rounded border border-zinc-300 bg-white p-2 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        placeholder="https://example.com/post"
                    />
                </div>

                <div>
                    <label class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Image URL</label>
                    <input
                        v-model="form.image_path"
                        type="url"
                        class="w-full rounded border border-zinc-300 bg-white p-2 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        placeholder="https://..."
                    />
                </div>

                <div>
                    <label class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Schedule</label>
                    <input
                        v-model="form.scheduled_at"
                        type="datetime-local"
                        class="w-full rounded border border-zinc-300 bg-white p-2 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                    />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">UTM Campaign</label>
                        <input
                            v-model="form.utm_campaign"
                            type="text"
                            class="w-full rounded border border-zinc-300 bg-white p-2 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                            placeholder="post-slug"
                        />
                    </div>
                    <div class="self-end text-xs text-zinc-500 dark:text-zinc-400">Source and medium will be set automatically.</div>
                </div>

                <div class="mt-2 flex items-center justify-end gap-2">
                    <button
                        type="button"
                        class="rounded border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        @click="$emit('close')"
                    >
                        Cancel
                    </button>
                    <button type="button" class="rounded bg-primary px-3 py-1.5 text-sm text-white" @click="save">Schedule</button>
                </div>
            </div>
        </div>
    </div>
</template>
