<script setup lang="ts">
import ImagePreviewCard from '@/components/admin/ImagePreviewCard.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { titleCase } from '@/utils/string';
import { Link, router, useForm } from '@inertiajs/vue3';
import EasyMDE from 'easymde';
import 'easymde/dist/easymde.min.css';
import { createIcons, icons } from 'lucide';
import { Maximize2, Minimize2, MinusSquare, PlusSquare, Save as SaveIcon, XCircle, X as XIcon, Trash2 } from 'lucide-vue-next';
import MarkdownIt from 'markdown-it';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import SeoPanel from './SeoPanel.vue';
import MediaManagerModal from '@/components/admin/MediaManagerModal.vue';

const props = defineProps<{
    post: any | null;
    statuses: string[];
    categories: { id: number; name: string; children?: { id: number; name: string; parent_id: number }[] }[];
    tags: { id: number; name: string }[];
    templates?: Record<string, string>;
}>();

const form = useForm({
    title: props.post?.title ?? '',
    slug: (props.post?.slug ?? '').split('/').pop() ?? '',
    excerpt: props.post?.excerpt ?? '',
    content: props.post?.content ?? '',
    status: props.post?.status ?? 'draft',
    category_id: props.post?.category_id ?? null,
    tags: (props.post?.tags ?? []).map((t: any) => t.id),
    scheduled_at: props.post?.scheduled_at ?? null,
    published_at: props.post?.published_at ?? null,

    // SEO fields
    canonical_url: props.post?.canonical_url ?? '',
    meta_title: props.post?.meta_title ?? props.post?.title ?? '',
    meta_keywords: props.post?.meta_keywords ?? '',
    meta_description: props.post?.meta_description ?? props.post?.excerpt ?? '',
    og_title: props.post?.og_title ?? props.post?.title ?? '',
    og_description: props.post?.og_description ?? props.post?.excerpt ?? '',
    twitter_card: props.post?.twitter_card ?? 'summary_large_image',
    twitter_title: props.post?.twitter_title ?? props.post?.title ?? '',
    twitter_description: props.post?.twitter_description ?? props.post?.excerpt ?? '',

    // Template (from Pages)
    template: props.post?.template ?? (props.templates ? Object.keys(props.templates)[0] ?? '' : ''),

    // Social/primary images
    primary_image: props.post?.primary_image ?? '',
    og_image_url: props.post?.og_image_url ?? props.post?.og_image ?? '',
    twitter_image_url: props.post?.twitter_image_url ?? props.post?.twitter_image ?? '',

    // Schema handling
    auto_schema: props.post?.auto_schema ?? true,
    schema_json: props.post?.schema_json ?? '',

    // Front-end flags to inform backend about manual edits this session
    userEditedSlug: false,
    userEditedCanonical: false,
});

// Optional extra payload not typed on the form
(form as any).schema = props.post?.schema ?? '';

// Tabs and preview modal state
const activeTab = ref<'edit' | 'seo' | 'revisions'>('edit');
const showPreviewModal = ref(false);
function openPreview() {
    showPreviewModal.value = true;
}
function closePreview() {
    showPreviewModal.value = false;
}
function onPreviewKeydown(e: KeyboardEvent) {
    if (e.key === 'Escape') {
        e.preventDefault();
        closePreview();
    }
}

// Revisions state (lazy-loaded)
const revisionsLoaded = ref(false);
const revisionsSummary = ref<{ last?: any; count: number }>({ count: 0 });
const revisions = ref<any[]>([]);
const selectedRevisionIndex = ref(0);
const selectedRevision = computed(() => revisions.value[selectedRevisionIndex.value] || null);
const selectedRevisionHtml = computed(() => md.render((selectedRevision.value?.content ?? '') || ''));

async function loadRevisionsSummary() {
    if (!props.post?.id) return;
    try {
        const resp = await fetch(`/admin/content/posts/${props.post.id}/revisions/summary`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        if (resp.ok) {
            const data = await resp.json().catch(() => null);
            if (data) {
                revisionsSummary.value = { last: data.last ?? undefined, count: data.count ?? 0 };
            }
        }
    } catch {}
}

async function loadRevisions() {
    if (!props.post?.id || revisionsLoaded.value) return;
    try {
        const resp = await fetch(`/admin/content/posts/${props.post.id}/revisions`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        if (resp.ok) {
            const data = await resp.json().catch(() => null);
            if (Array.isArray(data)) {
                revisions.value = data;
                selectedRevisionIndex.value = Math.max(0, data.length - 1);
                revisionsLoaded.value = true;
            }
        }
    } catch {}
}

async function restoreSelectedRevision() {
    const rev = selectedRevision.value;
    if (!props.post?.id || !rev?.id) return; // only actual stored revisions can be restored

    const token = (document.querySelector('meta[name=\"csrf-token\"]') as HTMLMetaElement)?.content;
    const resp = await fetch(`/admin/content/posts/${props.post.id}/revisions/${rev.id}/restore`, {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            ...(token ? { 'X-CSRF-TOKEN': token } : {}),
            Accept: 'application/json',
        },
        credentials: 'same-origin',
    });

    if (resp.ok) {
        // Reload current page to show restored content and refresh revisions
        window.location.reload();
    }
}

// Lazy-load revisions when tab is opened
watch(
    () => activeTab.value,
    async (t) => {
        if (t === 'revisions') {
            await loadRevisionsSummary();
            await loadRevisions();
        }
    },
);

const sidebarOpen = ref(true);
function toggleSidebar() {
    sidebarOpen.value = !sidebarOpen.value;
}

function deleteFromEdit() {
    if (!props.post?.id) return;
    if (!confirm('Archive this post? You can restore it from Archived Posts.')) return;
    router.delete(route('admin.content.posts.destroy', props.post.id), {
        preserveScroll: true,
        onSuccess: () => router.visit(route('admin.content.posts.index')),
    });
}

// Collapsible sidebar cards
const openSeoBasics = ref(true);
const openStatus = ref(true);
const openScheduling = ref(true);

// Categories tree state and modal management
const expanded = ref<Set<number>>(new Set());
const showCategoriesModal = ref(false);
const newCategoryName = ref('');
const newCategoryParentId = ref<number | null>(null);

function toggleExpand(id: number) {
    const s = new Set(expanded.value);
    if (s.has(id)) s.delete(id);
    else s.add(id);
    expanded.value = s;
}

async function createCategory() {
    if (!newCategoryName.value.trim()) return;
    const fd = new FormData();
    fd.append('name', newCategoryName.value.trim());
    if (newCategoryParentId.value) fd.append('parent_id', String(newCategoryParentId.value));
    const token = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content;

    const resp = await fetch('/admin/content/categories', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            ...(token ? { 'X-CSRF-TOKEN': token } : {}),
        },
        body: fd,
        credentials: 'same-origin',
    });
    if (resp.ok) {
        newCategoryName.value = '';
        newCategoryParentId.value = null;
        showCategoriesModal.value = false;
        // Refresh categories list on the page
        const anyRouter: any = router as any;
        if (anyRouter?.reload) {
            anyRouter.reload({ only: ['categories'] });
        } else {
            window.location.reload();
        }
    }
}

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

