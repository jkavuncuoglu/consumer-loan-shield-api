<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import axios, { initCsrfProtection } from '@/http';
import { onMounted, ref } from 'vue';
import CreateTokenModal from '@/components/CreateTokenModal.vue';

interface UserDto {
    id: number;
    first_name: string;
    last_name: string;
    username: string;
    email: string;
    phone?: string | null;
    email_verified_at?: string | null;
    archived_at?: string | null;
}

const props = defineProps<{ title?: string; user: UserDto; roles: string[] }>();

const form = useForm({
    first_name: props.user.first_name || '',
    last_name: props.user.last_name || '',
    username: props.user.username || '',
    email: props.user.email || '',
    phone: props.user.phone || '',
    verify_now: false,
});

const roleForm = useForm<{ role: string }>({ role: '' });

// API Tokens state
const tokens = ref<{ id: number; name: string; abilities?: string[]; expires_at?: string | null; created_at?: string; last_used_at?: string | null }[]>([]);
const newTokenModal = ref(false);
const lastCreatedToken = ref<string | null>(null);
const editingTokenId = ref<number | null>(null);
const editingTokenName = ref('');

async function loadTokens() {
    const { data } = await axios.get(route('admin.settings.users.tokens.index', { user: props.user.id }));
    tokens.value = data?.data || [];
}

onMounted(() => {
    loadTokens().catch(() => {});
});

function submitProfile() {
    form.patch(route('admin.settings.users.update', { user: props.user.id }), { preserveScroll: true });
}

function changeRole(e: Event) {
    const value = (e.target as HTMLSelectElement).value;
    roleForm.role = value;
    roleForm.patch(route('admin.settings.users.updateRole', { user: props.user.id }), { preserveScroll: true });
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
    axios.patch(route('admin.settings.users.restore', { user: props.user.id })).then(() => window.location.reload());
}

function forceDelete() {
    if (!confirm('This will permanently delete the user and cannot be undone. Continue?')) return;
    axios.delete(route('admin.settings.users.forceDestroy', { user: props.user.id })).then(() => {
        window.location.href = route('admin.settings.users.index');
    });
}

async function deleteToken(id: number) {
    if (!confirm('Revoke this token?')) return;
    await initCsrfProtection();
    await axios.delete(route('admin.settings.users.tokens.destroy', { user: props.user.id, tokenId: id }));
    await loadTokens();
}

function beginEditToken(t: { id: number; name: string }) {
    editingTokenId.value = t.id;
    editingTokenName.value = t.name;
}

async function saveTokenEdit() {
    if (!editingTokenId.value) return;
    await initCsrfProtection();
    await axios.patch(route('admin.settings.users.tokens.update', { user: props.user.id, tokenId: editingTokenId.value }), { name: editingTokenName.value });
    editingTokenId.value = null;
    editingTokenName.value = '';
    await loadTokens();
}
</script>

