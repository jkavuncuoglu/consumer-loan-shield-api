<script setup lang="ts">
import antiBot from '@/directives/antiBot';
import { ref } from 'vue';

const vAntiBot = antiBot;

const name = ref('');
const email = ref('');
const agree = ref(false);
const submitting = ref(false);
const status = ref<'idle' | 'success' | 'error'>('idle');

const canSubmit = () => !!name.value.trim() && !!email.value.trim() && agree.value && !submitting.value;

async function submit() {
    submitting.value = true;
    try {
        await new Promise((r) => setTimeout(r, 400));
        status.value = 'success';
        name.value = '';
        email.value = '';
        agree.value = false;
    } catch (e) {
        status.value = 'error';
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
        <h3 class="mb-2 text-sm font-medium">Newsletter</h3>
        <p class="mb-3 text-xs text-zinc-600 dark:text-zinc-300">Get top stories and tips in your inbox.</p>

        <form class="space-y-2" v-anti-bot @submit.prevent="submit">
            <input v-model="name" type="text" placeholder="Full name" class="w-full rounded border px-3 py-2" required />
            <input v-model="email" type="email" placeholder="Email address" class="w-full rounded border px-3 py-2" required />
            <label class="flex items-center gap-2 text-xs text-zinc-600">
                <input v-model="agree" type="checkbox" class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500" />
                I agree to receive emails
            </label>
            <button
                type="submit"
                :disabled="!canSubmit()"
                class="w-full rounded bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60"
            >
                {{ submitting ? 'Subscribing…' : 'Subscribe' }}
            </button>

            <p v-if="status === 'success'" class="text-xs text-emerald-700">Thanks! Check your inbox.</p>
            <p v-else-if="status === 'error'" class="text-xs text-red-600">Something went wrong. Try again.</p>
        </form>
    </div>
</template>
