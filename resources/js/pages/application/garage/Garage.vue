<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Heading from '@/components/Heading.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Button } from '@/components/ui/button';
import InputError from '@/components/InputError.vue';
import type { BreadcrumbItem } from '@/types';

interface Vehicle {
  id: number;
  vin?: string | null;
  make?: string | null;
  model?: string | null;
  year?: number | null;
  trim?: string | null;
  mileage?: number | null;
  created_at?: string | null;
}

interface Props {
  vehicles: Vehicle[];
  capacity: number;
  can_add: boolean;
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
  { title: 'Garage', href: '/garage' },
];

const form = useForm({
  vin: '',
  make: '',
  model: '',
  year: '',
  trim: '',
  mileage: '',
});

const submit = () => {
  form.post(route('garage.store'), { preserveScroll: true });
};

const removeVehicle = (id: number) => {
  form.delete(route('garage.destroy', id), { preserveScroll: true });
};
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbItems">
    <Head title="Garage" />

    <div class="px-4 py-6 space-y-8">
      <Heading title="Your Garage" :description="`Store and manage your vehicles. ${props.vehicles.length}/${props.capacity} used.`" />

      <div class="rounded-lg border p-4 space-y-4">
        <h3 class="text-base font-semibold">Add vehicle</h3>
        <p v-if="!props.can_add" class="text-sm text-muted-foreground">You have reached your garage capacity. Upgrade your subscription in Settings → Subscription to add more.</p>
        <form @submit.prevent="submit" class="grid gap-4 md:grid-cols-3" :class="{ 'opacity-50 pointer-events-none': !props.can_add }">
          <div class="grid gap-2">
            <Label for="vin">VIN</Label>
            <Input id="vin" v-model="form.vin" placeholder="Optional VIN" />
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
          <div class="col-span-3">
            <Button type="submit" :disabled="form.processing || !props.can_add">Add to garage</Button>
          </div>
        </form>
      </div>

      <div class="rounded-lg border overflow-hidden">
        <div class="p-4 border-b flex items-center justify-between">
          <h3 class="text-base font-semibold">Vehicles</h3>
          <Link class="text-sm underline" href="/settings/subscription">Manage subscription</Link>
        </div>
        <div v-if="props.vehicles.length === 0" class="p-4 text-sm text-muted-foreground">No vehicles in your garage yet.</div>
        <div v-else class="overflow-auto">
          <table class="w-full text-sm">
            <thead>
              <tr class="text-left">
                <th class="py-2 px-3">Make</th>
                <th class="py-2 px-3">Model</th>
                <th class="py-2 px-3">Year</th>
                <th class="py-2 px-3">VIN</th>
                <th class="py-2 px-3">Mileage</th>
                <th class="py-2 px-3">Added</th>
                <th class="py-2 px-3"></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="v in props.vehicles" :key="v.id" class="border-t">
                <td class="py-2 px-3">{{ v.make || '-' }}</td>
                <td class="py-2 px-3">{{ v.model || '-' }}</td>
                <td class="py-2 px-3">{{ v.year || '-' }}</td>
                <td class="py-2 px-3">{{ v.vin || '-' }}</td>
                <td class="py-2 px-3">{{ v.mileage?.toLocaleString?.() ?? '-' }}</td>
                <td class="py-2 px-3">{{ v.created_at }}</td>
                <td class="py-2 px-3 text-right">
                  <Button variant="destructive" size="sm" @click="removeVehicle(v.id)" :disabled="form.processing">Remove</Button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
