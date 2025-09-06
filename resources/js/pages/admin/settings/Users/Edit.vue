<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import axios, { initCsrfProtection } from '@/http';
import { Input } from '@/components/ui/input';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import EmailRegistration from '@/pages/admin/settings/Users/components/EmailRegistration.vue';
import ProfileInfoForm from '@/pages/admin/settings/Users/components/ProfileInfoForm.vue';
import ApiTokensSection from '@/pages/admin/settings/Users/components/ApiTokensSection.vue';
import DeleteUser from '@/pages/admin/settings/Users/components/DeleteUser.vue';
import RoleTwoFactorControls from '@/pages/admin/settings/Users/components/RoleTwoFactorControls.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';

interface UserDto {
    id: number;
    first_name: string;
    last_name: string;
    username: string;
    email: string;
    phone?: string | null;
    email_verified_at?: string | null;
    archived_at?: string | null;
    // Optional profile fields to align with Create.vue
    date_of_birth?: string | null;
    gender?: string | null;
    address_line1?: string | null;
    address_line2?: string | null;
    city?: string | null;
    state?: string | null;
    postal_code?: string | null;
    country?: string | null;
}

const props = defineProps<{ title?: string; user: UserDto; roles: string[] }>();

const form = useForm({
    first_name: props.user.first_name || '',
    last_name: props.user.last_name || '',
    email: props.user.email || '',
    phone: props.user.phone || '',
    date_of_birth: props.user.date_of_birth || '',
    gender: props.user.gender || 'prefer_not_to_say',
    address_line1: props.user.address_line1 || '',
    address_line2: props.user.address_line2 || '',
    city: props.user.city || '',
    state: props.user.state || '',
    postal_code: props.user.postal_code || '',
    country: props.user.country || '',
    role: (props as any).user?.roles?.[0]?.id || '',
});

const genders = [
    { value: 'male', label: 'Male' },
    { value: 'female', label: 'Female' },
    { value: 'non_binary', label: 'Non-binary' },
    { value: 'other', label: 'Other' },
    { value: 'prefer_not_to_say', label: 'Prefer not to say' },
];

function submitProfile() {
    form.patch(route('admin.settings.users.update', { user: props.user.id }), { preserveScroll: true });
}

async function disable2fa() {
    if (!confirm('Disable two-factor authentication for this user?')) return;
    await initCsrfProtection();
    await axios.post(route('admin.settings.users.disable2fa', { user: props.user.id }));
    alert('Two-factor disabled');
}

function softDelete() {
    if (!confirm('Soft-delete this user account?')) return;
    // Inertia Link with method=delete is usually preferred; keep axios for simplicity
    axios.delete(route('admin.settings.users.destroy', { user: props.user.id })).then(() => {
        window.location.reload();
    });
}

function restore() {
    axios.patch(route('admin.settings.users.restore', { user: props.user.id }))
        .then(() => window.location.reload())
        .catch((error) => {
            if (error.response?.status === 409) {
                alert('This user has been deleted by another user. Please restore their account first.');
            } else {
                alert('Failed to restore user. Please try again.');
            }
        });
}

function forceDelete() {
    if (!confirm('This will permanently delete the user and cannot be undone. Continue?')) return;
    axios.delete(route('admin.settings.users.forceDestroy', { user: props.user.id })).then(() => {
        window.location.href = route('admin.settings.users.index');
    });
}
</script>

<template>
    <AdminLayout :title="props.title || 'Edit User'">
        <Head title="Edit User" />
        <section class="max-w-5xl space-y-8 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-semibold">Edit User #{{ props.user.id }}</h1>
                <div class="flex gap-2">
                    <Link :href="route('admin.settings.users.index')" class="btn btn-ghost">Back</Link>
                    <Link :href="route('admin.settings.users.create')" class="btn btn-primary">Create User</Link>
                </div>
            </div>

            <!-- Profile -->
            <div class="rounded-lg border p-4">
                <ProfileInfoForm :form="form" :genders="genders" :onSubmit="submitProfile" :showEmail="true" />

                <!-- Role and 2FA controls -->
                <div class="mt-6">
                    <RoleTwoFactorControls
                        :roles="props.roles"
                        :roleId="form.role"
                        @update:roleId="(val) => (form.role = val as any)"
                        @disable2fa="disable2fa"
                    />
                </div>
            </div>

            <!-- Email address -->
            <EmailRegistration :user="props.user" :mustVerifyEmail="false" />

            <!-- API Tokens -->
            <ApiTokensSection />

            <!-- Danger Zone -->
            <DeleteUser
                :isUserEdit="true"
                :isSoftDeleted="!!props.user.deleted_at"
                @delete="softDelete"
                @permanent-delete="forceDelete"
                @restore="restore"
            />
        </section>
    </AdminLayout>
</template>

<style scoped></style>
