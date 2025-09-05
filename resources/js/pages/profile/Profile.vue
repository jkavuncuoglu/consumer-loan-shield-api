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
import CreateTokenModal from '@/components/CreateTokenModal.vue';
import axios, { initCsrfProtection } from '@/http';
import { computed, onMounted, ref } from 'vue';
function fmtDate(val?: string | null): string {
    if (!val) return '-';
    const d = new Date(val);
    if (isNaN(d.getTime())) return String(val);
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    const yyyy = String(d.getFullYear());
    const hh = String(d.getHours()).padStart(2, '0');
    const min = String(d.getMinutes()).padStart(2, '0');
    return `${mm}/${dd}/${yyyy} ${hh}:${min}`;
}
const auth = page.props.auth as any;
const canViewTokens = computed(() => (auth?.permissions || []).includes('api-tokens.view'));
const canCreateTokens = computed(() => (auth?.permissions || []).includes('api-tokens.create'));
const canDeleteTokens = computed(() => (auth?.permissions || []).includes('api-tokens.delete'));
const tokens = ref<{ id: number; name: string; abilities?: string[]; expires_at?: string | null; created_at?: string; last_used_at?: string }[]>([]);
const confirmingDeleteId = ref<number | null>(null);
const showCreateModal = ref(false);
const tokenCreatedBanner = ref<string | null>(null);
const abilitiesViewer = ref<{ open: boolean; abilities: string[] }>({ open: false, abilities: [] });

// Group abilities for the viewer modal by category prefix before ':'
const groupedAbilities = computed(() => {
    const groups: Record<string, string[]> = {};
    const list = abilitiesViewer.value?.abilities || [];
    for (const ab of list) {
        if (!ab || ab === '*') continue;
        const [cat, perm] = String(ab).split(':');
        const category = cat || 'general';
        const permission = perm || cat || ab;
        if (!groups[category]) groups[category] = [];
        groups[category].push(permission);
    }
    return Object.entries(groups).map(([category, permissions]) => ({ category, permissions }));
});

// Available API scopes (abilities). Fetched from backend; falls back to defaults.
import { reactive } from 'vue';
const availableScopes = reactive<string[]>([
    'cars:read',
    'cars:write',
    'loans:read',
    'loans:write',
    'car-values:read',
    'car-values:write',
    'service-recalls:read',
    'service-recalls:write',
    // Content, Editorial, Media, Social (fallback)
    'content:view',
    'content:create',
    'content:edit',
    'content:delete',
    'content:publish',
    'editorial:approve',
    'editorial:schedule',
    'editorial:manage',
    'media:view',
    'media:upload',
    'media:edit',
    'media:delete',
    'media:manage',
    'social:view',
    'social:publish',
    'social:schedule',
    'social:manage-accounts',
    'social:delete',
]);

const fetchTokens = async () => {
    if (!canViewTokens.value) return;
    const { data } = await axios.get('/api/tokens');
    tokens.value = data?.data || [];
};

const deleteToken = async (id: number) => {
    if (!canDeleteTokens.value) return;
    await initCsrfProtection();
    await axios.delete(`/api/tokens/${id}`);
    await fetchTokens();
    confirmingDeleteId.value = null;
};

