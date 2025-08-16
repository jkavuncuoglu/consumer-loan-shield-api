<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Link, useForm, router } from '@inertiajs/vue3';
import { ref, onMounted, onBeforeUnmount, watch, computed, nextTick } from 'vue';
import MarkdownIt from 'markdown-it';
import EasyMDE from 'easymde';
import 'easymde/dist/easymde.min.css';
import { createIcons, icons } from 'lucide';
import { Maximize2, Minimize2, XCircle, Save as SaveIcon } from 'lucide-vue-next';
import SeoPanel from './SeoPanel.vue';
import { titleCase } from '@/utils/string';

const props = defineProps<{
    post: any | null;
    statuses: string[];
    categories: { id: number; name: string }[];
    tags: { id: number; name: string }[];
}>();

const form = useForm({
    title: props.post?.title ?? '',
    slug: props.post?.slug ?? '',
    excerpt: props.post?.excerpt ?? '',
    content: props.post?.content ?? '',
    status: props.post?.status ?? props.statuses[0],
    category_id: props.post?.category_id ?? null,
    tags: (props.post?.tags ?? []).map((t: any) => t.id),
    scheduled_at: props.post?.scheduled_at ?? null,
    published_at: props.post?.published_at ?? null,

    // SEO fields
    canonical_url: props.post?.canonical_url ?? '',
    meta_description: props.post?.meta_description ?? props.post?.excerpt ?? '',
    og_title: props.post?.og_title ?? props.post?.title ?? '',
    og_description: props.post?.og_description ?? props.post?.excerpt ?? '',
    og_image: props.post?.og_image ?? '',
    twitter_card: props.post?.twitter_card ?? 'summary_large_image',
    twitter_title: props.post?.twitter_title ?? props.post?.title ?? '',
    twitter_description: props.post?.twitter_description ?? props.post?.excerpt ?? '',
    twitter_image: props.post?.twitter_image ?? '',

    // Schema handling
    auto_schema: props.post?.auto_schema ?? true,
    schema_json: props.post?.schema_json ?? '',
});

const sidebarOpen = ref(true);
function toggleSidebar() {
    sidebarOpen.value = !sidebarOpen.value;
}

// Collapsible sidebar cards
const openSeoBasics = ref(true);
const openStatus = ref(true);
const openScheduling = ref(true);

// Editor: Markdown-only (EasyMDE). Live preview is shown in the sidebar.
const md = new MarkdownIt({
    html: false,
    linkify: true,
    breaks: true,
});

// EasyMDE setup from npm package
const mdTextAreaRef = ref<HTMLTextAreaElement | null>(null);
let easyMde: EasyMDE | null = null;

// Image SEO modal state
const showImageMetaModal = ref(false);
const imageMetaUrl = ref<string | null>(null);
const imageAlt = ref('');
const imageTitle = ref('');
const imageCaption = ref('');

// Open modal after successful upload
function openImageMetaModal(url: string) {
    imageMetaUrl.value = url;
    imageAlt.value = '';
    imageTitle.value = '';
    imageCaption.value = '';
    showImageMetaModal.value = true;
}

function cancelImageMeta() {
    showImageMetaModal.value = false;
    imageMetaUrl.value = null;
}

// Insert markdown with alt/title and optional caption
function confirmImageMeta() {
    if (!easyMde || !imageMetaUrl.value) {
        showImageMetaModal.value = false;
        return;
    }
    const cm = (easyMde as any).codemirror;
    const alt = imageAlt.value?.trim() || 'image';
    const title = imageTitle.value?.trim();
    const caption = imageCaption.value?.trim();

    const titlePart = title ? ` "${title.replace(/"/g, '\\"')}"` : '';
    const md = `![${alt}](${imageMetaUrl.value}${titlePart})`;

    let finalInsert = md;
    if (caption) {
        finalInsert += `\n\n*${caption}*\n`;
    }

    cm.replaceSelection(finalInsert);

    // Reset modal
    showImageMetaModal.value = false;
    imageMetaUrl.value = null;
}

/* ---------- Auto generation & schema preview ---------- */

// Manual override flags
const userEditedSlug = ref(false);
const userEditedExcerpt = ref(false);
const userEditedCanonical = ref(false);
const userEditedOgImage = ref(false);
const userEditedTwitterImage = ref(false);