<template>
    <AdminLayout :title="props.title || 'Edit User'">
        <Head title="Edit User" />

        <section class="p-6 space-y-8 max-w-5xl">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-semibold">Edit User #{{ props.user.id }}</h1>
                <div class="flex gap-2">
                    <Link :href="route('admin.settings.users.index')" class="btn btn-ghost">Back</Link>
                    <Link :href="route('admin.settings.users.create')" class="btn btn-primary">Create User</Link>
                </div>
            </div>

            <!-- Profile -->
            <div class="rounded-lg border p-4">
                <h2 class="mb-3 text-lg font-semibold">Profile</h2>
                <form class="space-y-4" @submit.prevent="submitProfile">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="label">First Name</label>
                            <input v-model="form.first_name" type="text" class="input input-bordered w-full" />
                            <div v-if="form.errors.first_name" class="text-red-600 text-sm">{{ form.errors.first_name }}</div>
                        </div>
                        <div>
                            <label class="label">Last Name</label>
                            <input v-model="form.last_name" type="text" class="input input-bordered w-full" />
                            <div v-if="form.errors.last_name" class="text-red-600 text-sm">{{ form.errors.last_name }}</div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="label">Username</label>
                            <input v-model="form.username" type="text" class="input input-bordered w-full" />
                            <div v-if="form.errors.username" class="text-red-600 text-sm">{{ form.errors.username }}</div>
                        </div>
                        <div>
                            <label class="label">Phone</label>
                            <input v-model="form.phone" type="text" class="input input-bordered w-full" />
                            <div v-if="form.errors.phone" class="text-red-600 text-sm">{{ form.errors.phone }}</div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="label">Email</label>
                            <input v-model="form.email" type="email" class="input input-bordered w-full" />
                            <div v-if="form.errors.email" class="text-red-600 text-sm">{{ form.errors.email }}</div>
                        </div>
                        <div class="flex items-center gap-2 mt-7">
                            <input id="verify_now" v-model="form.verify_now" type="checkbox" class="checkbox checkbox-sm" />
                            <label for="verify_now" class="label">Mark email as verified now</label>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="label">Role</label>
                            <select class="select select-bordered w-full" @change="changeRole">
                                <option value="">None</option>
                                <option v-for="r in props.roles" :key="r" :value="r">{{ r }}</option>
                            </select>
                        </div>
                        <div class="flex items-center gap-3 mt-7">
                            <button type="submit" class="btn btn-primary" :disabled="form.processing">
                                <span v-if="form.processing">Saving...</span>
                                <span v-else>Save</span>
                            </button>
                            <button type="button" class="btn" @click="disable2fa">Disable 2FA</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- API Tokens -->
            <div class="rounded-lg border p-4">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-lg font-semibold">API Tokens</h2>
                    <button class="btn btn-primary" @click="newTokenModal = true">Create Token</button>
                </div>
                <div v-if="lastCreatedToken" class="alert alert-success text-sm">
                    <strong>Copy this token now:</strong> {{ lastCreatedToken }}
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left">
                        <thead>
                        <tr class="border-b">
                            <th class="py-2 pr-4">Name</th>
                            <th class="py-2 pr-4">Last Used</th>
                            <th class="py-2 pr-4">Created</th>
                            <th class="py-2 pr-4">Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr v-for="t in tokens" :key="t.id" class="border-b hover:bg-muted/40">
                            <td class="py-2 pr-4">
                                <div v-if="editingTokenId === t.id" class="flex items-center gap-2">
                                    <input v-model="editingTokenName" class="input input-bordered input-sm" />
                                    <button class="btn btn-sm btn-primary" @click="saveTokenEdit">Save</button>
                                    <button class="btn btn-sm" @click="editingTokenId = null">Cancel</button>
                                </div>
                                <div v-else class="flex items-center gap-2">
                                    <span>{{ t.name }}</span>
                                </div>
                            </td>
                            <td class="py-2 pr-4">{{ t.last_used_at || '-' }}</td>
                            <td class="py-2 pr-4">{{ t.created_at || '-' }}</td>
                            <td class="py-2 pr-4 flex gap-2">
                                <button class="btn btn-sm" @click="beginEditToken(t)">Rename</button>
                                <button class="btn btn-sm btn-error text-white" @click="deleteToken(t.id)">Delete</button>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>

                <CreateTokenModal
                    v-model:open="newTokenModal"
                    :endpoint="route('admin.settings.users.tokens.store', { user: props.user.id })"
                    @created="(e: any) => { lastCreatedToken = e.plainTextToken || e.plain_text_token || ''; loadTokens(); }"
                />
            </div>

            <!-- Danger Zone -->
            <div class="rounded-lg border border-red-300 p-4">
                <h2 class="mb-3 text-lg font-semibold text-red-700">Danger Zone</h2>
                <div class="flex flex-wrap items-center gap-3">
                    <button v-if="!props.user.archived_at" class="btn" @click="softDelete">Soft Delete</button>
                    <button v-else class="btn" @click="restore">Restore</button>
                    <button class="btn btn-error text-white" @click="forceDelete">Permanently Delete</button>
                </div>
            </div>
        </section>
    </AdminLayout>
</template>

<style scoped></style>
