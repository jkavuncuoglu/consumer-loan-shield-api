<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <AuthBase title="Log in to your account" description="Enter your email and password below to log in">
        <Head title="Log in" />

        <div v-if="status" class="mb-4 text-center text-sm font-medium text-green-600">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="flex flex-col gap-6">
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="email" class="dark:text-white">Email address</Label>
                    <Input
                        id="email"
                        type="email"
                        required
                        autofocus
                        :tabindex="1"
                        autocomplete="email"
                        v-model="form.email"
                        placeholder="email@example.com"
                        class="dark:border-emerald-700 dark:text-emerald-700"
                    />
                    <InputError :message="form.errors.email" />
                </div>

                <div class="grid gap-2">
                    <div class="flex items-center justify-between">
                        <Label for="password" class="dark:text-white">Password</Label>
                        <TextLink v-if="canResetPassword" :href="route('password.request')" class="text-sm dark:text-white" :tabindex="5">
                            Forgot password?
                        </TextLink>
                    </div>
                    <Input
                        id="password"
                        type="password"
                        required
                        :tabindex="2"
                        autocomplete="current-password"
                        v-model="form.password"
                        placeholder="Password"
                        class="dark:border-emerald-700 dark:text-emerald-700"
                    />
                    <InputError :message="form.errors.password" />
                </div>

                <div class="flex items-center justify-between">
                    <Label for="remember" class="flex items-center space-x-3 text-sm dark:text-white">
                        <Checkbox
                            id="remember"
                            v-model="form.remember"
                            :tabindex="3"
                            class="focus-visible:ring-emerald-700 data-[state=checked]:border-emerald-700 data-[state=checked]:bg-emerald-700 hover:bg-emerald-600 data-[state=checked]:text-white dark:border-emerald-700 dark:bg-white dark:text-emerald-700"
                        />
                        <span>Remember me</span>
                    </Label>
                </div>

                <Button type="submit" :tabindex="4" :disabled="form.processing" class="mt-4 w-full bg-emerald-700 hover:bg-emerald-600 text-white hover: bg-emerald-700 hover:bg-emerald-600">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Log in
                </Button>
            </div>

            <div class="text-center text-sm text-muted-foreground">
                Don't have an account?
<!--                <TextLink :href="route('register')" :tabindex="5">Sign up</TextLink>-->
            </div>
            <div class="text-center text-sm text-muted-foreground">
                Go back
                <TextLink :href="route('home')" :tabindex="5">Home</TextLink>
            </div>
        </form>
    </AuthBase>
</template>