/* ---------- Primary / Social Image Picker ---------- */

// Manual override for primary image selection
const userEditedPrimaryImage = ref(false);

// Picker modal state
const imagePickerOpen = ref(false);
const imagePickerTarget = ref<'primary' | 'og' | 'twitter'>('primary');
const allContentImages = ref<string[]>([]);
const pickerVisibleImages = ref<string[]>([]);
const pickerPage = ref(1);
const pickerPageSize = 24;
const pickerContainerRef = ref<HTMLElement | null>(null);
const recentlyAddedUrl = ref<string | null>(null);

// Extract all image URLs from Markdown or embedded HTML
function extractAllImageUrlsFromContent(mdText: string): string[] {
    const urls: string[] = [];
    if (!mdText) return urls;
    // Markdown images: ![alt](url "title")
    const mdRe = /!\[[^\]]*]\((\S+?)(?:\s+"[^"]*")?\)/g;
    let m: RegExpExecArray | null;
    while ((m = mdRe.exec(mdText)) !== null) {
        if (m[1]) urls.push(m[1].replace(/[),]+$/, ''));
    }
    // HTML <img src="...">
    const htmlRe = /<img[^>]+src=['"]([^'"]+)['"][^>]*>/gi;
    let h: RegExpExecArray | null;
    while ((h = htmlRe.exec(mdText)) !== null) {
        if (h[1]) urls.push(h[1]);
    }
    // Deduplicate preserving order
    const seen = new Set<string>();
    const unique = urls.filter((u) => {
        if (seen.has(u)) return false;
        seen.add(u);
        return true;
    });
    return unique;
}

function refreshAllContentImages() {
    allContentImages.value = extractAllImageUrlsFromContent(form.content || '');
}
watch(
    () => form.content,
    () => refreshAllContentImages(),
);
onMounted(() => refreshAllContentImages());

// --- Media Manager Modal (for editor and social images) ---
const showMediaManager = ref(false);
const mediaContext = ref<'editor' | 'primary' | 'og' | 'twitter'>('editor');
function openMediaManager(ctx: 'editor' | 'primary' | 'og' | 'twitter') {
    mediaContext.value = ctx;
    showMediaManager.value = true;
}
function onMediaSelected(payload: { id: number; url: string; alt: string; title?: string; caption?: string }) {
    const url = payload.url;
    if (mediaContext.value === 'editor') {
        if (!easyMde) return;
        const cm = (easyMde as any).codemirror;
        const alt = (payload.alt || 'image').trim();
        const title = (payload.title || '').trim();
        const caption = (payload.caption || '').trim();
        const titlePart = title ? ` "${title.replace(/"/g, '\"')}"` : '';
        let mdInsert = `![${alt}](${url}${titlePart})`;
        if (caption) mdInsert += `\n\n*${caption}*\n`;
        cm.replaceSelection(mdInsert);
    } else if (mediaContext.value === 'primary') {
        form.primary_image = url;
        userEditedPrimaryImage.value = true;
    } else if (mediaContext.value === 'og') {
        form.og_image_url = url;
        userEditedOgImageUrl.value = true;
    } else if (mediaContext.value === 'twitter') {
        form.twitter_image_url = url;
        userEditedTwitterImageUrl.value = true;
    }
    showMediaManager.value = false;
}



