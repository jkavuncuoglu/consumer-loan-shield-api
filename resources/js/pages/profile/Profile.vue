<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';

import DeleteUser from '@/components/DeleteUser.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import PageLayout from '@/layouts/PageLayout.vue';
import { type BreadcrumbItem, type User } from '@/types';

interface Props {
    mustVerifyEmail: boolean;
    status?: string;
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [{ title: 'Profile', href: '/profile' }];

const page = usePage();
const user = page.props.auth.user as User;

const profileForm = useForm({
    first_name: user.first_name ?? '',
    last_name: user.last_name ?? '',
    phone: user.phone ?? '',
    date_of_birth: user.date_of_birth ?? '',
    gender: user.gender ?? 'prefer_not_to_say',
    address_line1: user.address_line1 ?? '',
    address_line2: user.address_line2 ?? '',
    city: user.city ?? '',
    state: user.state ?? '',
    postal_code: user.postal_code ?? '',
    country: user.country ?? 'United States',
    accepts_marketing: !!user.accepts_marketing,
});

const emailForm = useForm({
    email: '',
});

const promoteForm = useForm({});

// API Tokens state (conditionally used if permission is granted)
import { ref, computed, onMounted } from 'vue';
const auth = page.props.auth as any;
const canViewTokens = computed(() => (auth?.permissions || []).includes('api-tokens.view'));
const canCreateTokens = computed(() => (auth?.permissions || []).includes('api-tokens.create'));
const canDeleteTokens = computed(() => (auth?.permissions || []).includes('api-tokens.delete'));
const tokens = ref<{ id: number; name: string; abilities?: string[]; expires_at?: string|null; created_at?: string; last_used_at?: string }[]>([]);
const newTokenName = ref('');
const selectedAbilities = ref<string[]>([]);
const expiresAt = ref<string>('');
const createdPlainTextToken = ref<string | null>(null);

// Available API scopes (abilities). Fetched from backend; falls back to defaults.
import { reactive } from 'vue';
const availableScopes = reactive<string[]>([
    'cars:read', 'cars:write',
    'loans:read', 'loans:write',
    'car-values:read', 'car-values:write',
    'service-recalls:read', 'service-recalls:write',
    // Content, Editorial, Media, Social (fallback)
    'content:view','content:create','content:edit','content:delete','content:publish',
    'editorial:approve','editorial:schedule','editorial:manage',
    'media:view','media:upload','media:edit','media:delete','media:manage',
    'social:view','social:publish','social:schedule','social:manage-accounts','social:delete',
]);

const fetchTokens = async () => {
    if (!canViewTokens.value) return;
    const res = await fetch('/api/tokens', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    if (res.ok) {
        const data = await res.json();
        tokens.value = data.data || [];
    }
};

const createToken = async () => {
    if (!canCreateTokens.value || !newTokenName.value) return;
    createdPlainTextToken.value = null;
    const res = await fetch('/api/tokens', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify({ name: newTokenName.value, abilities: selectedAbilities.value.length ? selectedAbilities.value : ['*'], expires_at: expiresAt.value || null }),
    });
    if (res.ok) {
        const data = await res.json();
        createdPlainTextToken.value = data.plain_text_token;
        newTokenName.value = '';
        await fetchTokens();
    }
};

const deleteToken = async (id: number) => {
    if (!canDeleteTokens.value) return;
    await fetch(`/api/tokens/${id}`, { method: 'DELETE', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    await fetchTokens();
};

onMounted(async () => {
    // Try to fetch abilities from backend (requires permission)
    try {
        if (canCreateTokens.value) {
            const res = await fetch('/api/tokens/abilities', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (res.ok) {
                const data = await res.json();
                if (Array.isArray(data.data) && data.data.length) {
                    availableScopes.splice(0, availableScopes.length, ...data.data);
                }
            }
        }
    } catch {
        // ignore; fallback list remains
    }
    fetchTokens();
});

const genders = [
    { value: 'male', label: 'Male' },
    { value: 'female', label: 'Female' },
    { value: 'non_binary', label: 'Non-binary' },
    { value: 'other', label: 'Other' },
    { value: 'prefer_not_to_say', label: 'Prefer not to say' },
];

const submitProfile = () => {
    profileForm.patch(route('profile.update'), { preserveScroll: true });
};

const requestEmailChange = () => {
    emailForm.post(route('settings.email.request'), { preserveScroll: true });
};

const promotePendingEmail = () => {
    promoteForm.post(route('settings.email.promote'), { preserveScroll: true });
};
</script>

<template>
    <PageLayout :breadcrumbs="breadcrumbItems" :headerFixed="true">
        <Head title="Profile" />

        <div class="container mx-auto px-4 py-10">
            <div class="mx-auto max-w-3xl space-y-10">
                <div class="flex flex-col space-y-6">
                    <HeadingSmall title="Profile information" description="Update your personal details." />

                    <form @submit.prevent="submitProfile" class="space-y-6">
                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="first_name">First name</Label>
                                <Input id="first_name" v-model="profileForm.first_name" required autocomplete="given-name" placeholder="First name" />
                                <InputError class="mt-2" :message="profileForm.errors.first_name" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="last_name">Last name</Label>
                                <Input id="last_name" v-model="profileForm.last_name" required autocomplete="family-name" placeholder="Last name" />
                                <InputError class="mt-2" :message="profileForm.errors.last_name" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="phone">Phone</Label>
                                <Input id="phone" v-model="profileForm.phone" autocomplete="tel" placeholder="+1 555 555 5555" />
                                <InputError class="mt-2" :message="profileForm.errors.phone" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="date_of_birth">Date of birth</Label>
                                <Input id="date_of_birth" type="date" v-model="profileForm.date_of_birth" />
                                <InputError class="mt-2" :message="profileForm.errors.date_of_birth" />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="gender">Gender</Label>
                            <select
                                id="gender"
                                v-model="profileForm.gender"
                                class="mt-1 block w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm focus:ring-2 focus:ring-zinc-400 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-white"
                            >
                                <option v-for="g in genders" :key="g.value" :value="g.value">{{ g.label }}</option>
                            </select>
                            <InputError class="mt-2" :message="profileForm.errors.gender" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="address_line1">Address line 1</Label>
                            <Input id="address_line1" v-model="profileForm.address_line1" placeholder="Street address" />
                            <InputError class="mt-2" :message="profileForm.errors.address_line1" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="address_line2">Address line 2</Label>
                            <Input id="address_line2" v-model="profileForm.address_line2" placeholder="Apartment, suite, etc." />
                            <InputError class="mt-2" :message="profileForm.errors.address_line2" />
                        </div>

                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                            <div class="grid gap-2">
                                <Label for="city">City</Label>
                                <Input id="city" v-model="profileForm.city" />
                                <InputError class="mt-2" :message="profileForm.errors.city" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="state">State</Label>
                                <Input id="state" v-model="profileForm.state" />
                                <InputError class="mt-2" :message="profileForm.errors.state" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="postal_code">Postal code</Label>
                                <Input id="postal_code" v-model="profileForm.postal_code" />
                                <InputError class="mt-2" :message="profileForm.errors.postal_code" />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="country">Country</Label>
                            <Input id="country" v-model="profileForm.country" />
                            <InputError class="mt-2" :message="profileForm.errors.country" />
                        </div>

                        <div class="flex items-center gap-2">
                            <Checkbox id="accepts_marketing" v-model:checked="profileForm.accepts_marketing" />
                            <Label for="accepts_marketing">I agree to receive marketing emails</Label>
                        </div>
                        <InputError class="mt-2" :message="profileForm.errors.accepts_marketing" />

                        <div class="flex items-center gap-4">
                            <Button :disabled="profileForm.processing">Save</Button>
                            <Transition
                                enter-active-class="transition ease-in-out"
                                enter-from-class="opacity-0"
                                leave-active-class="transition ease-in-out"
                                leave-to-class="opacity-0"
                            >
                                <p v-show="profileForm.recentlySuccessful" class="text-sm text-zinc-600">Saved.</p>
                            </Transition>
                        </div>
                    </form>
                </div>

                <div class="flex flex-col space-y-6">
                    <HeadingSmall title="Email address" description="Manage your email change process." />

                    <div class="space-y-4">
                        <p class="text-sm text-muted-foreground">
                            Current email: <span class="font-medium text-foreground">{{ user.email }}</span>
                        </p>
                        <div v-if="mustVerifyEmail && !user.email_verified_at" class="text-sm text-muted-foreground">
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
                        <div v-if="props.status === 'email-updated'" class="text-sm font-medium text-green-600">
                            Your email address has been updated.
                        </div>
                        <div v-if="props.status === 'email-unchanged'" class="text-sm font-medium text-zinc-600">Your email remains the same.</div>
                        <div v-if="props.status === 'no-pending-email'" class="text-sm font-medium text-zinc-600">No pending email on file.</div>

                        <div class="rounded-md border border-zinc-200 p-4 dark:border-zinc-800">
                            <form @submit.prevent="requestEmailChange" class="space-y-3">
                                <Label for="new_email">Add a new email address</Label>
                                <Input
                                    id="new_email"
                                    type="email"
                                    v-model="emailForm.email"
                                    placeholder="new-email@example.com"
                                    autocomplete="email"
                                />
                                <InputError :message="emailForm.errors.email" />
                                <div class="flex items-center gap-3">
                                    <Button :disabled="emailForm.processing">Send verification link</Button>
                                    <span v-if="user.pending_email && !user.pending_email_verified_at" class="text-sm text-muted-foreground"
                                        >Pending: {{ user.pending_email }} (awaiting verification)</span
                                    >
                                    <span v-else-if="user.pending_email && user.pending_email_verified_at" class="text-sm text-green-600"
                                        >Pending: {{ user.pending_email }} (verified)</span
                                    >
                                </div>
                            </form>
                        </div>

                        <div v-if="user.pending_email && user.pending_email_verified_at" class="pt-2">
                            <form @submit.prevent="promotePendingEmail">
                                <Button variant="secondary" :disabled="promoteForm.processing">Make {{ user.pending_email }} my primary email</Button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- API Tokens (conditional) -->
                <div v-if="canViewTokens || canCreateTokens" class="flex flex-col space-y-6">
                    <HeadingSmall title="API tokens" description="Create and manage personal access tokens for API usage." />
                    <div class="rounded-md border border-zinc-200 p-4 dark:border-zinc-800 space-y-4">
                        <div v-if="canCreateTokens" class="space-y-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <Input v-model="newTokenName" placeholder="Token name (e.g. CLI, Integration)" class="w-64" />
                                <Input type="date" v-model="expiresAt" class="w-48" placeholder="Expires at (optional)" />
                                <Button @click="createToken" :disabled="!newTokenName">Create token</Button>
                            </div>
                            <div class="flex flex-wrap gap-3 text-sm">
                                <span class="text-zinc-600 dark:text-zinc-400">Select abilities:</span>
                                <label v-for="s in availableScopes" :key="s" class="inline-flex items-center gap-2">
                                    <input type="checkbox" class="checkbox checkbox-sm" :value="s" v-model="selectedAbilities" />
                                    <span>{{ s }}</span>
                                </label>
                            </div>
                            <div v-if="createdPlainTextToken" class="text-sm text-amber-700 dark:text-amber-300">
                                Copy this token now; you won't be able to see it again:
                                <code class="ml-2 rounded bg-amber-50 dark:bg-amber-900/30 px-2 py-1">{{ createdPlainTextToken }}</code>
                            </div>
                        </div>
                        <div>
                            <table class="min-w-full text-left">
                                <thead>
                                    <tr class="border-b">
                                        <th class="py-2 pr-4">Name</th>
                                        <th class="py-2 pr-4">Abilities</th>
                                        <th class="py-2 pr-4">Expires</th>
                                        <th class="py-2 pr-4">Created</th>
                                        <th class="py-2 pr-4">Last used</th>
                                        <th class="py-2 pr-4" v-if="canDeleteTokens">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="t in tokens" :key="t.id" class="border-b">
                                        <td class="py-2 pr-4">{{ t.name }}</td>
                                        <td class="py-2 pr-4"><span class="inline-flex flex-wrap gap-1"><span v-for="a in (t.abilities || [])" :key="a" class="rounded bg-zinc-100 dark:bg-zinc-800 px-2 py-0.5 text-xs">{{ a }}</span></span></td>
                                        <td class="py-2 pr-4">{{ t.expires_at || '-' }}</td>
                                        <td class="py-2 pr-4">{{ t.created_at || '-' }}</td>
                                        <td class="py-2 pr-4">{{ t.last_used_at || '-' }}</td>
                                        <td class="py-2 pr-4" v-if="canDeleteTokens">
                                            <Button variant="destructive" size="sm" @click="deleteToken(t.id)">Delete</Button>
                                        </td>
                                    </tr>
                                    <tr v-if="tokens.length === 0">
                                        <td :colspan="canDeleteTokens ? 6 : 5" class="py-3 text-sm text-muted-foreground">No tokens yet</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Two-Factor Authentication -->
                <div class="flex flex-col space-y-4">
                    <HeadingSmall title="Two-factor authentication" description="Add an extra layer of security to your account." />
                    <div class="rounded-md border border-zinc-200 p-4 dark:border-zinc-800">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <p class="text-sm text-muted-foreground">
                                    Status:
                                    <span class="ml-1 font-medium" :class="user.two_factor_enabled ? 'text-emerald-600' : 'text-zinc-600'">
                                        {{ user.two_factor_enabled ? 'Enabled' : 'Disabled' }}
                                    </span>
                                </p>
                                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                                    Use a code from an authenticator app when signing in. You can manage setup, disable, or view recovery codes.
                                </p>
                            </div>
                            <div class="shrink-0">
                                <Link
                                    :href="route('two-factor.edit')"
                                    class="inline-flex items-center justify-center rounded-md bg-emerald-700 hover:bg-emerald-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-emerald-700 hover:bg-emerald-600"
                                >
                                    Manage 2FA
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <DeleteUser />
            </div>
        </div>
    </PageLayout>
</template>
