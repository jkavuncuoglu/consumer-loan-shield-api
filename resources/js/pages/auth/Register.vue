<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const step = ref(1);
const totalSteps = 3;

const form = useForm({
    first_name: '',
    last_name: '',
    username: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
    date_of_birth: '',
    gender: '',
    address_line1: '',
    address_line2: '',
    city: '',
    state: '',
    postal_code: '',
    country: 'United States',
    accepts_marketing: false,
    referral_code: '',
});

const canNext = computed(() => {
    if (step.value === 1) {
        return !!form.first_name && !!form.last_name && !!form.email && !!form.password && !!form.password_confirmation;
    }
    if (step.value === 2) {
        return true; // optional fields
    }
    return true;
});

const next = () => {
    if (step.value < totalSteps && canNext.value) step.value++;
};
const back = () => {
    if (step.value > 1) step.value--;
};

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <AuthBase title="Create an account" description="Enter your details to create your account">
        <Head title="Register" />

        <form @submit.prevent="submit" class="flex flex-col gap-6">
            <div class="grid gap-6">
                <div class="text-sm text-muted-foreground">Step {{ step }} of {{ totalSteps }}</div>

                <template v-if="step === 1">
                    <div class="grid gap-2">
                        <Label for="first_name">First name</Label>
                        <Input
                            id="first_name"
                            type="text"
                            required
                            autofocus
                            :tabindex="1"
                            autocomplete="given-name"
                            v-model="form.first_name"
                            placeholder="First name"
                        />
                        <InputError :message="form.errors.first_name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="last_name">Last name</Label>
                        <Input
                            id="last_name"
                            type="text"
                            required
                            :tabindex="2"
                            autocomplete="family-name"
                            v-model="form.last_name"
                            placeholder="Last name"
                        />
                        <InputError :message="form.errors.last_name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="username">Username (optional)</Label>
                        <Input id="username" type="text" :tabindex="3" autocomplete="username" v-model="form.username" placeholder="username" />
                        <InputError :message="form.errors.username" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="email">Email address</Label>
                        <Input
                            id="email"
                            type="email"
                            required
                            :tabindex="4"
                            autocomplete="email"
                            v-model="form.email"
                            placeholder="email@example.com"
                        />
                        <InputError :message="form.errors.email" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="phone">Phone (optional)</Label>
                        <Input id="phone" type="tel" :tabindex="5" autocomplete="tel" v-model="form.phone" placeholder="(555) 555-5555" />
                        <InputError :message="form.errors.phone" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="password">Password</Label>
                        <Input
                            id="password"
                            type="password"
                            required
                            :tabindex="6"
                            autocomplete="new-password"
                            v-model="form.password"
                            placeholder="Password"
                        />
                        <InputError :message="form.errors.password" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="password_confirmation">Confirm password</Label>
                        <Input
                            id="password_confirmation"
                            type="password"
                            required
                            :tabindex="7"
                            autocomplete="new-password"
                            v-model="form.password_confirmation"
                            placeholder="Confirm password"
                        />
                        <InputError :message="form.errors.password_confirmation" />
                    </div>
                </template>

                <template v-else-if="step === 2">
                    <div class="grid gap-2">
                        <Label for="date_of_birth">Date of birth</Label>
                        <Input id="date_of_birth" type="date" :tabindex="1" v-model="form.date_of_birth" />
                        <InputError :message="form.errors.date_of_birth" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="gender">Gender</Label>
                        <select id="gender" v-model="form.gender" class="h-10 w-full rounded-md border bg-background px-3 py-2 text-sm" :tabindex="2">
                            <option value="">Select...</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                            <option value="non_binary">Non-binary</option>
                            <option value="other">Other</option>
                            <option value="prefer_not_to_say">Prefer not to say</option>
                        </select>
                        <InputError :message="form.errors.gender" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="address_line1">Address line 1</Label>
                        <Input id="address_line1" type="text" :tabindex="3" v-model="form.address_line1" />
                        <InputError :message="form.errors.address_line1" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="address_line2">Address line 2</Label>
                        <Input id="address_line2" type="text" :tabindex="4" v-model="form.address_line2" />
                        <InputError :message="form.errors.address_line2" />
                    </div>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        <div class="grid gap-2">
                            <Label for="city">City</Label>
                            <Input id="city" type="text" :tabindex="5" v-model="form.city" />
                            <InputError :message="form.errors.city" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="state">State</Label>
                            <Input id="state" type="text" :tabindex="6" v-model="form.state" />
                            <InputError :message="form.errors.state" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="postal_code">Postal code</Label>
                            <Input id="postal_code" type="text" :tabindex="7" v-model="form.postal_code" />
                            <InputError :message="form.errors.postal_code" />
                        </div>
                    </div>
                    <div class="grid gap-2">
                        <Label for="country">Country</Label>
                        <Input id="country" type="text" :tabindex="8" v-model="form.country" />
                        <InputError :message="form.errors.country" />
                    </div>
                </template>

                <template v-else>
                    <div class="grid gap-2">
                        <Label for="accepts_marketing" class="inline-flex items-center gap-2">
                            <input id="accepts_marketing" type="checkbox" v-model="form.accepts_marketing" :tabindex="1" />
                            Receive product updates and offers
                        </Label>
                        <InputError :message="form.errors.accepts_marketing as any" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="referral_code">Referral code (optional)</Label>
                        <Input id="referral_code" type="text" :tabindex="2" v-model="form.referral_code" />
                        <InputError :message="form.errors.referral_code" />
                    </div>
                </template>

                <div class="flex items-center justify-between gap-3 pt-2">
                    <Button type="button" variant="secondary" @click="back" :disabled="step === 1">Back</Button>
                    <div class="flex-1"></div>
                    <Button v-if="step < totalSteps" type="button" @click="next" :disabled="!canNext">Next</Button>
                    <Button v-else type="submit" class="min-w-32" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        Create account
                    </Button>
                </div>
            </div>

            <div class="text-center text-sm text-muted-foreground">
                Already have an account?
                <TextLink :href="route('login')" class="underline underline-offset-4">Log in</TextLink>
            </div>
        </form>
    </AuthBase>
</template>
