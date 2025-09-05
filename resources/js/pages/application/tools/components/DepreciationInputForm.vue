<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface Props {
    form: any;
}

defineProps<Props>();
</script>

<template>
    <div class="space-y-4">
        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Depreciation Settings</h3>
        
        <div class="grid gap-4 md:grid-cols-2">
            <div class="grid gap-2">
                <Label for="msrp">MSRP (optional)</Label>
                <Input 
                    id="msrp" 
                    v-model="form.msrp" 
                    type="number" 
                    step="0.01" 
                    placeholder="35000"
                    class="rounded-xl"
                />
                <InputError :message="form.errors.msrp" />
            </div>
            
            <div class="grid gap-2">
                <Label for="purchase_price">Purchase price (optional)</Label>
                <Input 
                    id="purchase_price" 
                    v-model="form.purchase_price" 
                    type="number" 
                    step="0.01" 
                    placeholder="32000"
                    class="rounded-xl"
                />
                <InputError :message="form.errors.purchase_price" />
            </div>
            
            <div class="grid gap-2">
                <Label for="purchase_date">Purchase date (optional)</Label>
                <Input 
                    id="purchase_date" 
                    v-model="form.purchase_date" 
                    type="date"
                    class="rounded-xl"
                />
                <InputError :message="form.errors.purchase_date" />
            </div>
            
            <div class="grid gap-2">
                <Label for="projection_months">Projection months</Label>
                <Input 
                    id="projection_months" 
                    v-model="form.projection_months" 
                    type="number" 
                    placeholder="60"
                    class="rounded-xl"
                />
                <InputError :message="form.errors.projection_months" />
            </div>
        </div>
    </div>
</template>