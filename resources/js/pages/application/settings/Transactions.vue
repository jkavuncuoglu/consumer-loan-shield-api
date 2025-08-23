<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';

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
    has_stripe: boolean;
    invoices: InvoiceItem[];
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [{ title: 'Transactions', href: '/settings/transactions' }];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Transactions" />

        <SettingsLayout>
            <div class="space-y-6">
                <HeadingSmall title="Transactions" description="View your billing history and invoices" />

                <div v-if="!props.has_stripe" class="text-sm text-muted-foreground">
                    No billing account found yet. Start a subscription to generate invoices.
                    <Link class="underline underline-offset-4" :href="'/settings/subscription'">Go to Subscription</Link>
                </div>

                <div v-else>
                    <div v-if="props.invoices.length === 0" class="text-sm text-muted-foreground">You don't have any invoices yet.</div>

                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b text-left">
                                    <th class="py-2 pr-4">Date</th>
                                    <th class="py-2 pr-4">Invoice #</th>
                                    <th class="py-2 pr-4">Total</th>
                                    <th class="py-2 pr-4">Status</th>
                                    <th class="py-2 pr-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="inv in props.invoices" :key="inv.id" class="border-b last:border-0">
                                    <td class="py-2 pr-4 whitespace-nowrap">{{ inv.date ?? '-' }}</td>
                                    <td class="py-2 pr-4">{{ inv.number ?? inv.id }}</td>
                                    <td class="py-2 pr-4">{{ inv.total }}</td>
                                    <td class="py-2 pr-4 capitalize">{{ inv.status ?? 'unknown' }}</td>
                                    <td class="py-2 pr-4">
                                        <div class="flex gap-2">
                                            <a
                                                v-if="inv.invoice_pdf"
                                                :href="inv.invoice_pdf"
                                                target="_blank"
                                                rel="noopener"
                                                class="underline underline-offset-4"
                                                >Download</a
                                            >
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
