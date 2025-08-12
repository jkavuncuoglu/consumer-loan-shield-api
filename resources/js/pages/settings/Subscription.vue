<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import type { BreadcrumbItem } from '@/types';

interface TierOption {
  key: string;
  label: string;
  capacity: number | null;
  analyses_per_month: number | null;
  price_monthly: number;
  features: string[];
}

interface Props {
  current_tier: string;
  tiers: TierOption[];
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
  { title: 'Subscription settings', href: '/settings/subscription' },
];

const form = useForm({
  tier: props.current_tier,
});

const submit = () => {
  form.put(route('subscription.update'), { preserveScroll: true });
};
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbItems">
    <Head title="Subscription settings" />

    <SettingsLayout>
      <div class="space-y-6">
        <HeadingSmall title="Subscription" description="Choose your plan and garage capacity" />

        <form @submit.prevent="submit" class="space-y-4 max-w-md">
          <div class="grid gap-2">
            <label for="tier" class="text-sm font-medium">Plan</label>
            <select id="tier" v-model="form.tier" class="h-10 rounded-md border bg-transparent px-3 py-2 text-sm">
              <option v-for="t in props.tiers" :key="t.key" :value="t.key">
                {{ t.label }} ({{ t.capacity ?? 'Unlimited' }} vehicles, {{ t.analyses_per_month ?? 'Unlimited' }} analyses/mo) - ${{ t.price_monthly }}/mo
              </option>
            </select>
          </div>

          <div class="text-sm text-muted-foreground space-y-1">
            <div>
              Current capacity: {{ (props.tiers.find(t => t.key === form.tier)?.capacity ?? 'Unlimited') }} vehicles
            </div>
            <div>
              Loan analyses per month: {{ (props.tiers.find(t => t.key === form.tier)?.analyses_per_month ?? 'Unlimited') }}
            </div>
          </div>

          <div>
            <div class="text-sm font-medium mb-1">Features</div>
            <ul class="list-disc pl-6 text-sm">
              <li v-for="f in (props.tiers.find(t => t.key === form.tier)?.features ?? [])" :key="f">{{ f }}</li>
            </ul>
          </div>

          <Button type="submit" :disabled="form.processing">Update subscription</Button>
        </form>
      </div>
    </SettingsLayout>
  </AppLayout>
</template>
