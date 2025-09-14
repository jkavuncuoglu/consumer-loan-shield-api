<template>
  <PageLayout :navigation="navigation">
    <div class="min-h-screen">
      <!-- Hero Section -->
      <div v-if="page.template === 'landing'" class="bg-gradient-to-r from-primary to-primary/80 text-primary-foreground">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-24">
          <div class="text-center">
            <h1 class="text-4xl md:text-6xl font-bold mb-6">{{ page.title }}</h1>
            <p v-if="page.excerpt" class="text-xl md:text-2xl opacity-90 max-w-3xl mx-auto">
              {{ page.excerpt }}
            </p>
          </div>
        </div>
      </div>

      <!-- Main Content -->
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div
          :class="{
            'max-w-4xl mx-auto': page.template === 'default' || page.template === 'landing',
            'grid grid-cols-1 lg:grid-cols-4 gap-8': page.template === 'sidebar',
            '': page.template === 'full-width'
          }"
        >
          <!-- Page Header (for non-landing templates) -->
          <div
            v-if="page.template !== 'landing'"
            :class="{
              'mb-8': true,
              'lg:col-span-3': page.template === 'sidebar'
            }"
          >
            <h1 class="text-3xl md:text-4xl font-bold text-foreground mb-4">{{ page.title }}</h1>
            <p v-if="page.excerpt" class="text-lg text-muted-foreground">{{ page.excerpt }}</p>
          </div>

          <!-- Page Content -->
          <div
            :class="{
              'prose prose-lg max-w-none dark:prose-invert': true,
              'lg:col-span-3': page.template === 'sidebar'
            }"
          >
            <div v-html="page.content"></div>
          </div>

          <!-- Sidebar (for sidebar template) -->
          <div v-if="page.template === 'sidebar'" class="lg:col-span-1">
            <div class="bg-muted rounded-lg p-6">
              <h3 class="font-semibold text-foreground mb-4">Quick Links</h3>
              <nav class="space-y-2">
                <Link
                  href="/about-us"
                  class="block text-muted-foreground hover:text-foreground transition-colors"
                >
                  About Us
                </Link>
                <Link
                  href="/contact-us"
                  class="block text-muted-foreground hover:text-foreground transition-colors"
                >
                  Contact
                </Link>
                <Link
                  href="/blog"
                  class="block text-muted-foreground hover:text-foreground transition-colors"
                >
                  Blog
                </Link>
              </nav>
            </div>
          </div>

          <!-- Contact Form (for contact template) -->
          <div v-if="page.template === 'contact'" class="mt-8">
            <div class="bg-card border border-border rounded-lg p-6">
              <h2 class="text-2xl font-bold text-foreground mb-6">Get in Touch</h2>
              <ContactForm />
            </div>
          </div>
        </div>
      </div>
    </div>
  </PageLayout>
</template>

<script setup lang="ts">
import { Link, Head } from '@inertiajs/vue3'
import PageLayout from '@/layouts/PageLayout.vue'
import ContactForm from '@/components/ContactForm.vue'

interface Page {
  id: number
  title: string
  slug: string
  content: string
  excerpt?: string
  template: string
  is_homepage: boolean
}

interface Meta {
  title: string
  description?: string
  keywords?: string
  canonical_url?: string
}

interface NavigationItem {
  id: number
  name: string
  url: string
  target: string
  css_class?: string
  icon?: string
  is_active: boolean
  type: string
  children?: NavigationItem[]
}

interface Props {
  page: Page
  meta: Meta
  navigation?: NavigationItem[]
}

const props = defineProps<Props>()
</script>
