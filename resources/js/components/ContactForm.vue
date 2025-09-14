<template>
  <form @submit.prevent="submit" class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <div>
        <label for="name" class="block text-sm font-medium text-foreground mb-2">
          Name *
        </label>
        <input
          id="name"
          v-model="form.name"
          type="text"
          required
          class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
          :class="{ 'border-red-500': errors.name }"
        />
        <p v-if="errors.name" class="mt-1 text-sm text-red-600">{{ errors.name }}</p>
      </div>

      <div>
        <label for="email" class="block text-sm font-medium text-foreground mb-2">
          Email *
        </label>
        <input
          id="email"
          v-model="form.email"
          type="email"
          required
          class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
          :class="{ 'border-red-500': errors.email }"
        />
        <p v-if="errors.email" class="mt-1 text-sm text-red-600">{{ errors.email }}</p>
      </div>
    </div>

    <div>
      <label for="subject" class="block text-sm font-medium text-foreground mb-2">
        Subject
      </label>
      <input
        id="subject"
        v-model="form.subject"
        type="text"
        class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
        :class="{ 'border-red-500': errors.subject }"
      />
      <p v-if="errors.subject" class="mt-1 text-sm text-red-600">{{ errors.subject }}</p>
    </div>

    <div>
      <label for="message" class="block text-sm font-medium text-foreground mb-2">
        Message *
      </label>
      <textarea
        id="message"
        v-model="form.message"
        rows="6"
        required
        class="w-full px-3 py-2 border border-border rounded-md bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary"
        :class="{ 'border-red-500': errors.message }"
      ></textarea>
      <p v-if="errors.message" class="mt-1 text-sm text-red-600">{{ errors.message }}</p>
    </div>

    <!-- Honeypot field (hidden) -->
    <input
      v-model="form.company"
      type="text"
      name="company"
      style="display: none;"
      tabindex="-1"
      autocomplete="off"
    />

    <div class="flex items-center justify-between">
      <div class="text-sm text-muted-foreground">
        * Required fields
      </div>
      <button
        type="submit"
        :disabled="processing"
        class="inline-flex items-center px-6 py-3 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 disabled:opacity-50 transition-colors"
      >
        <Icon v-if="processing" name="loader" class="h-4 w-4 mr-2 animate-spin" />
        Send Message
      </button>
    </div>

    <!-- Success Message -->
    <div v-if="submitted" class="p-4 bg-green-50 border border-green-200 rounded-md">
      <div class="flex">
        <Icon name="check-circle" class="h-5 w-5 text-green-400" />
        <div class="ml-3">
          <p class="text-sm font-medium text-green-800">
            Message sent successfully!
          </p>
          <p class="mt-1 text-sm text-green-700">
            We'll get back to you as soon as possible.
          </p>
        </div>
      </div>
    </div>
  </form>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import Icon from '@/components/Icon.vue'

const submitted = ref(false)
const processing = ref(false)

const form = useForm({
  name: '',
  email: '',
  subject: '',
  message: '',
  company: '', // Honeypot field
  ts: Date.now(), // Timestamp for rate limiting
  captcha_token: ''
})

const errors = ref<Record<string, string>>({})

const submit = async () => {
  processing.value = true
  errors.value = {}
  
  try {
    const response = await fetch(route('contact.submit'), {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      },
      body: JSON.stringify(form.data())
    })

    const data = await response.json()

    if (response.ok) {
      submitted.value = true
      form.reset()
      setTimeout(() => {
        submitted.value = false
      }, 5000)
    } else {
      if (data.errors) {
        errors.value = data.errors
      } else {
        errors.value = { general: data.message || 'An error occurred' }
      }
    }
  } catch (error) {
    errors.value = { general: 'Network error. Please try again.' }
  } finally {
    processing.value = false
  }
}
</script>