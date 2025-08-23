<script setup lang="ts">
import AuthorCard from '@/components/blog/AuthorCard.vue';
import BlogLayout from '@/layouts/BlogLayout.vue';
import CommentsSection from '@/pages/blog/components/CommentsSection.vue';
import { Link } from '@inertiajs/vue3';
import MarkdownIt from 'markdown-it';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps<{
    post: {
        slug: string;
        title: string;
        author: { name?: string; first_name?: string; last_name?: string; avatar?: string | null; bio?: string | null; title?: string | null };
        published_at: string;
        read_time?: number; // legacy field, not used anymore for display
        content: string; // Markdown string (or legacy HTML)
        tags?: Array<{ name: string; slug: string }>;
    };
    related?: Array<{
        id: number;
        slug: string;
        title: string;
        excerpt?: string | null;
        published_at?: string | null;
        stats?: Record<string, any> | null;
        author?: { first_name?: string; last_name?: string } | null;
    }>;
}>();

const formatDate = (d: string) => new Date(d).toLocaleDateString();

// Helper to slugify heading text into stable IDs
const slugify = (str: string) => {
    return str
        .toLowerCase()
        .trim()
        .replace(/[`~!@#$%^&*()_+\-={}[\]|\\:;"'<>?,./]/g, '') // remove punctuation
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-|-$/g, '');
};

// Initialize MarkdownIt with custom heading renderer that injects IDs
const md = new MarkdownIt({
    html: false,
    linkify: true,
    breaks: true,
});

// Custom renderer for headings to add id attributes based on content
const originalHeadingOpen = md.renderer.rules.heading_open;
md.renderer.rules.heading_open = (tokens, idx, options, env, self) => {
    // Find the inline token that contains the text for this heading
    const next = tokens[idx + 1];
    let text = '';
    if (next && next.type === 'inline') {
        text =
            next.children
                ?.filter((t) => t.type === 'text' || t.type === 'code_inline')
                .map((t) => t.content)
                .join('') ||
            next.content ||
            '';
    }
    // Keep ids consistent using env.__slugNext map if provided
    const base = slugify(text || `section-${idx}`);
    const slugNext: Map<string, number> = (env && (env.__slugNext ||= new Map())) as Map<string, number>;
    const n = slugNext.get(base) || 1;
    const id = n === 1 ? base : `${base}-${n}`;
    slugNext.set(base, n + 1);
    // Add id attr if not already present
    const token = tokens[idx];
    const existing = token.attrGet('id');
    if (!existing) token.attrSet('id', id);
    return originalHeadingOpen ? originalHeadingOpen(tokens, idx, options, env, self) : self.renderToken(tokens, idx, options);
};

// Estimate read time from content (words per minute = 200). Minimum 1 minute.
const readTime = computed(() => {
    const raw = props.post?.content || '';
    if (!raw.trim()) return 1;
    const looksLikeHtml = raw.trim().startsWith('<');
    // Render markdown to HTML if it's markdown
    const html = looksLikeHtml ? raw : md.render(raw);
    // Strip HTML tags to get plain text
    const text = html.replace(/<[^>]*>/g, ' ').replace(/&[a-zA-Z#0-9]+;/g, ' ');
    const words = (text.trim().match(/\S+/g) || []).length;
    const minutes = Math.max(1, Math.ceil(words / 200));
    return minutes;
});

// Compute HTML with anchors and TOC entries
type TocItem = { level: number; id: string; text: string };

const isHtmlLike = (s: string) => s.trim().startsWith('<');

const rendered = computed(() => {
    const raw = props.post?.content || '';
    if (!raw.trim()) return { html: '', toc: [] as TocItem[] };
    if (!isHtmlLike(raw)) {
        // Markdown path: md will inject ids via custom renderer
        const env: any = {};
        const tokens = md.parse(raw, env);
        const toc: TocItem[] = [];
        const slugNext: Map<string, number> = new Map();
        for (let i = 0; i < tokens.length; i++) {
            const t = tokens[i];
            if (t.type === 'heading_open') {
                const level = Number(t.tag.slice(1));
                if (level >= 1 && level <= 3) {
                    const inline = tokens[i + 1];
                    let text = '';
                    if (inline && inline.type === 'inline') {
                        text =
                            inline.children
                                ?.filter((c) => c.type === 'text' || c.type === 'code_inline')
                                .map((c) => c.content)
                                .join('') ||
                            inline.content ||
                            '';
                    }
                    const base = slugify(text || `section-${i}`);
                    const n = slugNext.get(base) || 1;
                    const id = n === 1 ? base : `${base}-${n}`;
                    slugNext.set(base, n + 1);
                    toc.push({ level, id, text });
                }
            }
        }
        // Use a fresh counter for the renderer so ids start from 1; TOC used its own counters.
        // Do NOT reuse the TOC's slugNext here to avoid double-incrementing.
        env.__slugNext = new Map();
        const html = md.render(raw, env);
        return { html, toc };
    } else {
        // Legacy HTML path: inject ids and build toc via regex
        const toc: TocItem[] = [];
        const slugNext: Map<string, number> = new Map();
        // Replace headings h1-h3 to ensure id exists, and collect toc
        const html = (raw as string).replace(/<h([1-3])(\s+[^>]*)?>([\s\S]*?)<\/h\1>/gi, (m, lvl, attrs = '', inner) => {
            const level = Number(lvl);
            // Try to extract existing id
            const idMatch = attrs?.match(/id\s*=\s*"([^"]+)"|id\s*=\s*'([^']+)'|id\s*=\s*([^\s>]+)/i);
            let id = idMatch ? idMatch[1] || idMatch[2] || idMatch[3] : '';
            // Extract text content (strip tags)
            const text = String(inner)
                .replace(/<[^>]*>/g, '')
                .trim();
            if (!id) {
                const base = slugify(text || '');
                const n = slugNext.get(base) || 1;
                id = n === 1 ? base : `${base}-${n}`;
                slugNext.set(base, n + 1);
                // insert id into attrs
                const hasAttrs = !!attrs && attrs.trim().length > 0;
                attrs = (hasAttrs ? attrs : '') + ` id="${id}"`;
            }
            if (text) toc.push({ level, id, text });
            return `<h${level}${attrs}>${inner}</h${level}>`;
        });
        return { html, toc };
    }
});

const contentHtml = computed(() => rendered.value.html);
const toc = computed(() => rendered.value.toc);

// Sidebar active section tracking
const articleRoot = ref<HTMLElement | null>(null);
const activeId = ref<string>('');
let observer: IntersectionObserver | null = null;

// Sticky mini title above TOC when main title scrolls out
const mainTitleEl = ref<HTMLElement | null>(null);
const showStickyTitle = ref<boolean>(false);
let titleObserver: IntersectionObserver | null = null;

// Smoothly scroll to a heading id and update active state
const scrollToHeading = (id: string, pushHistory = true) => {
    const el = document.getElementById(id);
    if (!el) return;
    // Prefer CSS scroll-margin-top if available; as a fallback, compute offset
    const y = el.getBoundingClientRect().top + window.pageYOffset - 96; // ~ top offset for sticky UI
    window.scrollTo({ top: y, behavior: 'smooth' });
    activeId.value = id;
    // Update URL hash for direct linking
    try {
        const url = new URL(window.location.href);
        url.hash = id;
        if (pushHistory) window.history.pushState({}, '', url.toString());
        else window.history.replaceState({}, '', url.toString());
    } catch {}
};

const scrollToTop = () => {
    try {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch {
        window.scrollTo(0, 0);
    }
};

const onTocClick = (id: string) => {
    scrollToHeading(id, true);
};

const setupObserver = () => {
    // Clean existing
    if (observer) {
        observer.disconnect();
        observer = null;
    }
    const root = articleRoot.value;
    if (!root) return;
    const headings = root.querySelectorAll<HTMLElement>('.blog-content h1, .blog-content h2, .blog-content h3');
    if (!headings.length) return;

    // Create observer. Root margin accounts for any fixed headers; adjust top offset if needed.
    observer = new IntersectionObserver(
        (entries) => {
            // Determine the most visible heading in viewport
            let topMost: IntersectionObserverEntry | null = null;
            for (const e of entries) {
                if (!e.isIntersecting) continue;
                if (!topMost || e.boundingClientRect.top < (topMost.boundingClientRect?.top ?? Infinity)) {
                    topMost = e;
                }
            }
            // Fallback: choose the entry with highest intersection ratio
            if (!topMost && entries.length) {
                topMost = entries.slice().sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];
            }
            const id = topMost?.target.getAttribute('id') || '';
            if (id) activeId.value = id;
        },
        {
            root: null,
            // Push the threshold down a bit so heading is considered active when it nears the top
            rootMargin: '0px 0px -70% 0px',
            threshold: [0, 0.1, 0.25, 0.5, 0.75, 1],
        },
    );

    headings.forEach((h) => observer!.observe(h));
};

onMounted(() => {
    // Setup after initial mount
    setupObserver();
    // If a hash exists on load, scroll to it after DOM paints
    if (window.location.hash) {
        const id = decodeURIComponent(window.location.hash.replace(/^#/, ''));
        setTimeout(() => scrollToHeading(id, false), 0);
    }
    // Observe main title to toggle sticky mini-title above TOC
    const titleEl = mainTitleEl.value;
    if (titleEl) {
        titleObserver = new IntersectionObserver(
            (entries) => {
                const e = entries[0];
                showStickyTitle.value = !(e && e.isIntersecting && e.intersectionRatio > 0.01);
            },
            { root: null, threshold: [0, 0.01, 1] },
        );
        titleObserver.observe(titleEl);
    }
});

onBeforeUnmount(() => {
    if (observer) observer.disconnect();
    if (titleObserver) titleObserver.disconnect();
});

// Reinitialize observer when toc changes (content rendered)
watch(toc, () => {
    // Wait next tick-ish to ensure DOM updated
    setTimeout(() => setupObserver());
});

// Keep URL hash in sync with active heading during scroll
watch(activeId, (id) => {
    if (!id) return;
    try {
        const url = new URL(window.location.href);
        // avoid redundant updates
        if (url.hash.replace(/^#/, '') === id) return;
        url.hash = id;
        window.history.replaceState({}, '', url.toString());
    } catch {}
});
</script>

<template>
    <BlogLayout>
        <article ref="articleRoot">
            <h1 ref="mainTitleEl" class="mb-6 text-4xl font-bold tracking-tight md:text-5xl">
                {{ post.title }}
            </h1>
            <p class="-mt-4 mb-6 text-xs text-gray-500 dark:text-gray-400">
                This content is for educational purposes only and is not financial or legal advice —
                <Link href="/legal-disclaimer" class="underline">read the full disclaimer</Link>.
            </p>
            <div class="mb-8 flex flex-wrap items-center gap-3 text-sm text-gray-600 dark:text-gray-400">
                <span>{{ post.author.first_name }} {{ post.author.last_name }}</span
                ><span>·</span> <span>{{ formatDate(post.published_at) }}</span
                ><span>·</span>
                <span>{{ readTime }} min read</span>
            </div>

            <div class="md:grid md:grid-cols-10 md:gap-8">
                <!-- Main content: 70% (7/10 columns) -->
                <div class="md:col-span-7">
                    <div class="blog-content">
                        <div v-html="contentHtml" />
                    </div>

                    <div v-if="post.tags?.length" class="mt-10 flex flex-wrap gap-2">
                        <Link
                            v-for="t in post.tags"
                            :key="t.slug"
                            :href="`/blog/tag/${t.slug}`"
                            class="rounded-full border border-gray-300 px-3 py-1 text-sm text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                            >#{{ t.name }}</Link
                        >
                    </div>

                    <section class="mt-12 border-t border-gray-200 pt-8 dark:border-gray-800">
                        <h3 class="mb-4 text-lg font-semibold">About the author</h3>
                        <AuthorCard :author="post.author" />
                    </section>

                    <section class="mt-12">
                        <CommentsSection :postSlug="post.slug" />
                    </section>
                </div>

                <!-- Sidebar: 30% (3/10 columns) -->
                <aside class="mt-10 md:col-span-3 md:mt-0">
                    <div class="md:sticky md:top-24">
                        <div v-if="toc.length">
                            <div v-if="showStickyTitle" class="mb-2">
                                <button
                                    type="button"
                                    @click="scrollToTop"
                                    class="line-clamp-2 w-full text-left text-sm leading-snug font-semibold text-gray-900 dark:text-gray-100"
                                >
                                    {{ post.title }}
                                </button>
                            </div>
                            <div class="mb-2 text-xs font-semibold tracking-wider text-gray-500 uppercase dark:text-gray-400">Table of Content</div>
                            <nav
                                aria-label="Table of contents"
                                class="max-h-[80vh] overflow-auto rounded-lg border border-gray-200 bg-white p-3 text-sm shadow-sm dark:border-gray-800 dark:bg-zinc-900"
                            >
                                <ul class="space-y-1">
                                    <li v-for="item in toc" :key="item.id" :class="[item.level === 1 ? 'ml-0' : item.level === 2 ? 'ml-3' : 'ml-6']">
                                        <a
                                            :href="`#${item.id}`"
                                            @click.prevent="onTocClick(item.id)"
                                            :class="[
                                                'block rounded px-2 py-1 transition',
                                                activeId === item.id
                                                    ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                    : 'text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800',
                                            ]"
                                        >
                                            {{ item.text }}
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                        </div>

                        <!-- Related posts card -->
                        <div class="mt-6 rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-zinc-900">
                            <div
                                class="border-b border-gray-200 px-3 py-2 text-xs font-semibold tracking-wider text-gray-500 uppercase dark:border-gray-800 dark:text-gray-400"
                            >
                                Related posts
                            </div>
                            <ul class="divide-y divide-gray-200 dark:divide-gray-800">
                                <li v-for="r in related" :key="r.id" class="p-3">
                                    <Link :href="`/blog/${r.slug}`" class="block">
                                        <div class="line-clamp-2 font-medium text-gray-900 dark:text-gray-100">{{ r.title }}</div>
                                        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                            <span v-if="r.author && (r.author.first_name || r.author.last_name)"
                                                >{{ r.author.first_name }} {{ r.author.last_name }}</span
                                            >
                                            <span v-if="r.published_at"> · {{ formatDate(String(r.published_at)) }}</span>
                                        </div>
                                    </Link>
                                </li>
                            </ul>
                        </div>

                        <!-- Affiliate Ad Card (3:4 aspect ratio) -->
                        <div class="mt-6 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-zinc-900">
                            <div
                                class="border-b border-gray-200 px-3 py-2 text-xs font-semibold tracking-wider text-gray-500 uppercase dark:border-gray-800 dark:text-gray-400"
                            >
                                Sponsored
                            </div>
                            <div class="relative w-full bg-gray-100 pb-[133%] dark:bg-gray-800">
                                <a href="#" rel="nofollow sponsored noopener" class="absolute inset-0 flex items-center justify-center">
                                    <span class="text-sm text-gray-600 dark:text-gray-300">Your Ad Here (3:4)</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </article>
    </BlogLayout>
</template>

<style>
/* Blog content typography — limited to .blog-content only */
.blog-content {
    line-height: 1.75;
}
.blog-content h1 {
    margin: 1.5rem 0 0.75rem;
    font-weight: 800;
    font-size: 2.25rem; /* ~text-4xl */
    line-height: 1.2;
    scroll-margin-top: 96px;
}
.blog-content h2 {
    margin: 1.25rem 0 0.5rem;
    font-weight: 700;
    font-size: 1.875rem; /* ~text-3xl */
    line-height: 1.25;
    scroll-margin-top: 96px;
}
.blog-content h3 {
    margin: 1rem 0 0.5rem;
    font-weight: 700;
    font-size: 1.375rem; /* ~text-xl+ */
    line-height: 1.3;
    scroll-margin-top: 96px;
}
.blog-content p {
    margin: 0.9rem 0;
}
.blog-content a {
    color: #2563eb; /* emerald-600 */
    text-decoration: underline;
}
html.dark .blog-content a {
    color: #60a5fa; /* emerald-400 */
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
</style>
