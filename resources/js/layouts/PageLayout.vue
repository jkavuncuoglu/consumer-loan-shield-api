<template>
  <div class="min-h-screen bg-background">
    <!-- Navigation -->
    <nav class="border-b border-border bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/60">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
          <div class="flex items-center">
            <Link :href="route('home')" class="flex items-center space-x-2">
              <span class="text-xl font-bold text-foreground">{{ $page.props.app.name }}</span>
            </Link>
          </div>

          <!-- Main Navigation -->
          <div class="hidden md:flex items-center space-x-8">
            <NavigationMenu v-if="navigation" :items="navigation" />
          </div>

          <!-- Mobile menu button -->
          <div class="md:hidden flex items-center">
            <button
              @click="mobileMenuOpen = !mobileMenuOpen"
              class="inline-flex items-center justify-center p-2 rounded-md text-muted-foreground hover:text-foreground hover:bg-accent focus:outline-none focus:ring-2 focus:ring-inset focus:ring-primary"
            >
              <Icon :name="mobileMenuOpen ? 'x' : 'menu'" class="h-6 w-6" />
            </button>
          </div>
        </div>
      </div>

      <!-- Mobile Navigation -->
      <div v-if="mobileMenuOpen" class="md:hidden">
        <div class="px-2 pt-2 pb-3 space-y-1 sm:px-3 border-t border-border">
          <MobileNavigationMenu v-if="navigation" :items="navigation" @close="mobileMenuOpen = false" />
        </div>
      </div>
    </nav>

    <!-- Main Content -->
    <main>
      <slot />
    </main>

    <!-- Footer -->
    <footer class="bg-muted border-t border-border">
      <div class="max-w-7xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
          <div class="col-span-1 md:col-span-2">
            <Link :href="route('home')" class="flex items-center space-x-2">
              <span class="text-xl font-bold text-foreground">{{ $page.props.app.name }}</span>
            </Link>
            <p class="mt-2 text-sm text-muted-foreground">
              Your trusted partner for financial analysis and insights.
            </p>
          </div>

          <div>
            <h3 class="text-sm font-semibold text-foreground uppercase tracking-wider">Company</h3>
            <ul class="mt-4 space-y-2">
              <li><Link href="/about-us" class="text-sm text-muted-foreground hover:text-foreground">About Us</Link></li>
              <li><Link href="/contact-us" class="text-sm text-muted-foreground hover:text-foreground">Contact</Link></li>
              <li><Link href="/blog" class="text-sm text-muted-foreground hover:text-foreground">Blog</Link></li>
            </ul>
          </div>

          <div>
            <h3 class="text-sm font-semibold text-foreground uppercase tracking-wider">Legal</h3>
            <ul class="mt-4 space-y-2">
              <li><Link href="/privacy-policy" class="text-sm text-muted-foreground hover:text-foreground">Privacy Policy</Link></li>
              <li><Link href="/terms-of-service" class="text-sm text-muted-foreground hover:text-foreground">Terms of Service</Link></li>
              <li><Link href="/legal-disclaimer" class="text-sm text-muted-foreground hover:text-foreground">Legal Disclaimer</Link></li>
            </ul>
          </div>
        </div>

        <div class="mt-8 border-t border-border pt-8">
          <p class="text-sm text-muted-foreground text-center">
            © {{ new Date().getFullYear() }} {{ $page.props.app.name }}. All rights reserved.
          </p>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import Icon from '@/components/Icon.vue'
import NavigationMenu from '@/components/NavigationMenu.vue'
import MobileNavigationMenu from '@/components/MobileNavigationMenu.vue'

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
  navigation?: NavigationItem[]
}

const props = defineProps<Props>()
const mobileMenuOpen = ref(false)
</script>