<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

interface RoleItem {
    id: number;
    name: string;
    permissions: string[];
}

const props = defineProps<{ title?: string; roles?: RoleItem[]; permissions?: string[]; success?: string }>();

const selectedRoleId = ref<number | null>(props.roles?.[0]?.id ?? null);
const selectedRole = computed(() => props.roles?.find((r) => r.id === selectedRoleId.value) || null);

// Create role form
const createForm = useForm({ name: '' });
const createRole = () => {
    if (!createForm.name?.trim()) return;
    createForm.post(route('admin.settings.users.roles-permissions.role.store'), {
        preserveScroll: true,
        onSuccess: () => {
            createForm.reset();
        },
    });
};

// Rename role form
const renameForm = useForm({ name: selectedRole.value?.name || '' });
watch(selectedRole, (r) => {
    renameForm.name = r?.name || '';
});
const renameRole = () => {
    if (!selectedRole.value) return;
    renameForm.patch(route('admin.settings.users.roles-permissions.role.update', { role: selectedRole.value.id }), {
        preserveScroll: true,
    });
};

// Delete role
const deleteForm = useForm({});
const deleteRole = () => {
    if (!selectedRole.value) return;
    if (!confirm(`Delete role "${selectedRole.value.name}"?`)) return;
    deleteForm.delete(route('admin.settings.users.roles-permissions.role.destroy', { role: selectedRole.value.id }), {
        preserveScroll: true,
        onSuccess: () => {
            // try to select first role after deletion
            selectedRoleId.value = props.roles?.[0]?.id ?? null;
        },
    });
};

// Permissions sync form
const permForm = useForm<{ permissions: string[] }>({ permissions: selectedRole.value?.permissions || [] });
watch(selectedRole, (r) => {
    permForm.permissions = r?.permissions ? [...r.permissions] : [];
});
const togglePermission = (perm: string) => {
    const i = permForm.permissions.indexOf(perm);
    if (i >= 0) permForm.permissions.splice(i, 1);
    else permForm.permissions.push(perm);
};
const savePermissions = () => {
    if (!selectedRole.value) return;
    permForm.post(route('admin.settings.users.roles-permissions.role.permissions.sync', { role: selectedRole.value.id }), {
        preserveScroll: true,
    });
};
</script>

<template>
    <AdminLayout :title="title || 'Roles & Permissions'">
        <Head :title="title || 'Roles & Permissions'" />

        <section class="space-y-6 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-semibold">Roles & Permissions</h1>
                <div class="flex gap-3">
                    <Link :href="route('admin.settings.users.index')" class="btn btn-outline btn-sm">Manage Users</Link>
                    <Link :href="route('admin.settings.site.index')" class="btn btn-outline btn-sm">Site Settings</Link>
                    <Link :href="route('admin.settings.security.captcha.index')" class="btn btn-outline btn-sm">Security</Link>
                </div>
            </div>

            <div v-if="success" class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-green-800">
                {{ success }}
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Roles list and create -->
                <div class="space-y-4 rounded-md border p-4">
                    <div class="font-semibold">Roles</div>
                    <ul class="max-h-80 space-y-1 overflow-auto">
                        <li v-for="r in roles" :key="r.id">
                            <button
                                type="button"
                                class="w-full rounded px-2 py-1 text-left hover:bg-muted"
                                :class="selectedRoleId === r.id ? 'bg-muted font-medium' : ''"
                                @click="selectedRoleId = r.id"
                            >
                                {{ r.name }}
                            </button>
                        </li>
                    </ul>

                    <form @submit.prevent="createRole" class="flex items-center gap-2">
                        <input v-model="createForm.name" class="input input-bordered input-sm w-full" placeholder="New role name" />
                        <button class="btn btn-primary btn-sm" :disabled="createForm.processing">Add</button>
                    </form>
                </div>

                <!-- Permissions for selected role -->
                <div class="space-y-4 rounded-md border p-4 lg:col-span-2" v-if="selectedRole">
                    <div class="flex items-center justify-between">
                        <div class="font-semibold">Manage role: {{ selectedRole.name }}</div>
                        <div class="flex gap-2">
                            <form @submit.prevent="renameRole" class="flex items-center gap-2">
                                <input v-model="renameForm.name" class="input input-bordered input-sm" />
                                <button class="btn btn-sm" :disabled="renameForm.processing">Rename</button>
                            </form>
                            <button class="btn btn-outline btn-sm" :disabled="deleteForm.processing" @click="deleteRole">Delete</button>
                        </div>
                    </div>

                    <div class="grid max-h-[420px] gap-2 overflow-auto sm:grid-cols-2 md:grid-cols-3">
                        <label v-for="p in permissions" :key="p" class="flex items-center gap-2 rounded p-2 hover:bg-muted/50">
                            <input
                                type="checkbox"
                                class="checkbox checkbox-sm"
                                :checked="permForm.permissions.includes(p)"
                                @change="() => togglePermission(p)"
                            />
                            <span class="text-sm">{{ p }}</span>
                        </label>
                    </div>
                    <div>
                        <button class="btn btn-primary btn-sm" :disabled="permForm.processing" @click="savePermissions">Save permissions</button>
                    </div>
                </div>

                <div v-else class="rounded-md border p-4 text-sm text-gray-600 lg:col-span-2">Select a role to manage its permissions.</div>
            </div>
        </section>
    </AdminLayout>
</template>
