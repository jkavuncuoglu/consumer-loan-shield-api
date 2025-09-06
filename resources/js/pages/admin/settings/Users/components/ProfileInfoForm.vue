<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface GenderOption {
    value: string;
    label: string;
}

const props = withDefaults(
    defineProps<{
        form: any; // Inertia useForm instance or compatible reactive object
        genders: GenderOption[];
        onSubmit: () => void;
        title?: string;
        description?: string;
        showEmail?: boolean;
        showAcceptsMarketing?: boolean;
        roles?: Array<{ id: number | string; name: string } | any>;
        showRole?: boolean;
    }>(),
    {
        title: 'Profile information',
        description: 'Update your personal details.',
        showEmail: false,
        showAcceptsMarketing: true,
        roles: () => [],
        showRole: true,
    },
);
</script>

<template>
    <div class="flex flex-col space-y-6">
        <HeadingSmall :title="props.title" :description="props.description" />

        <form @submit.prevent="props.onSubmit" class="space-y-6">
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="first_name">First name</Label>
                    <Input id="first_name" v-model="props.form.first_name" required autocomplete="given-name" placeholder="First name" />
                    <InputError class="mt-2" :message="props.form.errors?.first_name" />
                </div>
                <div class="grid gap-2">
                    <Label for="last_name">Last name</Label>
                    <Input id="last_name" v-model="props.form.last_name" required autocomplete="family-name" placeholder="Last name" />
                    <InputError class="mt-2" :message="props.form.errors?.last_name" />
                </div>
            </div>

            <div v-if="props.showEmail" class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input id="email" type="email" v-model="props.form.email" autocomplete="email" placeholder="user@domain.com" />
                <InputError class="mt-2" :message="props.form.errors?.email" />
            </div>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="phone">Phone</Label>
                    <Input id="phone" v-model="props.form.phone" autocomplete="tel" placeholder="+1 555 555 5555" />
                    <InputError class="mt-2" :message="props.form.errors?.phone" />
                </div>
                <div class="grid gap-2">
                    <Label for="date_of_birth">Date of birth</Label>
                    <Input id="date_of_birth" type="date" v-model="props.form.date_of_birth" />
                    <InputError class="mt-2" :message="props.form.errors?.date_of_birth" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="gender">Gender</Label>
                <select
                    id="gender"
                    v-model="props.form.gender"
                    class="mt-1 block w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm focus:ring-2 focus:ring-zinc-400 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-white"
                >
                    <option v-for="g in props.genders" :key="g.value" :value="g.value">{{ g.label }}</option>
                </select>
                <InputError class="mt-2" :message="props.form.errors?.gender" />
            </div>

            <div class="grid gap-2">
                <Label for="address_line1">Address line 1</Label>
                <Input id="address_line1" v-model="props.form.address_line1" placeholder="Street address" autocomplete="address-line1" />
                <InputError class="mt-2" :message="props.form.errors?.address_line1" />
            </div>
            <div class="grid gap-2">
                <Label for="address_line2">Address line 2</Label>
                <Input id="address_line2" v-model="props.form.address_line2" placeholder="Apartment, suite, etc." autocomplete="address-line2" />
                <InputError class="mt-2" :message="props.form.errors?.address_line2" />
            </div>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                <div class="grid gap-2">
                    <Label for="city">City</Label>
                    <Input id="city" v-model="props.form.city" autocomplete="address-level2" placeholder="City" />
                    <InputError class="mt-2" :message="props.form.errors?.city" />
                </div>
                <div class="grid gap-2">
                    <Label for="state">State</Label>
                    <Input id="state" v-model="props.form.state" autocomplete="address-level1" placeholder="State" />
                    <InputError class="mt-2" :message="props.form.errors?.state" />
                </div>
                <div class="grid gap-2">
                    <Label for="postal_code">Postal code</Label>
                    <Input id="postal_code" v-model="props.form.postal_code" autocomplete="postal-code" placeholder="Postal code" />
                    <InputError class="mt-2" :message="props.form.errors?.postal_code" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="country">Country</Label>
                <Input id="country" v-model="props.form.country" autocomplete="country" placeholder="Country" />
                <InputError class="mt-2" :message="props.form.errors?.country" />
            </div>

            <div v-if="props.showRole" class="grid gap-2">
                <Label for="role">Role</Label>
                <select
                    id="role"
                    v-model="props.form.role"
                    class="mt-1 block w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm focus:ring-2 focus:ring-zinc-400 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-white"
                >
                    <option value="">None</option>
                    <option v-for="r in props.roles" :key="r.id ?? r" :value="r.id ?? r">{{ r.name ?? r }}</option>
                </select>
                <InputError class="mt-2" :message="props.form.errors?.role" />
            </div>

            <slot name="extra" />

            <div class="flex items-center gap-4">
                <Button :disabled="props.form.processing" type="submit">Save</Button>
                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p v-show="props.form.recentlySuccessful" class="text-sm text-zinc-600">Saved.</p>
                </Transition>
            </div>
        </form>
    </div>
</template>