// Track last auto-picked social image so user changes won't be overridden
const lastAutoSocialImage = ref<string | null>(null);

// Slugify helper
function slugify(input: string): string {
    return input
        .toString()
        .normalize('NFKD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/(^-|-$)+/g, '')
        .substring(0, 80);
}

// Extract first image URL from Markdown
function extractFirstImageUrl(md: string): string | null {
    // ![alt](url "title")
    const re = /!\[[^\]]*\]\((\S+?)(?:\s+"[^"]*")?\)/m;
    const m = re.exec(md || '');
    if (m && m[1]) {
        // Strip trailing punctuation if any
        return m[1].replace(/[),]+$/, '');
    }
    return null;
}

// Build canonical URL from slug and current origin
function buildCanonical(slug: string): string {
    const origin = window.location.origin.replace(/\/$/, '');
    return `${origin}/blog/${slug}`;
}

// Watch title -> generate slug and canonical if not manually set
watch(
    () => form.title,
    (val) => {
        if (!val) return;
        if (!userEditedSlug.value && (!form.slug || form.slug.trim() === '' || form.slug === slugify(val))) {
            const s = slugify(val);
            form.slug = s;
            if (!userEditedCanonical.value && (!form.canonical_url || form.canonical_url.trim() === '')) {
                form.canonical_url = buildCanonical(s);
            }
        }
    },
);

// Track if user manually edited twitter description
const userEditedTwitterDesc = ref(false);

// Watch meta description -> prefill excerpt if user hasn't edited,
// and prefill twitter description unless user changed it
watch(
    () => form.meta_description,
    (val) => {
        if (val && !userEditedExcerpt.value && (!form.excerpt || form.excerpt.trim() === '')) {
            form.excerpt = val.substring(0, 200);
        }
        if (val && !userEditedTwitterDesc.value && (!form.twitter_description || form.twitter_description.trim() === '')) {
            form.twitter_description = val.substring(0, 200);
        }
    },
);

// Watch content -> auto-pick first image as social preview if fields empty / unchanged and not manually edited
watch(
    () => form.content,
    (val) => {
        const first = extractFirstImageUrl(val || '');
        if (!first) return;
        if (!userEditedOgImage.value && (!form.og_image || form.og_image === lastAutoSocialImage.value)) {
            form.og_image = first;
            lastAutoSocialImage.value = first;
        }
        if (!userEditedTwitterImage.value && (!form.twitter_image || form.twitter_image === lastAutoSocialImage.value)) {
            form.twitter_image = first;
            lastAutoSocialImage.value = first;
        }
    },
);

// Schema.org BlogPosting preview
const schemaPreview = computed(() => {
    const image = form.og_image || form.twitter_image || extractFirstImageUrl(form.content || '') || null;
    const url = form.canonical_url || (form.slug ? buildCanonical(form.slug) : null);
    const obj: any = {
        '@context': 'https://schema.org',
        '@type': 'BlogPosting',
        headline: form.title || '',
        description: form.meta_description || '',
        image: image ? [image] : undefined,
        url: url || undefined,
        datePublished: form.published_at || undefined,
        dateModified: form.scheduled_at || form.published_at || undefined,
        author: undefined,
        mainEntityOfPage: url
            ? {
                  '@type': 'WebPage',
                  '@id': url,
              }
            : undefined,
    };
    // Remove undefined keys
    Object.keys(obj).forEach((k) => obj[k] === undefined && delete obj[k]);
    return JSON.stringify(obj, null, 2);
});

async function copySchema() {
    try {
        await navigator.clipboard.writeText(schemaPreview.value);
    } catch (_) {}
}

// Manually set social images from first image if needed
function useFirstImageForSocial() {
    const first = extractFirstImageUrl(form.content || '');
    if (!first) return;
    form.og_image = first;
    form.twitter_image = first;
    lastAutoSocialImage.value = first;
}

// Schema preview tabs: formatted | json
const schemaView = ref<'formatted' | 'json'>('formatted');
const schemaObj = computed<any | null>(() => {
    try {
        return JSON.parse(schemaPreview.value);
    } catch {
        return null;
    }
});

