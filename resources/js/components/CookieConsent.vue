<template>
  <teleport to="body">
    <div
      v-if="showBanner"
      class="fixed bottom-0 left-0 right-0 z-50 bg-card border-t border-border shadow-lg"
      role="dialog"
      aria-labelledby="cookie-consent-title"
      aria-describedby="cookie-consent-description"
    >
      <div class="container mx-auto px-4 py-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
          <div class="flex-1">
            <h2 id="cookie-consent-title" class="text-lg font-semibold text-foreground mb-2">
              Cookie Preferences
            </h2>
            <p id="cookie-consent-description" class="text-muted-foreground text-sm">
              We use cookies to enhance your experience, analyze site usage, and assist in marketing efforts.
              You can customize your preferences or accept all cookies.
            </p>
            <div class="mt-2">
              <Link
                href="/privacy-policy"
                class="text-primary hover:text-primary/80 text-sm underline"
              >
                Privacy Policy
              </Link>
              <span class="text-muted-foreground text-sm mx-2">•</span>
              <Link
                href="/cookie-policy"
                class="text-primary hover:text-primary/80 text-sm underline"
              >
                Cookie Policy
              </Link>
            </div>
          </div>

          <div class="flex flex-col sm:flex-row gap-3">
            <button
              @click="showPreferences = true"
              class="px-4 py-2 border border-border rounded-md hover:bg-accent transition-colors text-sm"
            >
              Customize
            </button>
            <button
              @click="acceptAll"
              class="px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors text-sm"
            >
              Accept All
            </button>
            <button
              @click="acceptNecessary"
              class="px-4 py-2 border border-border rounded-md hover:bg-accent transition-colors text-sm"
            >
              Necessary Only
            </button>
          </div>
        </div>
      </div>

      <!-- Preferences Modal -->
      <div
        v-if="showPreferences"
        class="fixed inset-0 bg-black/50 flex items-center justify-center z-60 p-4"
        @click.self="showPreferences = false"
      >
        <div class="bg-card border border-border rounded-lg w-full max-w-2xl max-h-[90vh] overflow-hidden">
          <div class="flex items-center justify-between p-6 border-b border-border">
            <h3 class="text-xl font-semibold text-foreground">Cookie Preferences</h3>
            <button
              @click="showPreferences = false"
              class="text-muted-foreground hover:text-foreground"
            >
              <Icon name="x" class="h-5 w-5" />
            </button>
          </div>

          <div class="p-6 overflow-y-auto max-h-[70vh] space-y-6">
            <div class="space-y-4">
              <!-- Necessary Cookies -->
              <div class="border border-border rounded-lg p-4">
                <div class="flex items-center justify-between mb-2">
                  <h4 class="font-medium text-foreground">Necessary Cookies</h4>
                  <span class="text-sm text-muted-foreground bg-muted px-2 py-1 rounded">Always On</span>
                </div>
                <p class="text-sm text-muted-foreground mb-3">
                  Essential for the website to function properly. These cannot be disabled.
                </p>
                <p class="text-xs text-muted-foreground">
                  Examples: Authentication, security, shopping cart functionality
                </p>
              </div>

              <!-- Functional Cookies -->
              <div class="border border-border rounded-lg p-4">
                <div class="flex items-center justify-between mb-2">
                  <h4 class="font-medium text-foreground">Functional Cookies</h4>
                  <label class="relative inline-flex items-center cursor-pointer">
                    <input
                      v-model="preferences.functional"
                      type="checkbox"
                      class="sr-only peer"
                    />
                    <div class="w-11 h-6 bg-muted peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary/20 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                  </label>
                </div>
                <p class="text-sm text-muted-foreground mb-3">
                  Enhance functionality and personalization, such as chat widgets and videos.
                </p>
                <p class="text-xs text-muted-foreground">
                  Examples: Live chat, embedded videos, social media widgets
                </p>
              </div>

              <!-- Analytics Cookies -->
              <div class="border border-border rounded-lg p-4">
                <div class="flex items-center justify-between mb-2">
                  <h4 class="font-medium text-foreground">Analytics Cookies</h4>
                  <label class="relative inline-flex items-center cursor-pointer">
                    <input
                      v-model="preferences.analytics"
                      type="checkbox"
                      class="sr-only peer"
                    />
                    <div class="w-11 h-6 bg-muted peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary/20 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                  </label>
                </div>
                <p class="text-sm text-muted-foreground mb-3">
                  Help us understand how visitors interact with our website.
                </p>
                <p class="text-xs text-muted-foreground">
                  Examples: Google Analytics, page views, user behavior tracking
                </p>
              </div>

              <!-- Marketing Cookies -->
              <div class="border border-border rounded-lg p-4">
                <div class="flex items-center justify-between mb-2">
                  <h4 class="font-medium text-foreground">Marketing Cookies</h4>
                  <label class="relative inline-flex items-center cursor-pointer">
                    <input
                      v-model="preferences.marketing"
                      type="checkbox"
                      class="sr-only peer"
                    />
                    <div class="w-11 h-6 bg-muted peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary/20 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                  </label>
                </div>
                <p class="text-sm text-muted-foreground mb-3">
                  Used to deliver personalized ads and measure advertising effectiveness.
                </p>
                <p class="text-xs text-muted-foreground">
                  Examples: Facebook Pixel, Google Ads, retargeting pixels
                </p>
              </div>
            </div>
          </div>

          <div class="flex justify-between items-center p-6 border-t border-border">
            <button
              @click="acceptNecessaryFromModal"
              class="px-4 py-2 border border-border rounded-md hover:bg-accent transition-colors"
            >
              Necessary Only
            </button>
            <div class="flex gap-3">
              <button
                @click="showPreferences = false"
                class="px-4 py-2 border border-border rounded-md hover:bg-accent transition-colors"
              >
                Cancel
              </button>
              <button
                @click="savePreferences"
                class="px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors"
              >
                Save Preferences
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </teleport>
</template>

