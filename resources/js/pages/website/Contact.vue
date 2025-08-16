<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import PageLayout from '@/layouts/PageLayout.vue';
import FooterSection from '@/components/pages/FooterSection.vue';

const form = ref({
  name: '',
  email: '',
  subject: '',
  message: '',
});

const errors = ref<Record<string, string>>({});
const submitting = ref(false);
const submitted = ref(false);

function validate() {
  const e: Record<string, string> = {};
  if (!form.value.name.trim()) e.name = 'Name is required';
  if (!/.+@.+\..+/.test(form.value.email)) e.email = 'Valid email is required';
  if (!form.value.message.trim()) e.message = 'Please enter a message';
  errors.value = e;
  return Object.keys(e).length === 0;
}

async function onSubmit() {
  if (!validate()) return;
  submitting.value = true;
  // Simulate request; replace with real submission when backend endpoint is ready.
  await new Promise((r) => setTimeout(r, 700));
  submitting.value = false;
  submitted.value = true;
}
</script>

<template>
  <Head title="Contact Us – Consumer Loan Shield Auto">
    <meta
      name="description"
      content="Get in touch with Consumer Loan Shield Auto. We’re here to help with questions, feedback, partnerships, and support."
    />
  </Head>

  <PageLayout>
    <section class="bg-white py-14 dark:bg-zinc-950 md:py-20">
      <div class="mx-auto max-w-7xl px-4 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
          <h1 class="text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl dark:text-zinc-50">Contact Us</h1>
          <p class="mt-3 text-zinc-700 dark:text-zinc-300">
            Questions about auto loans, partnerships, or the platform? Send us a message—we usually reply within one business day.
          </p>
        </div>

        <div class="mt-12 grid gap-10 md:grid-cols-2">
          <!-- Contact details -->
          <div class="space-y-6">
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
              <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Email</p>
              <p class="mt-1 text-zinc-700 dark:text-zinc-300">
                Reach us at
                <a href="mailto:support@consumerloanshield.auto" class="text-blue-600 hover:underline dark:text-blue-400">
                  support@consumerloanshield.auto
                </a>
              </p>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
              <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Partnerships</p>
              <p class="mt-1 text-zinc-700 dark:text-zinc-300">
                Interested in partnering or advertising?
                <a href="mailto:partners@consumerloanshield.auto" class="text-blue-600 hover:underline dark:text-blue-400">
                  partners@consumerloanshield.auto
                </a>
              </p>
            </div>

            <ul class="space-y-3 text-sm text-zinc-600 dark:text-zinc-400">
              <li class="flex items-center gap-2">
                <span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span> No credit checks required to use our tools
              </li>
              <li class="flex items-center gap-2">
                <span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span> We never sell your personal information
              </li>
              <li class="flex items-center gap-2">
                <span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span> Transparent, consumer-first guidance
              </li>
            </ul>
          </div>

          <!-- Contact form -->
          <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
            <form @submit.prevent="onSubmit" class="space-y-4">
              <div v-if="submitted" class="rounded-md border border-emerald-300 bg-emerald-50 p-4 text-emerald-800 dark:border-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-200">
                Thanks for reaching out! We’ve received your message and will get back to you shortly.
              </div>

              <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                  <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Your name</span>
                  <input
                    v-model="form.name"
                    type="text"
                    autocomplete="name"
                    class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 outline-none ring-blue-400 focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                    placeholder="Jane Doe"
                  />
                  <span v-if="errors.name" class="mt-1 block text-xs text-red-600">{{ errors.name }}</span>
                </label>

                <label class="block">
                  <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Email</span>
                  <input
                    v-model="form.email"
                    type="email"
                    autocomplete="email"
                    class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 outline-none ring-blue-400 focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                    placeholder="you@example.com"
                  />
                  <span v-if="errors.email" class="mt-1 block text-xs text-red-600">{{ errors.email }}</span>
                </label>
              </div>

              <label class="block">
                <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Subject</span>
                <input
                  v-model="form.subject"
                  type="text"
                  class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 outline-none ring-blue-400 focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                  placeholder="How can we help?"
                />
              </label>

              <label class="block">
                <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Message</span>
                <textarea
                  v-model="form.message"
                  rows="6"
                  class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 outline-none ring-blue-400 focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
                  placeholder="Share details about your question or request..."
                ></textarea>
                <span v-if="errors.message" class="mt-1 block text-xs text-red-600">{{ errors.message }}</span>
              </label>

              <button
                type="submit"
                :disabled="submitting"
                class="inline-flex items-center justify-center rounded-md bg-blue-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-blue-700 disabled:opacity-60"
              >
                <svg
                  v-if="submitting"
                  class="mr-2 h-4 w-4 animate-spin"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                >
                  <path
                    d="M21 12a9 9 0 11-6.219-8.56"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  />
                </svg>
                {{ submitting ? 'Sending...' : 'Send message' }}
              </button>
            </form>
          </div>
        </div>
      </div>
    </section>

    <FooterSection />
  </PageLayout>
</template>