onMounted(async () => {
    if (!mdTextAreaRef.value) return;

    // Helper to create a Lucide placeholder element for the toolbar
    const lucideIcon = (name: string) => {
        const i = document.createElement('i');
        i.setAttribute('data-lucide', name);
        return i;
    };

    easyMde = new EasyMDE({
        element: mdTextAreaRef.value,
        initialValue: form.content || '',
        autoDownloadFontAwesome: false, // we use Lucide instead
        status: false,
        placeholder: 'Write your story in Markdown...',
        spellChecker: false,
        toolbar: [
            // Inline/formatting
            { name: 'bold', action: EasyMDE.toggleBold, title: 'Bold' },
            { name: 'italic', action: EasyMDE.toggleItalic, title: 'Italic' },
            { name: 'strikethrough', action: EasyMDE.toggleStrikethrough, title: 'Strikethrough' },
            '|',
            // Headings
            { name: 'heading-bigger', action: EasyMDE.toggleHeadingBigger, title: 'Heading Bigger' },
            { name: 'heading-smaller', action: EasyMDE.toggleHeadingSmaller, title: 'Heading Smaller' },
            '|',
            // Blocks
            { name: 'quote', action: EasyMDE.toggleBlockquote, title: 'Quote' },
            { name: 'horizontal-rule', action: EasyMDE.drawHorizontalRule, title: 'Horizontal rule' },
            { name: 'clean-block', action: EasyMDE.cleanBlock, title: 'Clean block' },
            '|',
            // Lists
            { name: 'unordered-list', action: EasyMDE.toggleUnorderedList, title: 'Bulleted list' },
            { name: 'ordered-list', action: EasyMDE.toggleOrderedList, title: 'Numbered list' },
            {
                name: 'task-list',
                action: (editor: any) => {
                    if (typeof (EasyMDE as any).toggleTaskList === 'function') {
                        (EasyMDE as any).toggleTaskList(editor);
                    } else {
                        const cm = editor.codemirror;
                        cm.replaceSelection('- [ ] ' + cm.getSelection());
                    }
                },
                title: 'Task list',
            },
            '|',
            // Media/links/tables
            { name: 'link', action: EasyMDE.drawLink, title: 'Insert link' },
            {
                name: 'image',
                title: 'Insert image',
                action: async (_editor: any) => {
                    const picker = document.createElement('input');
                    picker.type = 'file';
                    picker.accept = 'image/*';
                    picker.onchange = async () => {
                        const file = picker.files?.[0];
                        if (!file) return;

                        const fd = new FormData();
                        fd.append('image', file);
                        const token = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content;

                        const resp = await fetch('/admin/content/images/upload', {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                ...(token ? { 'X-CSRF-TOKEN': token } : {}),
                            },
                            body: fd,
                            credentials: 'same-origin',
                        });

                        if (!resp.ok) return;
                        const data = await resp.json().catch(() => null);
                        const url = data?.url;
                        if (!url) return;

                        // Open SEO modal to collect alt/title/caption, then insert markdown
                        openImageMetaModal(url);
                    };
                    picker.click();
                },
            },
            { name: 'table', action: EasyMDE.drawTable, title: 'Insert table' },
            '|',
            // View and help
            { name: 'fullscreen', action: EasyMDE.toggleFullScreen, title: 'Fullscreen' },
            { name: 'guide', action: 'https://www.markdownguide.org/basic-syntax/', title: 'Markdown guide' },
            '|',
            // History
            // { name: 'undo', action: EasyMDE.undo, title: 'Undo' },
            // { name: 'redo', action: EasyMDE.redo, title: 'Redo' },
        ] as any,
    });

    // Replace toolbar icons with Lucide SVGs (no await needed)
    const replaceToolbarIcons = () => {
        const toolbar = document.querySelector('.editor-toolbar');
        if (!toolbar) return;

        const iconMap: Record<string, string> = {
            bold: 'bold',
            italic: 'italic',
            strikethrough: 'strikethrough',
            'inline code': 'code',
            'code block': 'code',
            heading: 'heading-2',
            'heading smaller': 'heading-3',
            'heading bigger': 'heading-1',
            quote: 'quote',
            'bulleted list': 'list',
            'numbered list': 'list-ordered',
            'task list': 'check-square',
            'insert link': 'link',
            'insert image': 'image',
            'insert table': 'table',
            'horizontal rule': 'minus',
            preview: 'eye',
            'side by side': 'columns-2',
            fullscreen: 'maximize-2',
            'markdown guide': 'book-open',
            'clean block': 'eraser',
            undo: 'undo-2',
            redo: 'redo-2',
        };

        toolbar.querySelectorAll('button, a').forEach((btn) => {
            const title = (btn.getAttribute('title') || '').toLowerCase().trim();

            // Exact match, then fuzzy fallback for various locales/cases
            let name = iconMap[title];
            if (!name) {
                if (title.includes('bold')) name = 'bold';
                else if (title.includes('italic')) name = 'italic';
                else if (title.includes('strike')) name = 'strikethrough';
                else if ((title.includes('inline') && title.includes('code')) || title === 'code block' || title.includes('code')) name = 'code';
                else if (title.includes('heading bigger')) name = 'heading-1';
                else if (title.includes('heading smaller')) name = 'heading-3';
                else if (title.includes('heading')) name = 'heading-2';
                else if (title.includes('quote')) name = 'quote';
                else if (title.includes('bulleted') || title.includes('unordered')) name = 'list';
                else if (title.includes('numbered') || title.includes('ordered')) name = 'list-ordered';
                else if (title.includes('task')) name = 'check-square';
                else if (title.includes('link')) name = 'link';
                else if (title.includes('image')) name = 'image';
                else if (title.includes('table')) name = 'table';
                else if (title.includes('horizontal')) name = 'minus';
                else if (title.includes('side')) name = 'columns-2';
                else if (title.includes('full')) name = 'maximize-2';
                else if (title.includes('preview')) name = 'eye';
                else if (title.includes('guide') || title.includes('markdown')) name = 'book-open';
                else if (title.includes('clean')) name = 'eraser';
                else if (title.includes('undo')) name = 'undo-2';
                else if (title.includes('redo')) name = 'redo-2';
            }

            if (name) {
                // Replace only inner content, preserve the element and its listeners
                (btn as HTMLElement).innerHTML = `<i data-lucide="${name}"></i>`;
                (btn as HTMLElement).style.width = 'auto';
                (btn as HTMLElement).style.minWidth = '0';
            }
        });

        createIcons({ icons, attrs: { width: '16', height: '16' } });
    };

    // Ensure DOM is updated, then replace toolbar icons with Lucide
    await nextTick();
    replaceToolbarIcons();

    // Set initial height
    easyMde.codemirror.setSize('100%', sidebarOpen.value ? '48vh' : '75vh');

    // Sync on changes
    easyMde.codemirror.on('change', () => {
        form.content = easyMde?.value() ?? '';
    });
});