<script setup lang="ts">
import { ref, onMounted, reactive } from 'vue'
import { Link } from '@inertiajs/vue3'
import Icon from '@/components/Icon.vue'

interface CookiePreferences {
  necessary: boolean
  functional: boolean
  analytics: boolean
  marketing: boolean
}

const showBanner = ref(false)
const showPreferences = ref(false)

const preferences = reactive<CookiePreferences>({
  necessary: true, // Always true
  functional: false,
  analytics: false,
  marketing: false,
})

const COOKIE_NAME = 'cookie_consent'
const COOKIE_EXPIRES_DAYS = 365

const loadSavedPreferences = (): CookiePreferences | null => {
  try {
    const saved = localStorage.getItem(COOKIE_NAME)
    return saved ? JSON.parse(saved) : null
  } catch {
    return null
  }
}

const saveConsentToStorage = (consents: CookiePreferences) => {
  try {
    localStorage.setItem(COOKIE_NAME, JSON.stringify(consents))

    // Also set a simple cookie for server-side detection
    document.cookie = `${COOKIE_NAME}=true; expires=${new Date(Date.now() + COOKIE_EXPIRES_DAYS * 24 * 60 * 60 * 1000).toUTCString()}; path=/; SameSite=Lax`
  } catch (error) {
    console.error('Failed to save cookie preferences:', error)
  }
}

const sendConsentToServer = async (consents: CookiePreferences) => {
  try {
    await fetch('/api/privacy/consent', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      },
      body: JSON.stringify({
        consents,
        privacy_policy_version: '1.0',
        cookie_policy_version: '1.0',
      }),
    })
  } catch (error) {
    console.error('Failed to send consent to server:', error)
  }
}

const acceptAll = async () => {
  const allConsents: CookiePreferences = {
    necessary: true,
    functional: true,
    analytics: true,
    marketing: true,
  }

  Object.assign(preferences, allConsents)
  saveConsentToStorage(allConsents)
  await sendConsentToServer(allConsents)

  showBanner.value = false

  // Trigger analytics and marketing scripts if needed
  window.dispatchEvent(new CustomEvent('cookiesAccepted', { detail: allConsents }))
}

const acceptNecessary = async () => {
  const necessaryOnly: CookiePreferences = {
    necessary: true,
    functional: false,
    analytics: false,
    marketing: false,
  }

  Object.assign(preferences, necessaryOnly)
  saveConsentToStorage(necessaryOnly)
  await sendConsentToServer(necessaryOnly)

  showBanner.value = false
}

const acceptNecessaryFromModal = async () => {
  await acceptNecessary()
  showPreferences.value = false
}

const savePreferences = async () => {
  const currentPreferences = { ...preferences }

  saveConsentToStorage(currentPreferences)
  await sendConsentToServer(currentPreferences)

  showBanner.value = false
  showPreferences.value = false

  // Trigger event for other scripts to react
  window.dispatchEvent(new CustomEvent('cookiesAccepted', { detail: currentPreferences }))
}

onMounted(() => {
  // Check if user has already given consent
  const savedPreferences = loadSavedPreferences()

  if (savedPreferences) {
    Object.assign(preferences, savedPreferences)
    // User has already made their choice, don't show banner
    showBanner.value = false

    // Trigger event for scripts that depend on consent
    window.dispatchEvent(new CustomEvent('cookiesAccepted', { detail: savedPreferences }))
  } else {
    // Show banner after a short delay to avoid flickering
    setTimeout(() => {
      showBanner.value = true
    }, 1000)
  }
})

// Expose method to re-show preferences (for privacy settings page)
defineExpose({
  showPreferencesModal: () => {
    showPreferences.value = true
  },
  getCurrentPreferences: () => ({ ...preferences }),
})
</script>

<style scoped>
/* Additional custom styles if needed */
.z-60 {
  z-index: 60;
}
</style>