// eslint-disable-next-line @typescript-eslint/no-unused-vars
function openImagePicker(target: 'primary' | 'og' | 'twitter') {
    imagePickerTarget.value = target;
    pickerPage.value = 1;

    // Ensure current selection appears in list
    const current = target === 'primary' ? form.primary_image : target === 'og' ? form.og_image_url : form.twitter_image_url;

    const base = extractAllImageUrlsFromContent(form.content || '');
    const list = current && current.length ? [current, ...base] : base.slice();
    // Dedup
    const seen = new Set<string>();
    const unique = list.filter((u) => {
        if (seen.has(u)) return false;
        seen.add(u);
        return true;
    });

    allContentImages.value = unique;
    pickerVisibleImages.value = unique.slice(0, pickerPageSize);
    imagePickerOpen.value = true;

    // After open, attach scroll listener for infinite scroll
    setTimeout(() => {
        const el = pickerContainerRef.value;
        if (!el) return;
        el.onscroll = () => {
            if (el.scrollTop + el.clientHeight >= el.scrollHeight - 100) {
                // near bottom, load next page
                const next = pickerPage.value + 1;
                const end = next * pickerPageSize;
                if (pickerVisibleImages.value.length < allContentImages.value.length) {
                    pickerPage.value = next;
                    pickerVisibleImages.value = allContentImages.value.slice(0, end);
                }
            }
        };
        // Scroll to recently added if any
        if (recentlyAddedUrl.value) {
            const item = el.querySelector<HTMLElement>(`[data-url="${CSS.escape(recentlyAddedUrl.value)}"]`);
            if (item) item.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }, 0);
}

function closeImagePicker() {
    imagePickerOpen.value = false;
}

function choosePickerImage(url: string) {
    if (!url) return;
    if (imagePickerTarget.value === 'primary') {
        form.primary_image = url;
        userEditedPrimaryImage.value = true;
    } else if (imagePickerTarget.value === 'og') {
        form.og_image_url = url;
        userEditedOgImageUrl.value = true;
    } else {
        form.twitter_image_url = url;
        userEditedTwitterImageUrl.value = true;
    }
    closeImagePicker();
}

async function uploadCustomPickerImage() {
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

        // Prepend to lists and remember to scroll to it
        recentlyAddedUrl.value = url;

        // Ensure the image appears in the master and visible lists
        const base = allContentImages.value.slice();
        if (!base.includes(url)) base.unshift(url);
        allContentImages.value = base;

        // Expand visible set if needed
        const alreadyVisible = pickerVisibleImages.value.includes(url);
        if (!alreadyVisible) {
            pickerVisibleImages.value = [url, ...pickerVisibleImages.value];
        }

        // Scroll into view once rendered
        setTimeout(() => {
            const el = pickerContainerRef.value;
            if (!el) return;
            const item = el.querySelector<HTMLElement>(`[data-url="${CSS.escape(url)}"]`);
            if (item) item.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }, 50);
    };
    picker.click();
}

/* ---------- Auto generation & schema preview ---------- */

// Manual override flags
const userEditedSlug = ref(false);
const userEditedExcerpt = ref(false);
const userEditedCanonical = ref(false);
const userEditedOgImageUrl = ref(false);
const userEditedTwitterImageUrl = ref(false);
const userEditedMetaTitle = ref(false);
const userEditedMetaKeywords = ref(false);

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

// SEO helpers: keywords and meta title normalization
const STOP_WORDS = new Set([
    'a',
    'an',
    'and',
    'are',
    'as',
    'at',
    'be',
    'but',
    'by',
    'for',
    'if',
    'in',
    'into',
    'is',
    'it',
    'no',
    'not',
    'of',
    'on',
    'or',
    's',
    'such',
    't',
    'that',
    'the',
    'their',
    'then',
    'there',
    'these',
    'they',
    'this',
    'to',
    'was',
    'will',
    'with',
    'your',
    'our',
    'from',
    'you',
    'we',
    'us',
    'how',
    'what',
    'why',
    'when',
    'where',
]);

function deriveKeywordsFromTitle(title: string): string {
    const words = (title || '')
        .toLowerCase()
        .split(/[^a-z0-9]+/)
        .map((w) => w.trim())
        .filter((w) => w.length >= 3 && !STOP_WORDS.has(w));
    const dedup: string[] = [];
    const seen = new Set<string>();
    for (const w of words) {
        if (!seen.has(w)) {
            dedup.push(w);
            seen.add(w);
        }
    }
    // Limit to 8-10 keywords
    return dedup.slice(0, 10).join(', ');
}

function normalizeKeywords(input: string): string {
    const parts = (input || '')
        .split(',')
        .map((p) => p.trim())
        .filter(Boolean);
    const out: string[] = [];
    const seen = new Set<string>();
    for (const p of parts) {
        const key = p.toLowerCase();
        if (!seen.has(key)) {
            out.push(p);
            seen.add(key);
        }
        if (out.length >= 10) break;
    }
    let result = out.join(', ');
    if (result.length > 255) {
        // Trim to last comma under 255
        result = result.substring(0, 255);
        const lastComma = result.lastIndexOf(',');
        if (lastComma > 0) result = result.substring(0, lastComma);
    }
    return result;
}

// SEO computed helpers for UI
const metaTitleLen = computed(() => (form.meta_title || '').trim().length);
const metaTitleStatus = computed(() => {
    const l = metaTitleLen.value;
    if (l === 0) return 'empty';
    if (l < 30) return 'short';
    if (l <= 60) return 'good';
    return 'long';
});

const keywordsCount = computed(() => {
    const parts = (form.meta_keywords || '')
        .split(',')
        .map((p) => p.trim())
        .filter(Boolean);
    return parts.length;
});
const keywordsStatus = computed(() => {
    const c = keywordsCount.value;
    if (c === 0) return 'empty';
    if (c > 10) return 'too_many';
    return 'good';
});

// Google SERP preview computed values
const serpTitle = computed(() => (form.meta_title || '').trim() || (form.title || '').trim());
const serpUrl = computed(() => {
    const canon = (form.canonical_url || '').trim();
    if (canon) return canon;
    const slug = (form.slug || '').trim() || buildPathStyleSlug(form.title || '');
    return buildCanonical(slug);
});
const serpDescription = computed(() => (form.meta_description || '').trim() || (form.excerpt || '').trim());