const onTokenCreated = async ({ name }: { name: string }) => {
    tokenCreatedBanner.value = `Token "${name}" created. Copy the token now and store it securely.`;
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

        <div class="container mx-auto px-4 py-10 text-zinc-900 dark:text-zinc-100">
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
                <div class="space-y-4 rounded-md border border-zinc-200 p-4 dark:border-zinc-800">
                    <div v-if="canCreateTokens" class="space-y-3">
                        <div
                            v-if="tokenCreatedBanner"
                            class="rounded-md border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-900/20 dark:text-amber-200"
                        >
                            {{ tokenCreatedBanner }}
                        </div>
                        <div class="flex items-center justify-between">
                            <p class="text-sm text-zinc-600 dark:text-zinc-400">Create a new personal access token.</p>
                            <Button size="sm" @click="showCreateModal = true">New token</Button>
                        </div>
                        <CreateTokenModal v-model:open="showCreateModal" :availableAbilities="availableScopes" @created="onTokenCreated" />
                    </div>
                    <div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full table-fixed text-left">
                                <thead>
                                    <tr class="border-b text-zinc-800 dark:text-zinc-200">
                                        <th class="py-2 pr-4">Name</th>
                                        <th class="py-2 pr-4">Expires</th>
                                        <th class="py-2 pr-4">Created</th>
                                        <th class="py-2 pr-4">Last used</th>
                                        <th class="py-2 pr-4">Details</th>
                                        <th class="py-2 pr-4" v-if="canDeleteTokens">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="text-zinc-700 dark:text-zinc-300">
                                    <tr v-for="t in tokens" :key="t.id" class="border-b">
                                        <td class="py-2 pr-4">{{ t.name }}</td>
                                        <td class="py-2 pr-4 whitespace-nowrap">{{ fmtDate(t.expires_at) }}</td>
                                        <td class="py-2 pr-4 whitespace-nowrap">{{ fmtDate(t.created_at) }}</td>
                                        <td class="py-2 pr-4 whitespace-nowrap">{{ fmtDate(t.last_used_at) }}</td>
                                        <td class="py-2 pr-4">
                                            <Button
                                                size="sm"
                                                variant="secondary"
                                                @click="
                                                    abilitiesViewer = {
                                                        open: true,
                                                        abilities: t.abilities && t.abilities.length ? t.abilities : ['*'],
                                                    }
                                                "
                                                >View</Button
                                            >
                                        </td>
                                        <td class="py-2 pr-4" v-if="canDeleteTokens">
                                            <template v-if="confirmingDeleteId === t.id">
                                                <div class="flex items-center gap-2">
                                                    <Button variant="destructive" size="sm" @click="deleteToken(t.id)">Confirm</Button>
                                                    <Button variant="secondary" size="sm" @click="confirmingDeleteId = null">Cancel</Button>
                                                </div>
                                            </template>
                                            <template v-else>
                                                <Button variant="destructive" size="sm" @click="confirmingDeleteId = t.id">Delete</Button>
                                            </template>
                                        </td>
                                    </tr>
                                    <tr v-if="tokens.length === 0">
                                        <td :colspan="canDeleteTokens ? 6 : 5" class="py-3 text-sm text-zinc-600 dark:text-zinc-400">
                                            No tokens yet
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <!-- Simple abilities popup -->
                        <div v-if="abilitiesViewer.open" class="fixed inset-0 z-40 flex items-center justify-center">
                            <div class="absolute inset-0 bg-black/40" @click="abilitiesViewer.open = false" />
                            <div
                                class="relative z-10 w-full max-w-md rounded-lg border border-zinc-200 bg-white p-4 shadow-lg dark:border-zinc-800 dark:bg-zinc-900"
                            >
                                <h3 class="mb-2 text-base font-semibold text-zinc-800 dark:text-zinc-200">Token abilities</h3>
                                <div class="text-sm text-zinc-700 dark:text-zinc-300">
                                    <template v-if="abilitiesViewer.abilities.length === 1 && abilitiesViewer.abilities[0] === '*'">
                                        All abilities (*)
                                    </template>
                                    <div v-else>
                                        <div v-for="(g, idx) in groupedAbilities" :key="g.category" class="mb-2">
                                            <div class="font-mono text-zinc-800 dark:text-zinc-200">[{{ g.category }}]</div>
                                            <div class="mt-1 pl-2">
                                                <div v-for="p in g.permissions" :key="p" class="capitalize">{{ p }}</div>
                                            </div>
                                            <div v-if="idx < groupedAbilities.length - 1" class="my-2 text-zinc-400">------</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-3 text-right">
                                    <Button size="sm" @click="abilitiesViewer.open = false">Close</Button>
                                </div>
                            </div>
                        </div>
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
                                :href="route('profile.two-factor.edit')"
                                class="inline-flex items-center justify-center rounded-md bg-emerald-700 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-emerald-600 hover:bg-emerald-700"
                            >
                                Manage 2FA
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <DeleteUser />
        </div>
    </PageLayout>
</template>
