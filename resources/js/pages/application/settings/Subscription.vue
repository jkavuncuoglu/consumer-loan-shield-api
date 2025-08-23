<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface TierOption {
    key: string;
    label: string;
    capacity: number | null;
    analyses_per_month: number | null;
    price_monthly: number;
    features: string[];
}

interface InvoiceItem {
    id: string;
    number: string | null;
    date: string | null;
    total: string;
    status: string | null;
    hosted_invoice_url: string | null;
    invoice_pdf: string | null;
}

interface Props {
    current_tier: string;
    tiers: TierOption[];
    invoices: InvoiceItem[];
    checkout_success: boolean;
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [{ title: 'Subscription settings', href: '/settings/subscription' }];

const form = useForm({
    tier: props.current_tier,
});

const loading = ref(false);

const submit = async () => {
    if (loading.value) return;
    loading.value = true;
    try {
        const res = await fetch(route('subscription.checkout'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content ?? '',
            },
            body: JSON.stringify({ tier: form.tier }),
            credentials: 'same-origin',
        });

        const data = await res.json().catch(() => ({}) as any);

        console.log('Subscription response:', data);
        if (!res.ok) {
            throw new Error((data as any)?.message || 'Unable to update subscription.');
        }

        if (data && (data as any).url) {
            window.location.href = (data as any).url as string;
        } else {
            // Fallback: reload page
            window.location.reload();
        }
    } catch (err) {
        alert((err as Error).message || 'Something went wrong.');
        loading.value = false;
    }
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Subscription settings" />

        <SettingsLayout>
            <div class="space-y-6">
                <HeadingSmall title="Subscription" description="Choose your plan and garage capacity" />

                <form @submit.prevent="submit" class="max-w-md space-y-4">
                    <div class="grid gap-2">
                        <label for="tier" class="text-sm font-medium">Plan</label>
                        <select id="tier" v-model="form.tier" class="h-10 rounded-md border bg-transparent px-3 py-2 text-sm">
                            <option v-for="t in props.tiers" :key="t.key" :value="t.key">
                                {{ t.label }} ({{ t.capacity ?? 'Unlimited' }} vehicles, {{ t.analyses_per_month ?? 'Unlimited' }} analyses/mo) - ${{
                                    t.price_monthly
                                }}/mo
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1 text-sm text-muted-foreground">
                        <div>Current capacity: {{ props.tiers.find((t) => t.key === form.tier)?.capacity ?? 'Unlimited' }} vehicles</div>
                        <div>Loan analyses per month: {{ props.tiers.find((t) => t.key === form.tier)?.analyses_per_month ?? 'Unlimited' }}</div>
                    </div>

                    <div>
                        <div class="mb-1 text-sm font-medium">Features</div>
                        <ul class="list-disc pl-6 text-sm">
                            <li v-for="f in props.tiers.find((t) => t.key === form.tier)?.features ?? []" :key="f">{{ f }}</li>
                        </ul>
                    </div>

                    <Button type="submit" :disabled="form.processing || loading">
                        <span v-if="loading">Redirecting…</span>
                        <span v-else>Update subscription</span>
                    </Button>
                </form>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