// Build category path segments from current selection
function categoryPathSegments(selectedId: number | null): string[] {
    const segments: string[] = [];
    if (!selectedId) return segments;

    const roots = (props.categories as any[]) || [];
    for (const root of roots) {
        const rootSlug = root.slug || slugify(root.name || '');
        if (root.id === selectedId) {
            segments.push(rootSlug);
            break;
        }
        const children = (root.children as any[]) || [];
        const child = children.find((c) => c.id === selectedId);
        if (child) {
            const childSlug = child.slug || slugify(child.name || '');
            segments.push(rootSlug, childSlug);
            break;
        }
    }
    return segments;
}

// Non-editable prefix used in the slug UI
const slugPrefix = computed(() => categoryPathSegments((form.category_id as any) ?? null).filter(Boolean).join('/'));

// Build a path-style slug: category/subcategory/title-slug
function buildPathStyleSlug(title: string): string {
    const t = slugify(title || '');
    return t;
}

// Build canonical URL using a full path slug when available
function buildCanonical(slug: string): string {
    const origin = window.location.origin.replace(/\/$/, '');
    // If slug already contains '/', treat it as a full path
    const path = slug.includes('/') ? slug : [...categoryPathSegments((form.category_id as any) ?? null), slug].filter(Boolean).join('/');

    return `${origin}/blog/${path}`;
}

// Watch title -> generate path-style slug and canonical if not manually set, and prefill meta fields
watch(
    () => form.title,
    (val) => {
        if (!val) return;
        if (!userEditedSlug.value) {
            const s = buildPathStyleSlug(val);
            form.slug = s;
            if (!userEditedCanonical.value && (!form.canonical_url || form.canonical_url.trim() === '')) {
                form.canonical_url = buildCanonical(s);
            }
        }
        // Prefill meta title and keywords if not edited by user
        if (!userEditedMetaTitle.value && (!form.meta_title || form.meta_title.trim() === '')) {
            form.meta_title = String(val).trim().substring(0, 60);
        }
        if (!userEditedMetaKeywords.value && (!form.meta_keywords || form.meta_keywords.trim() === '')) {
            form.meta_keywords = deriveKeywordsFromTitle(String(val));
        }
    },
);

