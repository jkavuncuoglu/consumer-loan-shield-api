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
        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Vehicle Information</h3>
        
        <div class="grid gap-4 md:grid-cols-2">
            <div class="grid gap-2">
                <Label for="vin">VIN</Label>
                <Input 
                    id="vin" 
                    v-model="form.vin" 
                    placeholder="VIN (optional)"
                    class="rounded-xl"
                />
                <InputError :message="form.errors.vin" />
            </div>
            
            <div class="grid gap-2">
                <Label for="make">Make</Label>
                <Input 
                    id="make" 
                    v-model="form.make" 
                    placeholder="Toyota"
                    class="rounded-xl"
                />
                <InputError :message="form.errors.make" />
            </div>
            
            <div class="grid gap-2">
                <Label for="model">Model</Label>
                <Input 
                    id="model" 
                    v-model="form.model" 
                    placeholder="Camry"
                    class="rounded-xl"
                />
                <InputError :message="form.errors.model" />
            </div>
            
            <div class="grid gap-2">
                <Label for="year">Year</Label>
                <Input 
                    id="year" 
                    v-model="form.year" 
                    type="number" 
                    placeholder="2022"
                    class="rounded-xl"
                />
                <InputError :message="form.errors.year" />
            </div>
            
            <div class="grid gap-2">
                <Label for="trim">Trim</Label>
                <Input 
                    id="trim" 
                    v-model="form.trim" 
                    placeholder="XLE"
                    class="rounded-xl"
                />
                <InputError :message="form.errors.trim" />
            </div>
            
            <div class="grid gap-2">
                <Label for="mileage">Mileage</Label>
                <Input 
                    id="mileage" 
                    v-model="form.mileage" 
                    type="number" 
                    placeholder="25000"
                    class="rounded-xl"
                />
                <InputError :message="form.errors.mileage" />
            </div>
            
            <div class="grid gap-2">
                <Label for="zipcode">Zipcode</Label>
                <Input 
                    id="zipcode" 
                    v-model="form.zipcode" 
                    placeholder="94105"
                    class="rounded-xl"
                />
                <InputError :message="form.errors.zipcode" />
            </div>
        </div>
    </div>
</template>