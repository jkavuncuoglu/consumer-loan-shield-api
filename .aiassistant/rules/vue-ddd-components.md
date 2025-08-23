---
apply: always
---

# Rule: Vue Components & Styling (Consumer LoanShield)

## Purpose

All Vue code MUST follow modular DDD-style component design and Consumer LoanShield’s styling standards.  
Every **section = its own component**.  
When a new feature is created, the AI Assistant MUST also create the **corresponding Vue component(s)**.  
All components MUST support **light and dark mode** by default.  
All components and logic MUST be designed for **performance** (minimal re-renders, optimized state handling, and stores where appropriate).

---

## Component Placement Rules

- [ ] Each **page section** (hero, form, table, card, chart, footer, etc.) MUST be its own Vue component.
- [ ] Components MUST be scoped to their **feature folder**:
    - Page-specific components → `/pages/<PageName>/components/`
    - Feature-specific components → `/components/<FeatureName>/`
    - Shared global UI building blocks → `/components/ui/` (e.g., Button, Card, Modal).
- [ ] No “god components”: break large features into smaller composable components.

---

## Performance Rules

- [ ] Use **Vue stores (Pinia)** or composables for state that spans multiple components.
- [ ] Avoid unnecessary props drilling — extract state to a store when reused in multiple child components.
- [ ] Use `computed` and `watch` effectively to reduce re-renders.
- [ ] Ensure all API calls and business logic live in **composables or services**, not in UI components.
- [ ] Apply `v-memo`, `defineProps`, and `shallowRef` optimizations where applicable.
- [ ] Always measure rendering cost for large lists; prefer `v-for` with `key` and pagination/virtual scrolling.

---

## Styling Rules (Consumer LoanShield Style)

- [ ] Use **TailwindCSS** for all styling.
- [ ] Layouts should use **grid/flexbox** for clean alignment.
- [ ] Apply **rounded-2xl corners** and **soft shadows** (`shadow-md`, `shadow-lg`) for depth.
- [ ] Use **padding (`p-4`, `p-6`) and spacing (`gap-4`, `gap-6`)** generously.

### Typography

- Headline: `text-2xl font-semibold text-gray-900 dark:text-gray-100`
- Subheading: `text-lg font-medium text-gray-800 dark:text-gray-200`
- Body: `text-base text-gray-700 dark:text-gray-300`

### Buttons

- Primary:  
  `bg-blue-600 hover:bg-blue-700 text-white dark:bg-blue-500 dark:hover:bg-blue-600 rounded-xl px-4 py-2`
- Secondary:  
  `bg-gray-100 hover:bg-gray-200 text-gray-800 dark:bg-gray-800 dark:hover:bg-gray-700 dark:text-gray-100 rounded-xl px-4 py-2`

### Cards

- `rounded-2xl shadow-lg p-6 bg-white dark:bg-gray-900`

### Colors

- Primary: `blue-600` / `blue-700` (light), `blue-500` / `blue-600` (dark)
- Accent: `green-500` (success), `red-500` (error)
- Background: `gray-50` (light), `gray-900` (dark)

---

## Example: Feature Creation

**Feature:** Loan Calculator

1. Create main page `pages/loan/LoanCalculatorPage.vue`
2. Create scoped folder: `pages/loan/components/`
    - `LoanInputForm.vue`
    - `LoanResultCard.vue`
    - `LoanSummaryChart.vue`
3. If a card or button is reusable → place it in `components/ui/` instead of duplicating.
4. Extract state logic into a store: `stores/loanCalculator.js`

```vue
<!-- pages/loan/components/LoanCalculator.vue -->
<script setup>
import LoanInputForm from './LoanInputForm.vue';
import LoanResultCard from './LoanResultCard.vue';
</script>

<template>
    <div class="grid gap-4 rounded-2xl bg-white p-6 shadow-lg dark:bg-gray-900">
        <h2 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Loan Calculator</h2>
        <LoanInputForm />
        <LoanResultCard />
    </div>
</template>

<style scoped>
...
</style>
```
