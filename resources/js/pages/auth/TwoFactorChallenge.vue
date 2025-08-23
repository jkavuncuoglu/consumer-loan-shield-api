<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{
    canResetPassword: boolean;
}>();

const mode = ref<'totp' | 'recovery'>('totp');

const form = useForm({
    code: '',
    recovery_code: '',
});

const submit = () => {
    form.post(route('two-factor.login'));
};
</script>

<template>
    <AuthBase title="Two‑factor authentication" description="Enter your 6‑digit authenticator code or use a recovery code to continue">
        <Head title="Two‑factor challenge" />

        <form @submit.prevent="submit" class="flex flex-col gap-6">
            <div class="grid gap-6">
                <div class="flex items-center gap-3 text-sm">
                    <button type="button" class="underline" :class="{ 'font-semibold': mode === 'totp' }" @click="mode = 'totp'">
                        Use authenticator code
                    </button>
                    <span class="text-muted-foreground">or</span>
                    <button type="button" class="underline" :class="{ 'font-semibold': mode === 'recovery' }" @click="mode = 'recovery'">
                        Use a recovery code
                    </button>
                </div>

                <template v-if="mode === 'totp'">
                    <div class="grid gap-2">
                        <Label for="code">Authentication code</Label>
                        <Input id="code" inputmode="numeric" autocomplete="one-time-code" v-model="form.code" placeholder="123456" />
                        <InputError :message="form.errors.code" />
                    </div>
                </template>
                <template v-else>
                    <div class="grid gap-2">
                        <Label for="recovery_code">Recovery code</Label>
                        <Input id="recovery_code" v-model="form.recovery_code" placeholder="XXXXX-XXXXX" />
                        <InputError :message="form.errors.recovery_code || form.errors.code" />
                    </div>
                </template>

                <div class="text-xs text-muted-foreground">
                    If you do not have access to your authenticator app, you may use one of your recovery codes. Each recovery code can be used once.
                </div>

                <Button type="submit" class="mt-2 w-full" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Continue
                </Button>
            </div>

            <div class="text-center text-sm text-muted-foreground">
                <TextLink :href="route('login')">Back to login</TextLink>
                <span v-if="canResetPassword"> · </span>
                <TextLink v-if="canResetPassword" :href="route('password.request')">Forgot password?</TextLink>
            </div>
        </form>
    </AuthBase>
</template>
