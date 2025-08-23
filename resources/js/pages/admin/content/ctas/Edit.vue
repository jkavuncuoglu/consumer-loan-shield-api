<script setup lang="ts">
import CtaBlock from '@/components/cta/CtaBlock.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Cta {
    id?: number;
    slug?: string | null;
    title: string;
    description?: string | null;
    type: 'button' | 'banner' | 'inline' | 'sidebar';
    cta_text?: string | null;
    cta_url?: string | null;
    image?: string | null;
    position: 'top' | 'middle' | 'bottom' | 'sidebar' | 'custom';
    post_auto_inject?: boolean;
    categories?: (string | number)[] | null;
    tags?: (string | number)[] | null;
    priority?: number;
    active?: boolean;
}

const props = defineProps<{ cta: Cta | null }>();

const form = useForm<Cta>({
    id: props.cta?.id,
    title: props.cta?.title || '',
    slug: props.cta?.slug || '',
    description: props.cta?.description || '',
    type: (props.cta?.type || 'button') as any,
    cta_text: props.cta?.cta_text || '',
    cta_url: props.cta?.cta_url || '',
    image: props.cta?.image || '',
    position: (props.cta?.position || 'middle') as any,
    post_auto_inject: props.cta?.post_auto_inject ?? true,
    categories: props.cta?.categories || [],
    tags: props.cta?.tags || [],
    priority: props.cta?.priority ?? 0,
    active: props.cta?.active ?? true,
});

// Simple CSV helpers for categories/tags (ids or slugs)
const categoriesCsv = computed({
    get: () => (form.categories || []).join(', '),
    set: (v: string) => {
        form.categories = v
            .split(',')
            .map((s) => s.trim())
            .filter(Boolean) as any;
    },
});
const tagsCsv = computed({
    get: () => (form.tags || []).join(', '),
    set: (v: string) => {
        form.tags = v
            .split(',')
            .map((s) => s.trim())
            .filter(Boolean) as any;
    },
});

function submit() {
    if (props.cta?.id) {
        form.put(route('admin.content.ctas.update', props.cta.id));
    } else {
        form.post(route('admin.content.ctas.store'));
    }
}

function destroyCta() {
    if (!props.cta?.id) return;
    if (!confirm('Delete this CTA?')) return;
    router.delete(route('admin.content.ctas.destroy', props.cta.id));
}
function cloneCta() {
    if (!props.cta?.id) return;
    router.post(route('admin.content.ctas.clone', props.cta.id));
}
function toggleCta() {
    if (!props.cta?.id) return;
    router.post(route('admin.content.ctas.toggle', props.cta.id));
}
</script>

<template>
    <AdminLayout :title="props.cta ? 'Edit CTA' : 'New CTA'">
        <div class="space-y-6 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">{{ props.cta ? 'Edit CTA' : 'Create CTA' }}</h1>
                <div class="flex gap-2">
                    <Link :href="route('admin.content.ctas.index')" class="rounded border px-3 py-2">Back</Link>
                    <Link :href="route('admin.content.cta-settings.index')" class="rounded border px-3 py-2">Settings</Link>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <form @submit.prevent="submit" class="grid gap-3 rounded border p-4">
                    <div>
                        <label class="text-xs">Title</label>
                        <input v-model="form.title" class="mt-1 w-full rounded border bg-transparent p-2" required />
                        <div class="text-xs text-red-600" v-if="form.errors.title">{{ form.errors.title }}</div>
                    </div>
                    <div>
                        <label class="text-xs">Slug (optional)</label>
                        <input v-model="form.slug" class="mt-1 w-full rounded border bg-transparent p-2" />
                        <div class="text-xs text-red-600" v-if="form.errors.slug">{{ form.errors.slug }}</div>
                    </div>
                    <div>
                        <label class="text-xs">Description (HTML allowed)</label>
                        <textarea v-model="form.description" rows="4" class="mt-1 w-full rounded border bg-transparent p-2"></textarea>
                    </div>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div>
                            <label class="text-xs">Type</label>
                            <select v-model="form.type" class="mt-1 w-full rounded border bg-transparent p-2">
                                <option value="button">Button</option>
                                <option value="banner">Banner</option>
                                <option value="inline">Inline</option>
                                <option value="sidebar">Sidebar</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-xs">Position</label>
                            <select v-model="form.position" class="mt-1 w-full rounded border bg-transparent p-2">
                                <option value="top">Top</option>
                                <option value="middle">Middle</option>
                                <option value="bottom">Bottom</option>
                                <option value="sidebar">Sidebar</option>
                                <option value="custom">Custom</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div>
                            <label class="text-xs">CTA Text</label>
                            <input v-model="form.cta_text" class="mt-1 w-full rounded border bg-transparent p-2" />
                        </div>
                        <div>
                            <label class="text-xs">CTA URL</label>
                            <input v-model="form.cta_url" class="mt-1 w-full rounded border bg-transparent p-2" placeholder="https://..." />
                            <div class="text-xs text-red-600" v-if="form.errors.cta_url">{{ form.errors.cta_url }}</div>
                        </div>
                    </div>

                    <div>
                        <label class="text-xs">Image URL</label>
                        <input v-model="form.image" class="mt-1 w-full rounded border bg-transparent p-2" placeholder="https://..." />
                    </div>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div>
                            <label class="text-xs">Categories (CSV of ids or slugs)</label>
                            <input v-model="categoriesCsv" class="mt-1 w-full rounded border bg-transparent p-2" />
                        </div>
                        <div>
                            <label class="text-xs">Tags (CSV of ids or slugs)</label>
                            <input v-model="tagsCsv" class="mt-1 w-full rounded border bg-transparent p-2" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div>
                            <label class="text-xs">Priority</label>
                            <input
                                v-model.number="form.priority"
                                type="number"
                                min="0"
                                max="1000"
                                class="mt-1 w-full rounded border bg-transparent p-2"
                            />
                        </div>
                        <div class="mt-6 flex items-center gap-2">
                            <input id="auto" type="checkbox" v-model="form.post_auto_inject" />
                            <label for="auto" class="text-sm">Auto-inject in posts</label>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <button type="submit" class="rounded bg-primary px-3 py-2 text-white" :disabled="form.processing">Save</button>
                        <label class="flex items-center gap-2"><input type="checkbox" v-model="form.active" /> <span>Active</span></label>
                    </div>
                    <div class="flex gap-2" v-if="props.cta?.id">
                        <button @click.prevent="cloneCta" type="button" class="rounded border px-3 py-2">Clone</button>
                        <button @click.prevent="toggleCta" type="button" class="rounded border px-3 py-2">
                            {{ form.active ? 'Deactivate' : 'Activate' }}
                        </button>
                        <button @click.prevent="destroyCta" type="button" class="rounded border px-3 py-2 text-red-600">Delete</button>
                    </div>
                </form>

                <div class="rounded border p-4">
                    <h3 class="mb-3 font-medium">Live preview</h3>
                    <CtaBlock
                        :cta="
                            {
                                id: props.cta?.id || 0,
                                slug: form.slug || 'preview',
                                title: form.title,
                                description: form.description,
                                type: form.type,
                                cta_text: form.cta_text,
                                cta_url: form.cta_url,
                                image: form.image,
                                position: form.position,
                            } as any
                        "
                        :tracking-enabled="false"
                    />
                    <div class="mt-4 text-xs text-muted-foreground">Links use rel="nofollow sponsored". Preview does not send tracking beacons.</div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
