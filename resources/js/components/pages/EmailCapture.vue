<script setup lang="ts">
import antiBot from '@/directives/antiBot';
import { computed, ref } from 'vue';

defineOptions({ name: 'EmailCapture' });
const vAntiBot = antiBot;

const email = ref<string>('');
const emailTouched = ref(false);
const emailValid = computed(() => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value));
const canSubmitEmail = computed(() => email.value.length > 3 && emailValid.value);
const submitEmail = () => {
    emailTouched.value = true;
    if (!canSubmitEmail.value) return;
    alert('Thanks! We will be in touch soon.');
    email.value = '';
    emailTouched.value = false;
};
</script>

<template>
    <section id="cta" class="bg-gradient-to-b from-emerald-600 to-emerald-700 py-14 text-white md:py-20">
        <div class="mx-auto max-w-7xl px-4 lg:px-8">
            <div class="grid items-center gap-8 md:grid-cols-2">
                <div>
                    <h3 class="text-2xl font-bold md:text-3xl">Get tips and best offers in your inbox</h3>
                    <p class="mt-2 text-emerald-100">Join our newsletter for bite-sized lessons on loans and insurance. Unsubscribe anytime.</p>
                </div>
                <form v-anti-bot @submit.prevent="submitEmail" class="rounded-xl bg-white/10 p-2 backdrop-blur md:flex">
                    <input
                        v-model="email"
                        @blur="emailTouched = true"
                        type="email"
                        name="email"
                        autocomplete="email"
                        placeholder="you@example.com"
                        class="w-full rounded-md border-0 bg-white px-4 py-3 text-zinc-900 placeholder-zinc-500 ring-emerald-300 outline-none focus:ring md:flex-1"
                    />
                    <button
                        type="submit"
                        :disabled="!canSubmitEmail"
                        class="mt-2 w-full rounded-md bg-black/90 px-5 py-3 font-medium text-white transition hover:bg-black disabled:cursor-not-allowed disabled:opacity-50 md:mt-0 md:ml-2 md:w-auto"
                    >
                        Subscribe
                    </button>
                </form>
                <p v-if="emailTouched && !emailValid" class="text-sm text-white/90 md:col-span-2">Please enter a valid email address.</p>
            </div>
        </div>
    </section>
</template>
