<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { ref } from 'vue';

interface Props {
    title?: string;
    roles: string[];
}

const props = defineProps<Props>();

const userForm = useForm({
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    date_of_birth: '',
    gender: 'prefer_not_to_say',
    address_line1: '',
    address_line2: '',
    city: '',
    state: '',
    postal_code: '',
    country: '',
    role: "",
});

const userRoles = ref(props.roles);

const genders = [
    { value: 'male', label: 'Male' },
    { value: 'female', label: 'Female' },
    { value: 'non_binary', label: 'Non-binary' },
    { value: 'other', label: 'Other' },
    { value: 'prefer_not_to_say', label: 'Prefer not to say' },
];

const submitCreateUser = () => {
    userForm.post(route('admin.settings.users.store'));
};

</script>

<template>
    <AdminLayout :title="props.title || 'Create User'">
        <Head title="Create User" />
        <div class="container mx-auto px-4 py-10 text-zinc-900 dark:text-zinc-100">
            <div class="flex flex-col space-y-6">
                <HeadingSmall title="Profile information" description="Update your personal details." />

                <form @submit.prevent="submitCreateUser" class="space-y-6">
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="first_name">First name<span class="text-xxs text-red-800">*</span></Label>
                            <Input id="first_name" v-model="userForm.first_name" required autocomplete="given-name" placeholder="First name" />
                            <InputError class="mt-2" :message="userForm.errors.first_name" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="last_name">Last name<span class="text-xxs text-red-800">*</span></Label>
                            <Input id="last_name" v-model="userForm.last_name" required autocomplete="family-name" placeholder="Last name" />
                            <InputError class="mt-2" :message="userForm.errors.last_name" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="email">Email Address<span class="text-xxs text-red-800">*</span></Label>
                            <Input id="email" v-model="userForm.email" required autocomplete="email" placeholder="user@domain.com" />
                            <InputError class="mt-2" :message="userForm.errors.email" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="phone">Phone</Label>
                            <Input id="phone" v-model="userForm.phone" autocomplete="tel" placeholder="+1 555 555 5555" />
                            <InputError class="mt-2" :message="userForm.errors.phone" />
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="date_of_birth">Date of birth</Label>
                            <Input id="date_of_birth" type="date" v-model="userForm.date_of_birth" />
                            <InputError class="mt-2" :message="userForm.errors.date_of_birth" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="gender">Gender</Label>
                            <select
                                id="gender"
                                v-model="userForm.gender"
                                class="mt-1 block w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm focus:ring-2 focus:ring-zinc-400 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-white"
                            >
                                <option v-for="g in genders" :key="g.value" :value="g.value">{{ g.label }}</option>
                            </select>
                            <InputError class="mt-2" :message="userForm.errors.gender" />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="address_line1">Address line 1</Label>
                        <Input id="address_line1" v-model="userForm.address_line1" placeholder="Street address" autocomplete="address-line1" />
                        <InputError class="mt-2" :message="userForm.errors.address_line1" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="address_line2">Address line 2</Label>
                        <Input id="address_line2" v-model="userForm.address_line2" placeholder="Apartment, suite, etc." autocomplete="address-line2" />
                        <InputError class="mt-2" :message="userForm.errors.address_line2" />
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                        <div class="grid gap-2">
                            <Label for="city">City</Label>
                            <Input id="city" v-model="userForm.city" autocomplete="address-level2" placeholder="City" />
                            <InputError class="mt-2" :message="userForm.errors.city" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="state">State</Label>
                            <Input id="state" v-model="userForm.state" autocomplete="address-level1" placeholder="State" />
                            <InputError class="mt-2" :message="userForm.errors.state" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="postal_code">Postal code</Label>
                            <Input id="postal_code" v-model="userForm.postal_code" autocomplete="postal-code" placeholder="Postal code" />
                            <InputError class="mt-2" :message="userForm.errors.postal_code" />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="country">Country</Label>
                        <Input id="country" v-model="userForm.country" autocomplete="country" placeholder="Country" />
                        <InputError class="mt-2" :message="userForm.errors.country" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="gender">Role</Label>
                        <select
                            id="gender"
                            v-model="userForm.role"
                            required
                            class="mt-1 block w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm focus:ring-2 focus:ring-zinc-400 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-white"
                        >
                            <option value="" selected>Select Role ...</option>
                            <option v-for="r in roles" :key="r.id" :value="r.id">{{ capitalize(r.name) }}</option>
                        </select>
                        <InputError class="mt-2" :message="userForm.errors.gender" />
                    </div>
                    <InputError class="mt-2" :message="userForm.errors.accepts_marketing" />

                    <div class="flex items-center gap-4">
                        <Button :disabled="userForm.processing">Save</Button>
                        <Transition
                            enter-active-class="transition ease-in-out"
                            enter-from-class="opacity-0"
                            leave-active-class="transition ease-in-out"
                            leave-to-class="opacity-0"
                        >
                            <p v-show="userForm.recentlySuccessful" class="text-sm text-zinc-600">Saved.</p>
                        </Transition>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>

<style scoped></style>