// Keep editor in sync if content changes externally
watch(
    () => form.content,
    (val) => {
        if (easyMde && typeof val === 'string' && easyMde.value() !== val) {
            easyMde.value(val);
        }
    },
);

// Adjust height on focus mode toggle
watch(
    () => sidebarOpen.value,
    (open) => {
        if (easyMde) {
            easyMde.codemirror.setSize('100%', open ? '48vh' : '75vh');
        }
    },
);

onBeforeUnmount(() => {
    easyMde = null;
});

const previewHtml = computed(() => md.render(form.content || ''));

// Redirect to index when save succeeds
function submitForm() {
    if (props.post) {
        form.put(route('admin.content.posts.update', props.post.id), {
            onSuccess: () => router.visit(route('admin.content.posts.index')),
        });
    } else {
        form.post(route('admin.content.posts.store'), {
            onSuccess: () => router.visit(route('admin.content.posts.index')),
        });
    }
}
</script>

<template>
    <AdminLayout title="Edit Post">
        <div class="space-y-4 p-6 text-zinc-900 dark:text-zinc-100">
            <!-- Header -->
            <div class="flex items-center justify-between gap-3">
                <h1 class="text-xl font-semibold">{{ props.post ? 'Edit Post' : 'New Post' }}</h1>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="toggleSidebar"
                        class="inline-flex items-center gap-2 rounded border border-zinc-300 bg-white px-3 py-1.5 text-sm text-zinc-800 shadow-sm hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                    >
                        <Maximize2 v-if="sidebarOpen" class="h-4 w-4" />
                        <Minimize2 v-else class="h-4 w-4" />
                        <span>{{ sidebarOpen ? 'Focus mode' : 'Show sidebar' }}</span>
                    </button>
                    <Link
                        :href="route('admin.content.posts.index')"
                        class="inline-flex items-center gap-2 rounded bg-red-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-red-700 focus:ring-2 focus:ring-red-500/30 focus:outline-none dark:bg-red-600 dark:hover:bg-red-500"
                    >
                        <XCircle class="h-4 w-4" />
                        <span>Cancel</span>
                    </Link>
                    <button
                        type="submit"
                        form="postEditForm"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-2 rounded bg-primary px-3 py-1.5 text-sm text-white"
                    >
                        <SaveIcon class="h-4 w-4" />
                        <span>{{ form.processing ? 'Saving...' : 'Save' }}</span>
                    </button>
                </div>
            </div>

            <!-- Form -->
            <form
                id="postEditForm"
                :class="['grid grid-cols-1 gap-6', sidebarOpen ? 'md:grid-cols-10' : 'md:grid-cols-1']"
                @submit.prevent="submitForm"
            >
                <!-- Left: Title & Content (70%) -->
                <div :class="[sidebarOpen ? 'md:col-span-7' : 'md:col-span-10']">
                    <div class="space-y-4">
                        <input
                            v-model="form.title"
                            type="text"
                            placeholder="Title"
                            class="w-full rounded-md border border-zinc-300 bg-white p-3 text-lg font-semibold text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
                        />

                        <!-- Markdown editor (EasyMDE) -->
                        <textarea
                            ref="mdTextAreaRef"
                            :class="[
                                'w-full rounded-md border border-zinc-300 bg-white text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100',
                                sidebarOpen ? 'min-h-[48vh]' : 'min-h-[75vh]',
                            ]"
                        />

                        <!-- Schema preview and helpers -->
                        <div class="space-y-2 rounded-md border border-zinc-200 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-950">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-1">
                                    <h3 class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Schema preview</h3>
                                    <div class="ml-3 rounded border border-zinc-300 p-0.5 text-xs dark:border-zinc-700">
                                        <button
                                            type="button"
                                            :class="[
                                                'rounded px-2 py-0.5',
                                                schemaView === 'formatted'
                                                    ? 'bg-zinc-200 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-100'
                                                    : 'text-zinc-600 dark:text-zinc-400',
                                            ]"
                                            @click="schemaView = 'formatted'"
                                        >
                                            Formatted
                                        </button>
                                        <button
                                            type="button"
                                            :class="[
                                                'rounded px-2 py-0.5',
                                                schemaView === 'json'
                                                    ? 'bg-zinc-200 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-100'
                                                    : 'text-zinc-600 dark:text-zinc-400',
                                            ]"
                                            @click="schemaView = 'json'"
                                        >
                                            JSON
                                        </button>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="useFirstImageForSocial"
                                        class="inline-flex items-center gap-1 rounded border border-zinc-300 bg-white px-2 py-1 text-xs text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                                    >
                                        Use first image for social
                                    </button>
                                    <button
                                        type="button"
                                        @click="copySchema"
                                        class="inline-flex items-center gap-1 rounded bg-primary px-2 py-1 text-xs text-white"
                                    >
                                        Copy
                                    </button>
                                </div>
                            </div>

                            <!-- Formatted view -->
                            <div v-if="schemaView === 'formatted'" class="rounded-md border border-zinc-100 p-3 dark:border-zinc-800">
                                <div v-if="schemaObj" class="space-y-2 text-sm">
                                    <div class="grid grid-cols-3 gap-2">
                                        <div class="text-zinc-500 dark:text-zinc-400">Headline</div>
                                        <div class="col-span-2 text-zinc-900 dark:text-zinc-100">{{ schemaObj.headline || '—' }}</div>

                                        <div class="text-zinc-500 dark:text-zinc-400">Description</div>
                                        <div class="col-span-2 text-zinc-900 dark:text-zinc-100">{{ schemaObj.description || '—' }}</div>

                                        <div class="text-zinc-500 dark:text-zinc-400">URL</div>
                                        <div class="col-span-2">
                                            <a
                                                v-if="schemaObj.url"
                                                :href="schemaObj.url"
                                                target="_blank"
                                                class="text-blue-600 underline dark:text-blue-400"
                                                >{{ schemaObj.url }}</a
                                            >
                                            <span v-else class="text-zinc-900 dark:text-zinc-100">—</span>
                                        </div>

                                        <div class="text-zinc-500 dark:text-zinc-400">Image</div>
                                        <div class="col-span-2">
                                            <div v-if="schemaObj.image && schemaObj.image.length" class="flex items-center gap-2">
                                                <img :src="schemaObj.image[0]" alt="" class="h-10 w-16 rounded object-cover" />
                                                <span class="truncate text-zinc-900 dark:text-zinc-100">{{ schemaObj.image[0] }}</span>
                                            </div>
                                            <span v-else class="text-zinc-900 dark:text-zinc-100">—</span>
                                        </div>

                                        <div class="text-zinc-500 dark:text-zinc-400">Published</div>
                                        <div class="col-span-2 text-zinc-900 dark:text-zinc-100">{{ schemaObj.datePublished || '—' }}</div>

                                        <div class="text-zinc-500 dark:text-zinc-400">Modified</div>
                                        <div class="col-span-2 text-zinc-900 dark:text-zinc-100">{{ schemaObj.dateModified || '—' }}</div>
                                    </div>
                                </div>
                                <div v-else class="text-xs text-red-600">Invalid schema JSON.</div>
                            </div>

                            <!-- JSON view -->
                            <pre
                                v-else
                                class="max-h-64 overflow-auto rounded bg-zinc-50 p-3 text-xs text-zinc-800 dark:bg-zinc-900 dark:text-zinc-100"
                            ><code>{{ schemaPreview }}</code></pre>
                        </div>
                    </div>
                </div>

                <!-- Right: Sidebar (30%) -->
                <aside v-show="sidebarOpen" class="space-y-4 md:sticky md:top-4 md:col-span-3">
                    <!-- Sticky panel header with Save -->
                    <div class="rounded-lg border border-zinc-200 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-950">
                        <div class="flex items-center justify-start">
                            <span class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Post settings</span>
                        </div>
                    </div>

                    <!-- Live preview -->
                    <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                        <div class="mb-2 text-sm font-medium text-zinc-800 dark:text-zinc-200">Preview</div>
                        <div class="blog-content preview-scale prose-sm max-h-80 overflow-auto">
                            <div v-html="previewHtml" />
                        </div>
                    </div>

                    <!-- Slug -->
                    <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                        <label class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-200">Slug</label>
                        <input
                            v-model="form.slug"
                            @input="userEditedSlug = true"
                            type="text"
                            placeholder="Slug (optional)"
                            class="w-full rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
                        />
                    </div>

                    <!-- SEO Basics (moved below Slug) -->
                    <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                      <div class="mb-2 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">SEO Basics</h2>
                        <button
                          type="button"
                          class="inline-flex items-center rounded px-2 py-1 text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-900"
                          @click="openSeoBasics = !openSeoBasics"
                        >
                          <Minimize2 v-if="openSeoBasics" class="h-4 w-4" />
                          <Maximize2 v-else class="h-4 w-4" />
                        </button>
                      </div>
                      <div v-show="openSeoBasics" class="grid gap-3">
                            <div class="flex flex-col gap-2">
                                <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Canonical URL</label>
                                <input
                                    v-model="form.canonical_url"
                                    @input="userEditedCanonical = true"
                                    type="url"
                                    placeholder="https://example.com/your-post"
                                    class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
                                />
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">Preferred URL for search engines.</p>
                            </div>

                            <div class="flex flex-col gap-2">
                                <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200"
                                    >Meta Description <span class="text-red-600">*</span></label
                                >
                                <textarea
                                    v-model="form.meta_description"
                                    rows="3"
                                    maxlength="160"
                                    required
                                    placeholder="Up to ~160 characters describing this post."
                                    class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-400 focus:ring-2 focus:ring-red-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
                                />
                                <div
                                    class="flex justify-between text-xs"
                                    :class="(form.meta_description || '').length ? 'text-zinc-500 dark:text-zinc-400' : 'text-red-600'"
                                >
                                    <span>{{
                                        (form.meta_description || '').length ? 'Shown in search snippets.' : 'Meta description is required.'
                                    }}</span>
                                    <span>{{ (form.meta_description || '').length }}/160</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Excerpt -->
                    <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                        <label class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-200">Excerpt</label>
                        <textarea
                            v-model="form.excerpt"
                            @input="userEditedExcerpt = true"
                            placeholder="Short summary shown in lists and previews"
                            class="w-full rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        ></textarea>
                    </div>

                    <!-- Status / Category / Tags -->
                    <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                      <div class="mb-2 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">Status / Category / Tags</h2>
                        <button
                          type="button"
                          class="inline-flex items-center rounded px-2 py-1 text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-900"
                          @click="openStatus = !openStatus"
                        >
                          <Minimize2 v-if="openStatus" class="h-4 w-4" />
                          <Maximize2 v-else class="h-4 w-4" />
                        </button>
                      </div>
                      <div v-show="openStatus" class="grid gap-3">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-200">Status</label>
                                <select
                                    v-model="form.status"
                                    class="w-full rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                >
                                    <option v-for="s in props.statuses" :key="s" :value="s">{{ titleCase(s) }}</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-200">Category</label>
                                <select
                                    v-model="form.category_id"
                                    class="w-full rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                >
                                    <option :value="null">No category</option>
                                    <option v-for="c in props.categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-200">Tags</label>
                                <select
                                    v-model="form.tags"
                                    multiple
                                    class="w-full rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                >
                                    <option v-for="t in props.tags" :key="t.id" :value="t.id">{{ t.name }}</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Scheduling -->
                    <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                      <div class="mb-2 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">Scheduling</h2>
                        <button
                          type="button"
                          class="inline-flex items-center rounded px-2 py-1 text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-900"
                          @click="openScheduling = !openScheduling"
                        >
                          <Minimize2 v-if="openScheduling" class="h-4 w-4" />
                          <Maximize2 v-else class="h-4 w-4" />
                        </button>
                      </div>
                      <div v-show="openScheduling" class="grid grid-cols-1 gap-3">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-200">Schedule at</label>
                                <input
                                    v-model="form.scheduled_at"
                                    type="datetime-local"
                                    class="w-full rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                />
                            </div>
                            <div v-if="form.status === 'published' && form.published_at">
                                <label class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-200">Published at</label>
                                <input
                                    v-model="form.published_at"
                                    type="datetime-local"
                                    class="w-full rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Publishing -->
                    <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950" v-if="form.status === 'published'">
                        <div class="mb-2 flex items-center justify-between">
                            <h2 class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">Published</h2>
                            <button
                                type="button"
                                class="inline-flex items-center rounded px-2 py-1 text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-900"
                                @click="openSPublishing = !openPublishing"
                            >
                                <Minimize2 v-if="openPublishing" class="h-4 w-4" />
                                <Maximize2 v-else class="h-4 w-4" />
                            </button>
                        </div>
                        <div v-show="openPublishing" class="grid grid-cols-1 gap-3">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-200">Schedule at</label>
                                <input
                                    v-model="form.published_at"
                                    type="datetime-local"
                                    class="w-full rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-200">Published at</label>
                                <input
                                    v-model="form.published_at"
                                    type="datetime-local"
                                    class="w-full rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- SEO -->
                    <SeoPanel
                        :form="form"
                        @twitter-desc-edited="userEditedTwitterDesc = true"
                        @og-image-edited="userEditedOgImage = true"
                        @twitter-image-edited="userEditedTwitterImage = true"
                    />
                </aside>
            </form>

            <!-- Image SEO Modal -->
            <div
                v-if="showImageMetaModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
                role="dialog"
                aria-modal="true"
            >
                <div class="w-full max-w-lg rounded-lg border border-zinc-200 bg-white p-4 shadow-lg dark:border-zinc-800 dark:bg-zinc-950">
                    <h3 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Image details</h3>
                    <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-400">
                        Add alt text, title, and an optional caption for SEO and accessibility.
                    </p>

                    <div class="mt-4 space-y-3">
                        <div class="flex flex-col gap-1.5">
                            <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Alt text</label>
                            <input
                                v-model="imageAlt"
                                type="text"
                                class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                placeholder="Describe the image"
                            />
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Title (optional)</label>
                            <input
                                v-model="imageTitle"
                                type="text"
                                class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                placeholder="Shown as tooltip in some renderers"
                            />
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Caption (optional)</label>
                            <input
                                v-model="imageCaption"
                                type="text"
                                class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                placeholder="Short caption below the image"
                            />
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ imageMetaUrl }}</span>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-end gap-2">
                        <button
                            type="button"
                            @click="cancelImageMeta"
                            class="inline-flex items-center gap-2 rounded border border-zinc-300 bg-white px-3 py-1.5 text-sm text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            @click="confirmImageMeta"
                            class="inline-flex items-center gap-2 rounded bg-primary px-3 py-1.5 text-sm text-white"
                        >
                            Insert
                        </button>
                    </div>
                </div>
            </div>

            <!-- Floating open button when hidden (small helper) -->
            <button
                v-if="!sidebarOpen"
                type="button"
                @click="toggleSidebar"
                class="fixed right-4 bottom-4 rounded-full border border-zinc-300 bg-white px-4 py-2 text-sm text-zinc-800 shadow-md hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
            >
                Show sidebar
            </button>
        </div>
    </AdminLayout>
