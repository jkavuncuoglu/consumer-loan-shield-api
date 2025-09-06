<script setup lang="ts">
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import { Link, useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';

interface UserLike {
    email?: string | null;
    email_verified_at?: string | null;
    pending_email?: string | null;
    pending_email_verified_at?: string | null;
}

interface Props {
    user: UserLike;
    mustVerifyEmail?: boolean;
    status?: string;
}

const props = defineProps<Props>();

const emailForm = useForm({
    email: '',
});

const promoteForm = useForm({});

const requestEmailChange = () => {
    emailForm.post(route('settings.email.request'), { preserveScroll: true });
};

const promotePendingEmail = () => {
    promoteForm.post(route('settings.email.promote'), { preserveScroll: true });
};
</script>

<template>
    <div class="flex flex-col space-y-6">
        <HeadingSmall title="Email address" description="Manage your email change process." />

        <div class="space-y-4">
            <p class="text-sm text-muted-foreground">
                Current email: <span class="font-medium text-foreground">{{ props.user?.email }}</span>
            </p>
            <div v-if="props.mustVerifyEmail && !props.user?.email_verified_at" class="text-sm text-muted-foreground">
                Your primary email address is unverified.
                <Link
                    :href="route('verification.send')"
                    method="post"
                    as="button"
                    class="text-foreground underline decoration-zinc-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-zinc-500"
                >
                    Resend verification email
                </Link>
            </div>

            <div v-if="props.status === 'verification-link-sent'" class="text-sm font-medium text-green-600">
                A verification link was sent to the pending email address.
            </div>
            <div v-if="props.status === 'pending-email-verified'" class="text-sm font-medium text-green-600">
                Pending email verified. You can now promote it.
            </div>
            <div v-if="props.status === 'email-updated'" class="text-sm font-medium text-green-600">Your email address has been updated.</div>
            <div v-if="props.status === 'email-unchanged'" class="text-sm font-medium text-zinc-600">Your email remains the same.</div>
            <div v-if="props.status === 'no-pending-email'" class="text-sm font-medium text-zinc-600">No pending email on file.</div>

            <div class="rounded-md border border-zinc-200 p-4 dark:border-zinc-800">
                <form @submit.prevent="requestEmailChange" class="space-y-3">
                    <Label for="new_email">Add a new email address</Label>
                    <Input id="new_email" type="email" v-model="emailForm.email" placeholder="new-email@example.com" autocomplete="email" />
                    <InputError :message="emailForm.errors.email" />
                    <div class="flex items-center gap-3">
                        <Button :disabled="emailForm.processing">Send verification link</Button>
                        <span v-if="props.user?.pending_email && !props.user?.pending_email_verified_at" class="text-sm text-muted-foreground"
                            >Pending: {{ props.user.pending_email }} (awaiting verification)</span
                        >
                        <span v-else-if="props.user?.pending_email && props.user?.pending_email_verified_at" class="text-sm text-green-600"
                            >Pending: {{ props.user.pending_email }} (verified)</span
                        >
                    </div>
                </form>
            </div>

            <div v-if="props.user?.pending_email && props.user?.pending_email_verified_at" class="pt-2">
                <form @submit.prevent="promotePendingEmail">
                    <Button variant="secondary" :disabled="promoteForm.processing">Make {{ props.user.pending_email }} my primary email</Button>
                </form>
            </div>
        </div>
    </div>
</template>

<style scoped></style>
