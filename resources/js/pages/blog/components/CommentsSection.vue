<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

const props = defineProps<{ postSlug: string }>();

interface CommentItem {
    id: number;
    name: string;
    body: string;
    created_at: string;
}

const comments = ref<CommentItem[]>([]);
const loading = ref(false);
const error = ref<string | null>(null);

const name = ref('');
const email = ref('');
const body = ref('');
const submitting = ref(false);
const submittedMessage = ref<string | null>(null);
let cooldownUntil = 0;

const page = usePage<any>();
const user = computed<any>(() => (page.props as any)?.auth?.user || null);
const isLoggedIn = computed<boolean>(() => !!user.value);

function prefillFromUser() {
    if (!user.value) return;
    const u = user.value as any;
    const displayName = [u.first_name, u.last_name].filter(Boolean).join(' ') || u.name || u.username || '';
    if (displayName) name.value = displayName;
    if (u.email) email.value = u.email;
}

function csrfToken(): string | null {
    const el = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
    return el?.content || null;
}

async function loadComments() {
    try {
        loading.value = true;
        const res = await fetch(`/blog/api/posts/${encodeURIComponent(props.postSlug)}/comments`, { headers: { Accept: 'application/json' } });
        const json = await res.json();
        comments.value = Array.isArray(json.data) ? json.data : [];
    } catch {
        error.value = 'Failed to load comments';
    } finally {
        loading.value = false;
    }
}

function validate(): string | null {
    if (!isLoggedIn.value) return 'Please log in to comment';
    const b = body.value.trim();
    if (b.length < 5) return 'Comment must be at least 5 characters';
    if (b.length > 5000) return 'Comment is too long';
    return null;
}

async function submitComment() {
    error.value = null;
    submittedMessage.value = null;
    if (!isLoggedIn.value) {
        error.value = 'Please log in to comment.';
        return;
    }
    if (Date.now() < cooldownUntil) {
        error.value = 'Please wait a moment before submitting again.';
        return;
    }
    const v = validate();
    if (v) {
        error.value = v;
        return;
    }
    const token = csrfToken();
    if (!token) {
        error.value = 'Missing CSRF token';
        return;
    }
    try {
        submitting.value = true;
        const res = await fetch(`/blog/api/posts/${encodeURIComponent(props.postSlug)}/comments`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify({ name: name.value, email: email.value, body: body.value }),
        });
        const json = await res.json();
        if (!res.ok) {
            throw new Error(json.message || 'Failed to submit comment');
        }
        submittedMessage.value = json.message || 'Thanks! Your comment was received and is awaiting moderation.';
        body.value = '';
        cooldownUntil = Date.now() + 10000; // 10s cooldown
        // Refresh list in case it was auto-approved (future feature)
        await loadComments();
    } catch (e: any) {
        error.value = e.message || 'Submission failed';
    } finally {
        submitting.value = false;
    }
}

onMounted(() => {
    prefillFromUser();
    loadComments();
});
</script>

<template>
    <section class="mt-10">
        <h2 class="mb-4 text-lg font-semibold">Comments</h2>
        <div v-if="loading" class="text-sm text-muted-foreground">Loading comments…</div>
        <div v-else>
            <div v-if="comments.length === 0" class="text-sm text-muted-foreground">No comments yet. Be the first to comment.</div>
            <ul class="space-y-4" v-else>
                <li v-for="c in comments" :key="c.id" class="rounded border border-zinc-200 p-3 dark:border-zinc-700">
                    <div class="text-sm font-medium">{{ c.name }}</div>
                    <div class="prose dark:prose-invert text-sm" v-text="c.body" />
                    <div class="mt-1 text-xs text-muted-foreground">{{ new Date(c.created_at).toLocaleString() }}</div>
                </li>
            </ul>
        </div>

        <div class="mt-8">
            <h3 class="text-md mb-2 font-semibold">Leave a comment</h3>
            <div v-if="error" class="mb-3 rounded border border-red-300 bg-red-50 p-2 text-red-700 dark:border-red-800 dark:bg-red-950">
                {{ error }}
            </div>
            <div
                v-if="submittedMessage"
                class="mb-3 rounded border border-emerald-300 bg-emerald-50 p-2 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950"
            >
                {{ submittedMessage }} <a href="/comment-guidelines" class="underline">Read guidelines</a>.
            </div>

            <div v-if="!isLoggedIn" class="rounded border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-900">
                <p class="text-sm text-muted-foreground">Please log in to write a comment.</p>
                <div class="mt-3 flex gap-2">
                    <Link
                        href="/login"
                        class="inline-flex items-center rounded border border-zinc-300 px-3 py-1 text-sm hover:bg-zinc-100 dark:border-zinc-700 dark:hover:bg-zinc-800"
                        >Log in</Link
                    >
                    <Link href="/register" class="inline-flex items-center rounded bg-primary px-3 py-1 text-sm text-white">Register</Link>
                </div>
            </div>

            <div v-else class="grid gap-3">
                <input
                    v-model="name"
                    type="text"
                    placeholder="Your name"
                    :readonly="true"
                    class="w-full rounded border border-zinc-300 p-2 dark:border-zinc-700 dark:bg-zinc-900"
                />
                <input
                    v-model="email"
                    type="email"
                    placeholder="Your email (not published)"
                    :readonly="true"
                    class="w-full rounded border border-zinc-300 p-2 dark:border-zinc-700 dark:bg-zinc-900"
                />
                <textarea
                    v-model="body"
                    rows="4"
                    placeholder="Your comment"
                    class="w-full rounded border border-zinc-300 p-2 dark:border-zinc-700 dark:bg-zinc-900"
                ></textarea>
                <button
                    :disabled="submitting"
                    @click="submitComment"
                    class="inline-flex w-fit items-center rounded bg-primary px-4 py-2 text-white disabled:opacity-60"
                >
                    {{ submitting ? 'Submitting…' : 'Submit Comment' }}
                </button>
                <p class="text-xs text-muted-foreground">
                    By commenting, you agree to follow our <a href="/comment-guidelines" class="underline">commenting guidelines</a>.
                </p>
            </div>
        </div>
    </section>
</template>