</template>

<style scoped>
/* Blog content typography for the editor preview — scoped to this component */
.blog-content {
    line-height: 1.75;
}
.blog-content h1 {
    margin: 1.5rem 0 0.75rem;
    font-weight: 800;
    font-size: 2.25rem; /* ~text-4xl */
    line-height: 1.2;
}
.blog-content h2 {
    margin: 1.25rem 0 0.5rem;
    font-weight: 700;
    font-size: 1.875rem; /* ~text-3xl */
    line-height: 1.25;
}
.blog-content h3 {
    margin: 1rem 0 0.5rem;
    font-weight: 700;
    font-size: 1.375rem; /* ~text-xl+ */
    line-height: 1.3;
}
.blog-content p {
    margin: 0.9rem 0;
}
.blog-content a {
    color: #2563eb; /* blue-600 */
    text-decoration: underline;
}
html.dark .blog-content a {
    color: #60a5fa; /* blue-400 */
}
.blog-content ul,
.blog-content ol {
    margin: 0.75rem 0 0.75rem 1.25rem;
}
.blog-content ul {
    list-style: disc;
}
.blog-content ol {
    list-style: decimal;
}
.blog-content blockquote {
    margin: 1rem 0;
    padding: 0.5rem 1rem;
    border-left: 4px solid #e4e4e7; /* zinc-200 */
    color: #3f3f46; /* zinc-700 */
    background: #fafafa; /* zinc-50 */
    border-radius: 6px;
}
html.dark .blog-content blockquote {
    border-left-color: #3f3f46; /* zinc-700 */
    color: #d4d4d8; /* zinc-300 */
    background: #0b0b0c; /* near zinc-950 */
}
.blog-content img {
    border-radius: 0.75rem;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
    max-width: 100%;
    height: auto;
}
html.dark .blog-content img {
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.45);
}
.blog-content code {
    background: #f4f4f5; /* zinc-100 */
    padding: 0.125rem 0.375rem;
    border-radius: 0.375rem;
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, 'Liberation Mono', monospace;
}
html.dark .blog-content code {
    background: #27272a; /* zinc-800 */
}
.blog-content pre {
    background: #0a0a0a;
    color: #e5e7eb;
    padding: 1rem;
    border-radius: 0.5rem;
    overflow: auto;
}

/* Scale down headings inside the sidebar preview for a compact look */
.preview-scale h1 {
    font-size: 1.5rem;
}
.preview-scale h2 {
    font-size: 1.25rem;
}
.preview-scale h3 {
    font-size: 1.125rem;
}
.preview-scale p,
.preview-scale li {
    font-size: 0.9rem;
}
/* Normalize EasyMDE toolbar to avoid oversized buttons (e.g., table) */
:deep(.editor-toolbar) {
    display: flex;
    flex-wrap: wrap;
    gap: 2px;
}
:deep(.editor-toolbar a, .editor-toolbar button) {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: auto !important;
    min-width: 0 !important;
    max-width: none !important;
    padding: 4px 6px;
}
:deep(.editor-toolbar a i),
:deep(.editor-toolbar a svg),
:deep(.editor-toolbar button i),
:deep(.editor-toolbar button svg) {
    width: 16px;
    height: 16px;
    stroke-width: 2;
    vertical-align: middle;
}
</style>
