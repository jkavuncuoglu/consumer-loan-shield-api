<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';
import { Pencil, Trash2 } from 'lucide-vue-next';

interface UserItem {
    id: number;
    name: string;
    email: string;
    roles: string[];
    created_at?: string;
}

const props = defineProps<{ title?: string; users: { data: UserItem[]; links: any[]; meta?: any }; roles: string[]; filters: { search?: string } }>();

const search = ref(props.filters?.search || '');
watch(search, (v) => {
    router.get(route('admin.settings.users.index'), { search: v }, { preserveState: true, replace: true });
});

const page = usePage();

const changeRole = (userId: number, role: string) => {
    const form = useForm({ role });
    form.patch(route('admin.settings.users.updateRole', { user: userId }), { preserveScroll: true });
};
</script>

<template>
    <AdminLayout :title="title || 'Manage Users'">
        <Head title="Manage Users" />
        <section class="space-y-6 p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <h1 class="text-2xl font-semibold">Manage Users</h1>
                <input v-model="search" type="search" placeholder="Search users..." class="input input-bordered w-full sm:w-64" />
                <Link
                    href="/admin/settings/users/create"
                    class="shadow btn btn-sm bg-emerald-700 text-white"
                    >Create User</Link>

            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-left">
                    <thead>
                        <tr class="border-b">
                            <th class="py-2 pr-4">Name</th>
                            <th class="py-2 pr-4">Email</th>
                            <th class="py-2 pr-4">Role</th>
                            <th class="py-2 pr-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="u in users.data" :key="u.id" class="border-b hover:bg-muted/40">
                            <td class="py-2 pr-4 capitalize">{{ u.name }}</td>
                            <td class="py-2 pr-4">{{ u.email }}</td>
                            <td class="py-2 pr-4 capitalize">
                                <select
                                    class="select select-bordered select-sm"
                                    :value="u.roles[0] || ''"
                                    @change="(e: any) => changeRole(u.id, e.target.value)"
                                >
                                    <option value="">None</option>
                                    <option v-for="r in roles" :key="r" :value="r" class="capitalize">{{ capitalize(r) }}</option>
                                </select>
                            </td>
                            <td class="py-2 pr-4 flex gap-2">
                                <Link :href="route('admin.settings.users.edit', { user: u.id })" class="btn btn-ghost btn-sm border border-zinc-200" aria-label="Edit user" title="Edit"
                                      v-if="page.props.auth.roles.includes('superadmin') || !u.roles.includes('superadmin') || u.id === page.props.auth.user.id"
                                >
                                    <Pencil class="h-4 w-4" />
                                </Link>
                                <Link
                                    v-if="!u.roles.includes('superadmin') && u.id !== page.props.auth.user.id"
                                    :href="route('admin.settings.users.destroy', { user: u.id })"
                                    method="delete"
                                    as="button"
                                    class="btn btn-error btn-sm text-white bg-red-600"
                                    preserve-scroll
                                    aria-label="Delete user"
                                    title="Delete"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="flex items-center gap-2">
                <Link
                    v-for="link in (users as any).links"
                    :key="link.url || link.label"
                    :href="link.url || '#'"
                    :class="['btn btn-sm', link.active ? 'bg-emerald-700 text-white' : 'text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800']"
                >
                    <span v-html="link.label" />
                </Link>
            </div>
        </section>
    </AdminLayout>
</template>
