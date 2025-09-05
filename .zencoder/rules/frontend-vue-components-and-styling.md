---
apply: always
---

# Rule: Vue Components & Styling (Frontend - Consumer LoanShield)

description: >
Enforce modular DDD-style Vue component design with LoanShield styling standards.
Each page section must be its own component, support light/dark mode, and be optimized for performance.

rules:

component_structure:
- rule: "Each page section (hero, form, table, card, chart, footer, etc.) MUST be its own Vue component."
- rule: "Components MUST be scoped to their feature folder:"
paths:
- page_specific: "pages/<PageName>/components/"
- feature_specific: "components/<FeatureName>/"
- global_ui: "components/ui/"
- rule: "No god components; break large features into smaller composable components."

performance:
- use_state_management: "Pinia stores or composables for shared state."
- avoid_props_drilling: true
- computed_watch: "Use computed properties and watch to minimize re-renders."
- logic_location: "API calls and business logic must reside in composables/services, not UI components."
- vue_optimizations: ["v-memo", "defineProps", "shallowRef"]
- large_list_rendering: "Use v-for with key, pagination, or virtual scrolling."

styling:
framework: "TailwindCSS"
layout: "Use grid/flexbox for alignment; generous padding and gap spacing."
corner_shadow: "rounded-2xl, shadow-md/shadow-lg"
typography:
headline: "text-2xl font-semibold text-gray-900 dark:text-gray-100"
subheading: "text-lg font-medium text-gray-800 dark:text-gray-200"
body: "text-base text-gray-700 dark:text-gray-300"
buttons:
primary: "bg-blue-600 hover:bg-blue-700 text-white dark:bg-blue-500 dark:hover:bg-blue-600 rounded-xl px-4 py-2"
secondary: "bg-gray-100 hover:bg-gray-200 text-gray-800 dark:bg-gray-800 dark:hover:bg-gray-700 dark:text-gray-100 rounded-xl px-4 py-2"
cards: "rounded-2xl shadow-lg p-6 bg-white dark:bg-gray-900"
colors:
primary_light: ["blue-600", "blue-700"]
primary_dark: ["blue-500", "blue-600"]
accent_success: "green-500"
accent_error: "red-500"
background_light: "gray-50"
background_dark: "gray-900"

feature_creation_example:
description: "When a new feature is created, AI must generate the main page, scoped components, and store if needed."
example:
main_page: "pages/loan/LoanCalculatorPage.vue"
components_folder: "pages/loan/components/"
components: ["LoanInputForm.vue", "LoanResultCard.vue", "LoanSummaryChart.vue"]
reusable_components: "components/ui/"
store: "stores/loanCalculator.js"
