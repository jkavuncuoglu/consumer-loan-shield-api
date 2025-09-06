<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';

import DeleteUser from '@/pages/admin/settings/Users/components/DeleteUser.vue';
import PageLayout from '@/layouts/PageLayout.vue';
import { type BreadcrumbItem, type User } from '@/types';
import EmailRegistration from '@/pages/admin/settings/Users/components/EmailRegistration.vue';
import ProfileInfoForm from '@/pages/admin/settings/Users/components/ProfileInfoForm.vue';
import TwoFactorPanel from '@/pages/admin/settings/Users/components/TwoFactorPanel.vue';
import ApiTokensSection from '@/pages/admin/settings/Users/components/ApiTokensSection.vue';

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

// email registration logic moved into EmailRegistration component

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

// handlers moved into EmailRegistration component
</script>

<template>
    <PageLayout :breadcrumbs="breadcrumbItems" :headerFixed="true">
        <Head title="Profile" />
        <div class="container mx-auto px-4 py-10 text-zinc-900 dark:text-zinc-100">
            <ProfileInfoForm :form="profileForm" :genders="genders" :onSubmit="submitProfile" />

            <EmailRegistration :user="user" :mustVerifyEmail="props.mustVerifyEmail" :status="props.status" />

            <!-- API Tokens (conditional) -->
            <ApiTokensSection />

            <TwoFactorPanel :enabled="user.two_factor_enabled" :manageHref="route('profile.two-factor.edit')" />

            <DeleteUser />
        </div>
    </PageLayout>
</template>
