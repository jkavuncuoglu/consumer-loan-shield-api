<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

interface Props {
    result?: any | null;
    last_inputs?: Record<string, any>;
}

const props = defineProps<Props>();

const form = useForm({
    vin: props.last_inputs?.vin || '',
    make: props.last_inputs?.make || '',
    model: props.last_inputs?.model || '',
    year: props.last_inputs?.year || '',
    trim: props.last_inputs?.trim || '',
    mileage: props.last_inputs?.mileage || '',
    zipcode: props.last_inputs?.zipcode || '',

    msrp: props.last_inputs?.msrp || '',
    purchase_price: props.last_inputs?.purchase_price || '',
    purchase_date: props.last_inputs?.purchase_date || '',
    projection_months: props.last_inputs?.projection_months || 60,
});

const submit = () => {
    form.post(route('car-value.store'));
};
</script>

<template>
    <AppLayout>
        <Head title="Car Value Estimator" />

        <div class="space-y-8 px-4 py-6">
            <Heading title="Car Value Estimator" description="Get market value from MarketCheck and track depreciation over time" />

            <form @submit.prevent="submit" class="grid gap-6 md:grid-cols-2">
                <div class="col-span-2"><h3 class="text-base font-semibold">Vehicle</h3></div>
                <div class="grid gap-2">
                    <Label for="vin">VIN</Label>
                    <Input id="vin" v-model="form.vin" placeholder="VIN (optional)" />
                    <InputError :message="form.errors.vin" />
                </div>
                <div class="grid gap-2">
                    <Label for="make">Make</Label>
                    <Input id="make" v-model="form.make" placeholder="Toyota" />
                    <InputError :message="form.errors.make" />
                </div>
                <div class="grid gap-2">
                    <Label for="model">Model</Label>
                    <Input id="model" v-model="form.model" placeholder="Camry" />
                    <InputError :message="form.errors.model" />
                </div>
                <div class="grid gap-2">
                    <Label for="year">Year</Label>
                    <Input id="year" v-model="form.year" type="number" placeholder="2022" />
                    <InputError :message="form.errors.year" />
                </div>
                <div class="grid gap-2">
                    <Label for="trim">Trim</Label>
                    <Input id="trim" v-model="form.trim" placeholder="XLE" />
                    <InputError :message="form.errors.trim" />
                </div>
                <div class="grid gap-2">
                    <Label for="mileage">Mileage</Label>
                    <Input id="mileage" v-model="form.mileage" type="number" placeholder="25000" />
                    <InputError :message="form.errors.mileage" />
                </div>
                <div class="grid gap-2">
                    <Label for="zipcode">Zipcode</Label>
                    <Input id="zipcode" v-model="form.zipcode" placeholder="94105" />
                    <InputError :message="form.errors.zipcode" />
                </div>

                <div class="col-span-2"><h3 class="text-base font-semibold">Depreciation</h3></div>
                <div class="grid gap-2">
                    <Label for="msrp">MSRP (optional)</Label>
                    <Input id="msrp" v-model="form.msrp" type="number" step="0.01" placeholder="35000" />
                    <InputError :message="form.errors.msrp" />
                </div>
                <div class="grid gap-2">
                    <Label for="purchase_price">Purchase price (optional)</Label>
                    <Input id="purchase_price" v-model="form.purchase_price" type="number" step="0.01" placeholder="32000" />
                    <InputError :message="form.errors.purchase_price" />
                </div>
                <div class="grid gap-2">
                    <Label for="purchase_date">Purchase date (optional)</Label>
                    <Input id="purchase_date" v-model="form.purchase_date" type="date" />
                    <InputError :message="form.errors.purchase_date" />
                </div>
                <div class="grid gap-2">
                    <Label for="projection_months">Projection months</Label>
                    <Input id="projection_months" v-model="form.projection_months" type="number" placeholder="60" />
                    <InputError :message="form.errors.projection_months" />
                </div>

                <div class="col-span-2">
                    <Button type="submit" :disabled="form.processing">Estimate</Button>
                </div>
            </form>

            <div v-if="props.result" class="space-y-6">
                <div class="rounded-lg border p-4">
                    <h3 class="mb-2 font-semibold">Market value</h3>
                    <div class="grid gap-1 text-sm">
                        <div>
                            <span class="text-muted-foreground">Base value:</span>
                            <span class="font-medium">{{ props.result.base_value !== null ? '$' + props.result.base_value.toFixed(2) : 'N/A' }}</span>
                        </div>
                        <div v-if="props.result.market">
                            <span class="text-muted-foreground">Provider:</span>
                            <span class="font-medium">{{ props.result.market.provider.toUpperCase() }}</span>
                        </div>
                        <div v-if="props.result.market">
                            <span class="text-muted-foreground">Market value:</span>
                            <span class="font-medium">${{ props.result.market.value.toFixed(2) }}</span>
                        </div>
                    </div>
                </div>

                <div class="overflow-auto rounded-lg border p-4" v-if="props.result.depreciation?.future?.length">
                    <h3 class="mb-2 font-semibold">Depreciation projection</h3>
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left">
                                <th class="py-2 pr-3">Month</th>
                                <th class="py-2 pr-3">Date</th>
                                <th class="py-2 pr-3">Estimated value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in props.result.depreciation.future" :key="row.month" class="border-t">
                                <td class="py-2 pr-3">{{ row.month }}</td>
                                <td class="py-2 pr-3">{{ row.date }}</td>
                                <td class="py-2 pr-3">${{ row.estimated_value.toFixed(2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