// When category selection changes, refresh slug and canonical if user hasn't overridden them
watch(
    () => form.category_id,
    () => {
        if (!userEditedSlug.value) {
            const titleForSlug = (form.title || '').trim() || (form.slug || '').split('/').pop() || '';
            form.slug = buildPathStyleSlug(titleForSlug);
        }
        if (!userEditedCanonical.value && (form.slug || '').trim() !== '') {
            form.canonical_url = buildCanonical(form.slug);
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

// Watch content -> auto-pick first image only if the field has not been set yet and not manually overridden
watch(
    () => form.content,
    (val) => {
        const first = extractFirstImageUrl(val || '');
        if (!first) return;

        // URL override fields — only set if empty
        if (!userEditedOgImageUrl.value && !form.og_image_url) {
            form.og_image_url = first;
        }
        if (!userEditedTwitterImageUrl.value && !form.twitter_image_url) {
            form.twitter_image_url = first;
        }

        // Primary image default from first image — only if empty
        if (!userEditedPrimaryImage.value && !form.primary_image) {
            form.primary_image = first;

            // Align social previews only if they are still unset
            if (!userEditedOgImageUrl.value && !form.og_image_url) {
                form.og_image_url = first;
            }
            if (!userEditedTwitterImageUrl.value && !form.twitter_image_url) {
                form.twitter_image_url = first;
            }
        }

        lastAutoSocialImage.value = first;
    },
);

// Mark URL overrides as user-edited when they diverge from auto-picked value
watch(
    () => form.og_image_url,
    (val) => {
        if (val && val !== lastAutoSocialImage.value) {
            userEditedOgImageUrl.value = true;
        }
    },
);
watch(
    () => form.twitter_image_url,
    (val) => {
        if (val && val !== lastAutoSocialImage.value) {
            userEditedTwitterImageUrl.value = true;
        }
    },
);

// Schema.org BlogPosting preview
const schemaPreview = computed(() => {
    const imgPrimary = form.primary_image;
    const image = imgPrimary || form.og_image_url || form.twitter_image_url || extractFirstImageUrl(form.content || '') || null;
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
    await navigator.clipboard.writeText(schemaPreview.value);
}

// Manually set social images from first image if needed
function useFirstImageForSocial() {
    const first = extractFirstImageUrl(form.content || '');
    if (!first) return;
    form.og_image_url = first;
    form.twitter_image_url = first;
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
                action: () => {
                    openMediaManager('editor');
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
    // Ensure submission includes social/primary images:
    // if any are missing, fill from first image in content.
    const first = extractFirstImageUrl(form.content || '') || '';

    if (!form.og_image_url && first) {
        form.og_image_url = first;
    }
    if (!form.twitter_image_url && first) {
        form.twitter_image_url = first;
    }
    if (!form.primary_image && first) {
        form.primary_image = first;
    }

    // Ensure SEO essentials are filled with best-practice fallbacks
    const titleStr = String(form.title || '').trim();
    if (!form.meta_title || form.meta_title.trim() === '') {
        form.meta_title = titleStr.substring(0, 60);
    } else {
        form.meta_title = form.meta_title.trim().substring(0, 60);
    }
    if (!form.meta_keywords || form.meta_keywords.trim() === '') {
        form.meta_keywords = normalizeKeywords(deriveKeywordsFromTitle(titleStr));
    } else {
        form.meta_keywords = normalizeKeywords(form.meta_keywords);
    }

    // Sanitize slug: ensure only title-based slug (no categories)
    const currentSlug = String(form.slug || '').trim();
    const lastSegment = currentSlug.split('/').pop() || '';
    const baseForSlug = lastSegment || titleStr;
    form.slug = slugify(baseForSlug);

    (form as any).schema = schemaPreview.value;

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
                <h1 class="text-xl font-semibold">
                    <span v-if="props.post">
                        Edit Post
                        <span class="ml-2 text-sm font-normal text-zinc-500">({{ titleCase(props.post?.status ?? form.status ?? 'draft') }})</span>
                    </span>
                    <span v-else>New Post</span>
                </h1>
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
                    <button
                        v-if="props.post"
                        type="button"
                        @click="deleteFromEdit"
                        class="inline-flex items-center gap-2 rounded border border-red-200 bg-white px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-50 focus:outline-none dark:border-red-700/50 dark:bg-zinc-900 dark:text-red-300 dark:hover:bg-red-950/30"
                    >
                        <Trash2 class="h-4 w-4" />
                        <span>Delete</span>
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

            <!-- Tabs -->
            <div class="border-b border-zinc-200 dark:border-zinc-800">
                <nav class="-mb-px flex gap-6">
                    <button
                        type="button"
                        class="border-b-2 px-2 py-2 text-sm"
                        :class="
                            activeTab === 'edit'
                                ? 'border-primary text-primary'
                                : 'border-transparent text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200'
                        "
                        @click="activeTab = 'edit'"
                    >
                        Edit Post
                    </button>
                    <button
                        type="button"
                        class="border-b-2 px-2 py-2 text-sm"
                        :class="
                            activeTab === 'seo'
                                ? 'border-primary text-primary'
                                : 'border-transparent text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200'
                        "
                        @click="activeTab = 'seo'"
                    >
                        SEO
                    </button>
                    <button
                        type="button"
                        class="ml-auto border-b-2 px-2 py-2 text-sm"
                        :class="
                            activeTab === 'revisions'
                                ? 'border-primary text-primary'
                                : 'border-transparent text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200'
                        "
                        @click="activeTab = 'revisions'"
                    >
                        Revisions
                    </button>
                </nav>
            </div>

            <!-- Form -->
            <form
                v-show="activeTab === 'edit'"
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

                        <!-- Slug -->
                        <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                            <label class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-200">Slug</label>
                            <div class="flex items-stretch rounded-md border border-zinc-300 dark:border-zinc-700 overflow-hidden">
                                <span class="px-2 bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300 flex items-center select-none">
                                    /blog/<span v-if="slugPrefix">{{ slugPrefix }}/</span>
                                </span>
                                <input
                                    v-model="form.slug"
                                    @input="
                                        userEditedSlug = true;
                                        (form as any).userEditedSlug = true;
                                    "
                                    type="text"
                                    placeholder="title-slug"
                                    class="flex-1 min-w-0 border-0 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:ring-0 focus:outline-none dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
                                />
                            </div>
                            <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">Full URL preview: {{ buildCanonical(form.slug || '') }}</p>
                        </div>

                        <!-- Markdown editor (EasyMDE) -->
                        <textarea
                            ref="mdTextAreaRef"
                            :class="[
                                'w-full rounded-md border border-zinc-300 bg-white text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100',
                                sidebarOpen ? 'min-h-[48vh]' : 'min-h-[75vh]',
                            ]"
                        />

                        <!-- SEO Basics (moved below Slug) -->
                        <div v-if="false" class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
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
                                        @input="
                                            userEditedCanonical = true;
                                            (form as any).userEditedCanonical = true;
                                        "
                                        type="url"
                                        placeholder="https://example.com/your-post"
                                        class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
                                    />
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400">Preferred URL for search engines.</p>
                                </div>

                                <!-- Meta Title -->
                                <div class="flex flex-col gap-2">
                                    <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Meta Title</label>
                                    <input
                                        v-model="form.meta_title"
                                        @input="userEditedMetaTitle = true"
                                        type="text"
                                        maxlength="70"
                                        placeholder="SEO title shown in SERPs (aim for 30–60 characters)."
                                        class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
                                    />
                                    <div
                                        class="flex justify-between text-xs"
                                        :class="metaTitleStatus === 'good' ? 'text-zinc-500 dark:text-zinc-400' : 'text-amber-600'"
                                    >
                                        <span>
                                            {{
                                                metaTitleStatus === 'empty'
                                                    ? 'Provide a clear, unique title.'
                                                    : metaTitleStatus === 'short'
                                                      ? 'Title may be too short.'
                                                      : metaTitleStatus === 'long'
                                                        ? 'Title may be truncated in search results.'
                                                        : 'Looks good.'
                                            }}
                                        </span>
                                        <span>{{ metaTitleLen }}/60</span>
                                    </div>
                                </div>

                                <!-- Meta Keywords -->
                                <div class="flex flex-col gap-2">
                                    <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Meta Keywords</label>
                                    <input
                                        v-model="form.meta_keywords"
                                        @input="userEditedMetaKeywords = true"
                                        @blur="form.meta_keywords = normalizeKeywords(form.meta_keywords || '')"
                                        type="text"
                                        maxlength="255"
                                        placeholder="Comma-separated keywords (1–10)."
                                        class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
                                    />
                                    <div
                                        class="flex justify-between text-xs"
                                        :class="keywordsStatus === 'good' ? 'text-zinc-500 dark:text-zinc-400' : 'text-amber-600'"
                                    >
                                        <span>
                                            {{
                                                keywordsStatus === 'empty'
                                                    ? 'Add 1–10 relevant keywords separated by commas.'
                                                    : keywordsStatus === 'too_many'
                                                      ? 'Limit keywords to 10 for clarity.'
                                                      : 'Looks good.'
                                            }}
                                        </span>
                                        <span>{{ keywordsCount }} keyword{{ keywordsCount === 1 ? '' : 's' }}</span>
                                    </div>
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

                        <!-- Schema preview and helpers -->
                        <div v-if="false" class="space-y-2 rounded-md border border-zinc-200 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-950">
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
                                                class="text-emerald-600 underline dark:text-emerald-400"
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

                    <!-- Live preview (miniature, clickable) -->
                    <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                        <div class="mb-2 text-sm font-medium text-zinc-800 dark:text-zinc-200">Preview</div>
                        <div
                            class="group rounded-md border border-transparent p-2 transition hover:border-zinc-300 hover:bg-zinc-50 dark:hover:border-zinc-700 dark:hover:bg-zinc-900"
                            role="button"
                            tabindex="0"
                            @click="openPreview"
                            @keydown.enter.prevent="openPreview"
                            @keydown.space.prevent="openPreview"
                            title="Click to enlarge preview"
                        >
                            <div class="blog-content preview-scale prose-sm preview-clickable max-h-80 overflow-auto">
                                <h1 v-if="form.title" class="mb-2 text-2xl leading-tight font-extrabold">
                                    {{ form.title }}
                                </h1>
                                <div v-html="previewHtml" />
                            </div>
                            <div class="mt-2 flex items-center justify-end">
                                <span
                                    class="inline-flex items-center gap-1 text-xs text-emerald-600 underline decoration-dotted group-hover:decoration-solid dark:text-emerald-400"
                                >
                                    Open large preview
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Image previews -->
                    <ImagePreviewCard label="Primary image" :src="form.primary_image" @click="openMediaManager('primary')" />
                    <ImagePreviewCard label="Open Graph image" :src="form.og_image_url" @click="openMediaManager('og')" />
                    <ImagePreviewCard label="Twitter image" :src="form.twitter_image_url" @click="openMediaManager('twitter')" />

                    <!-- Categories (hierarchical) -->
                    <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                        <div class="mb-2 flex items-center justify-between">
                            <h2 class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">Categories</h2>
                            <button
                                type="button"
                                class="inline-flex items-center gap-2 rounded border border-zinc-300 bg-white px-2 py-1 text-xs text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                                @click="showCategoriesModal = true"
                            >
                                Manage Categories
                            </button>
                        </div>

                        <div class="mb-3">
                            <button type="button" class="text-xs text-emerald-600 underline dark:text-emerald-400" @click="form.category_id = null">
                                Clear selection (No category)
                            </button>
                        </div>

                        <ul class="space-y-1">
                            <li v-for="cat in props.categories" :key="cat.id" class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <button
                                        v-if="(cat.children?.length || 0) > 0"
                                        type="button"
                                        class="inline-flex items-center rounded p-1 hover:bg-zinc-100 dark:hover:bg-zinc-900"
                                        @click="toggleExpand(cat.id)"
                                        :aria-expanded="expanded.has(cat.id)"
                                    >
                                        <MinusSquare v-if="expanded.has(cat.id)" class="h-4 w-4" />
                                        <PlusSquare v-else class="h-4 w-4" />
                                    </button>
                                    <span v-else class="inline-block w-4"></span>

                                    <label class="flex cursor-pointer items-center gap-2">
                                        <input
                                            type="radio"
                                            name="category"
                                            :value="cat.id"
                                            v-model="form.category_id"
                                            class="h-4 w-4 text-primary focus:ring-primary"
                                        />
                                        <span class="text-sm text-zinc-800 dark:text-zinc-200">{{ cat.name }}</span>
                                    </label>
                                </div>

                                <ul
                                    v-if="(cat.children?.length || 0) > 0 && expanded.has(cat.id)"
                                    class="mt-1 ml-6 space-y-1 border-l border-zinc-200 pl-3 dark:border-zinc-800"
                                >
                                    <li v-for="sub in cat.children" :key="sub.id" class="flex items-center gap-2">
                                        <span class="inline-block w-4"></span>
                                        <label class="flex cursor-pointer items-center gap-2">
                                            <input
                                                type="radio"
                                                name="category"
                                                :value="sub.id"
                                                v-model="form.category_id"
                                                class="h-4 w-4 text-primary focus:ring-primary"
                                            />
                                            <span class="text-sm text-zinc-800 dark:text-zinc-200">{{ sub.name }}</span>
                                        </label>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </div>

                    <!-- Categories Modal -->
                    <div
                        v-if="showCategoriesModal"
                        class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
                        role="dialog"
                        aria-modal="true"
                    >
                        <div class="w-full max-w-lg rounded-lg border border-zinc-200 bg-white p-4 shadow-lg dark:border-zinc-800 dark:bg-zinc-950">
                            <h3 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Manage Categories</h3>
                            <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-400">Add a new category or subcategory.</p>

                            <div class="mt-4 space-y-3">
                                <div class="flex flex-col gap-1.5">
                                    <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Name</label>
                                    <input
                                        v-model="newCategoryName"
                                        type="text"
                                        class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                        placeholder="Category name"
                                    />
                                </div>

                                <div class="flex flex-col gap-1.5">
                                    <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Parent (optional)</label>
                                    <select
                                        v-model="newCategoryParentId"
                                        class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                    >
                                        <option :value="null">No parent (top-level)</option>
                                        <option v-for="c in props.categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mt-4 flex items-center justify-end gap-2">
                                <button
                                    type="button"
                                    @click="showCategoriesModal = false"
                                    class="inline-flex items-center gap-2 rounded border border-zinc-300 bg-white px-3 py-1.5 text-sm text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                                >
                                    Close
                                </button>
                                <button
                                    type="button"
                                    @click="createCategory"
                                    class="inline-flex items-center gap-2 rounded bg-primary px-3 py-1.5 text-sm text-white"
                                >
                                    Add
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Tags -->
                    <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                        <div class="mb-2 flex items-center justify-between">
                            <h2 class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">Tags</h2>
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
                            <!-- Published at is set automatically when publishing -->
                        </div>
                    </div>

                    <!-- Publishing panel removed -->

                    <!-- SEO moved to SEO tab -->
                </aside>
            </form>

            <!-- SEO Tab Content -->
            <div v-if="activeTab === 'seo'" :class="['grid grid-cols-1 gap-6', sidebarOpen ? 'md:grid-cols-10' : 'md:grid-cols-1']">
                <div :class="[sidebarOpen ? 'md:col-span-7' : 'md:col-span-10']" class="space-y-4">
                    <!-- SEO Basics -->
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
                                    @input="
                                        userEditedCanonical = true;
                                        (form as any).userEditedCanonical = true;
                                    "
                                    type="url"
                                    placeholder="https://example.com/your-post"
                                    class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
                                />
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">Preferred URL for search engines.</p>
                            </div>

                            <!-- Meta Title -->
                            <div class="flex flex-col gap-2">
                                <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Meta Title</label>
                                <input
                                    v-model="form.meta_title"
                                    @input="userEditedMetaTitle = true"
                                    type="text"
                                    maxlength="70"
                                    placeholder="SEO title shown in SERPs (aim for 30–60 characters)."
                                    class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
                                />
                                <div
                                    class="flex justify-between text-xs"
                                    :class="metaTitleStatus === 'good' ? 'text-zinc-500 dark:text-zinc-400' : 'text-amber-600'"
                                >
                                    <span>
                                        {{
                                            metaTitleStatus === 'empty'
                                                ? 'Provide a clear, unique title.'
                                                : metaTitleStatus === 'short'
                                                  ? 'Title may be too short.'
                                                  : metaTitleStatus === 'long'
                                                    ? 'Title may be truncated in search results.'
                                                    : 'Looks good.'
                                        }}
                                    </span>
                                    <span>{{ metaTitleLen }}/60</span>
                                </div>
                            </div>

                            <!-- Meta Keywords -->
                            <div class="flex flex-col gap-2">
                                <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Meta Keywords</label>
                                <input
                                    v-model="form.meta_keywords"
                                    @input="userEditedMetaKeywords = true"
                                    @blur="form.meta_keywords = normalizeKeywords(form.meta_keywords || '')"
                                    type="text"
                                    maxlength="255"
                                    placeholder="Comma-separated keywords (1–10)."
                                    class="rounded-md border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder:text-zinc-500"
                                />
                                <div
                                    class="flex justify-between text-xs"
                                    :class="keywordsStatus === 'good' ? 'text-zinc-500 dark:text-zinc-400' : 'text-amber-600'"
                                >
                                    <span>
                                        {{
                                            keywordsStatus === 'empty'
                                                ? 'Add 1–10 relevant keywords separated by commas.'
                                                : keywordsStatus === 'too_many'
                                                  ? 'Limit keywords to 10 for clarity.'
                                                  : 'Looks good.'
                                        }}
                                    </span>
                                    <span>{{ keywordsCount }} keyword{{ keywordsCount === 1 ? '' : 's' }}</span>
                                </div>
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
                                    <span>{{ (form.meta_description || '').length ? 'Shown in search snippets.' : 'Meta description is required.' }}</span>
                                    <span>{{ (form.meta_description || '').length }}/160</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Google SERP Preview -->
                    <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                        <div class="mb-2 text-sm font-semibold text-zinc-800 dark:text-zinc-200">Google result preview</div>
                        <div class="space-y-1">
                            <div class="text-lg leading-snug text-[#1a0dab] dark:text-blue-400">{{ serpTitle || 'Example result title' }}</div>
                            <div class="text-xs text-green-700 dark:text-emerald-400 break-all">{{ serpUrl }}</div>
                            <div class="text-sm text-zinc-700 dark:text-zinc-300 line-clamp-2">{{ serpDescription || 'This is an example meta description preview. It will show how your snippet might look in Google results.' }}</div>
                        </div>
                    </div>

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
                                            class="text-emerald-600 underline dark:text-emerald-400"
                                        >{{ schemaObj.url }}</a>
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
                        <pre v-else class="max-h-64 overflow-auto rounded bg-zinc-50 p-3 text-xs text-zinc-800 dark:bg-zinc-900 dark:text-zinc-100"><code>{{ schemaPreview }}</code></pre>
                    </div>
                </div>

                <!-- Right: SEO Panel -->
                <aside v-show="sidebarOpen" class="space-y-4 md:sticky md:top-4 md:col-span-3">
                    <!-- Template selection (shared with Pages) -->
                    <div v-if="props.templates && Object.keys(props.templates).length" class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-800">
                        <h3 class="mb-3 font-medium text-zinc-900 dark:text-zinc-100">Template</h3>
                        <select
                            v-model="form.template"
                            class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        >
                            <option v-for="(label, value) in props.templates" :key="value" :value="value">{{ label }}</option>
                        </select>
                    </div>

                    <SeoPanel
                        :form="form"
                        @twitter-desc-edited="userEditedTwitterDesc = true"
                        @og-image-edited="userEditedOgImageUrl = true"
                        @twitter-image-edited="userEditedTwitterImageUrl = true"
                    />
                </aside>
            </div>

            <!-- Image Picker Modal -->
            <div
                v-if="false && imagePickerOpen"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                role="dialog"
                aria-modal="true"
                @click.self="closeImagePicker"
            >
                <div
                    class="w-full max-w-5xl overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-2xl dark:border-zinc-800 dark:bg-zinc-950"
                >
                    <div class="flex items-center justify-between border-b border-zinc-200 p-3 dark:border-zinc-800">
                        <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                            Select {{ imagePickerTarget === 'primary' ? 'Primary' : imagePickerTarget === 'og' ? 'Open Graph' : 'Twitter' }} Image
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                class="rounded border border-zinc-300 bg-white px-3 py-1.5 text-xs text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                                @click="uploadCustomPickerImage"
                                title="Upload custom image"
                            >
                                Upload image
                            </button>
                            <button
                                type="button"
                                class="rounded p-1 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-zinc-100"
                                @click="closeImagePicker"
                                aria-label="Close"
                                title="Close"
                            >
                                <XIcon class="h-5 w-5" />
                            </button>
                        </div>
                    </div>

                    <div class="max-h-[70vh] overflow-auto p-4" ref="pickerContainerRef">
                        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4">
                            <button
                                v-for="url in pickerVisibleImages"
                                :key="url"
                                type="button"
                                class="group overflow-hidden rounded-lg border border-zinc-200 bg-white text-left shadow-sm hover:border-emerald-400 dark:border-zinc-800 dark:bg-zinc-950"
                                @click="choosePickerImage(url)"
                                :data-url="url"
                            >
                                <div class="aspect-video w-full overflow-hidden bg-zinc-100 dark:bg-zinc-900">
                                    <img :src="url" alt="" class="h-full w-full object-cover transition duration-200 group-hover:scale-[1.02]" />
                                </div>
                                <div class="truncate px-2 py-1 text-xs text-zinc-600 dark:text-zinc-400">
                                    {{ url }}
                                </div>
                            </button>
                        </div>

                        <div
                            v-if="pickerVisibleImages.length < allContentImages.length"
                            class="mt-4 text-center text-xs text-zinc-500 dark:text-zinc-400"
                        >
                            Loading more…
                        </div>
                        <div v-else-if="!pickerVisibleImages.length" class="mt-4 text-center text-xs text-zinc-500 dark:text-zinc-400">
                            No images detected yet. Try uploading one.
                        </div>
                    </div>
                </div>
            </div>

            <MediaManagerModal v-model="showMediaManager" @selected="onMediaSelected" />

            <!-- XL Preview Modal -->
            <div
                v-if="showPreviewModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                role="dialog"
                aria-modal="true"
                @click.self="closePreview"
                @keydown="onPreviewKeydown"
                tabindex="0"
            >
                <div class="w-full max-w-5xl rounded-xl border border-zinc-200 bg-white shadow-2xl dark:border-zinc-800 dark:bg-zinc-950">
                    <div class="flex items-center justify-between border-b border-zinc-200 p-3 dark:border-zinc-800">
                        <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Post Preview</h3>
                        <button
                            type="button"
                            class="inline-flex items-center rounded p-1 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 focus:outline-none dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-zinc-100"
                            @click="closePreview"
                            aria-label="Close preview"
                            title="Close"
                        >
                            <XIcon class="h-5 w-5" />
                        </button>
                    </div>
                    <div class="max-h-[80vh] overflow-auto p-5">
                        <article class="blog-content prose lg:prose-lg dark:prose-invert">
                            <h1 v-if="form.title" class="mb-3 text-3xl leading-tight font-extrabold">
                                {{ form.title }}
                            </h1>
                            <div v-html="previewHtml" />
                        </article>
                    </div>
                </div>
            </div>

            <!-- Revisions Tab Content -->
            <div v-if="activeTab === 'revisions'" class="space-y-4">
                <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Revision History</div>
                            <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                <span v-if="revisionsSummary.count">{{ revisionsSummary.count }} total</span>
                                <span v-else>Loading…</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="text-xs text-zinc-500 dark:text-zinc-400" v-if="revisionsSummary.last">
                                Latest: {{ revisionsSummary.last?.created_at ?? '' }}
                            </div>
                            <button
                                type="button"
                                class="inline-flex items-center rounded bg-primary px-3 py-1.5 text-xs font-medium text-white disabled:cursor-not-allowed disabled:opacity-60"
                                @click="restoreSelectedRevision"
                                :disabled="!revisions.length || selectedRevisionIndex >= revisions.length - 1 || !selectedRevision?.id"
                                v-if="revisions.length"
                                title="Restore this revision"
                            >
                                Restore this revision
                            </button>
                        </div>
                    </div>

                    <!-- Slider -->
                    <div class="mt-4">
                        <input
                            v-if="revisions.length > 0"
                            type="range"
                            :min="0"
                            :max="Math.max(0, revisions.length - 1)"
                            v-model.number="selectedRevisionIndex"
                            class="w-full"
                        />
                        <div v-else class="text-sm text-zinc-500 dark:text-zinc-400">No revisions yet.</div>
                        <div v-if="revisions.length" class="mt-2 text-xs text-zinc-600 dark:text-zinc-400">
                            Showing revision {{ selectedRevisionIndex + 1 }} of {{ revisions.length }}
                        </div>
                    </div>
                </div>

                <!-- Revision preview -->
                <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                    <article class="blog-content prose dark:prose-invert">
                        <h1 v-if="selectedRevision?.title" class="mb-3 text-2xl leading-tight font-extrabold">
                            {{ selectedRevision?.title }}
                        </h1>
                        <div v-html="selectedRevisionHtml" />
                    </article>
                </div>
            </div>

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
    color: #2563eb; /* emerald-600 */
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

/* Make miniature preview clearly clickable */
.preview-clickable {
    cursor: zoom-in;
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
