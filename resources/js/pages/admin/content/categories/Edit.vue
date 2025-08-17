<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

type Cat = { id: number; name: string; parent_id: number | null };

const props = defineProps<{
    category: any | null;
    categories: Cat[];
}>();

// Build hierarchical options (excluding the current category and its descendants when editing)
function buildHierarchicalOptions(items: Cat[], excludeId?: number): { id: number; label: string }[] {
    // Build children map
    const children = new Map<number | null, Cat[]>();
    for (const it of items) {
        const key = (it.parent_id ?? null) as number | null;
        if (!children.has(key)) children.set(key, []);
        children.get(key)!.push(it);
    }
    // Sort each group by name
    for (const arr of children.values()) {
        arr.sort((a, b) => a.name.localeCompare(b.name));
    }

    // If excluding, collect descendants of excludeId
    const excluded = new Set<number>();
    if (excludeId) {
        const stack: number[] = [excludeId];
        while (stack.length) {
            const id = stack.pop()!;
            excluded.add(id);
            const kids = children.get(id) || [];
            for (const k of kids) stack.push(k.id);
        }
    }

    // DFS to flatten with indentation
    const out: { id: number; label: string }[] = [];
    const dfs = (parent: number | null, depth: number) => {
        const list = children.get(parent) || [];
        for (const c of list) {
            if (excluded.has(c.id)) continue;
            const prefix = depth > 0 ? '— '.repeat(depth) : '';
            out.push({ id: c.id, label: `${prefix}${c.name}` });
            dfs(c.id, depth + 1);
        }
    };
    dfs(null, 0);
    return out;
}

const parentOptions = computed(() =>
    buildHierarchicalOptions(props.categories || [], props.category?.id ?? undefined),
);

const form = useForm({
    name: props.category?.name ?? '',
    slug: props.category?.slug ?? '',
    parent_id: props.category?.parent_id ?? null,
    description: props.category?.description ?? '',
    meta_title: props.category?.meta_title ?? '',
    meta_description: props.category?.meta_description ?? '',
    meta_keywords: props.category?.meta_keywords ?? '',
    canonical_url: props.category?.canonical_url ?? '',
});
</script>

<template>
    <AdminLayout title="Edit Category">
        <div class="space-y-4 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">{{ props.category ? 'Edit Category' : 'New Category' }}</h1>
                <Link :href="route('admin.content.categories.index')" class="text-sm underline">Back</Link>
            </div>

            <form
                class="grid gap-3"
                @submit.prevent="
                    props.category
                        ? form.put(route('admin.content.categories.update', props.category.id))
                        : form.post(route('admin.content.categories.store'))
                "
            >
                <input v-model="form.name" type="text" placeholder="Name" class="rounded border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:ring-2 focus:ring-zinc-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:ring-zinc-400" />
                <input v-model="form.slug" type="text" placeholder="Slug (optional)" class="rounded border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:ring-2 focus:ring-zinc-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:ring-zinc-400" />

                <!-- Parent selector -->
                <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Parent Category</label>
                    <select
                        v-model="form.parent_id"
                        class="rounded border border-zinc-300 bg-white p-2 text-zinc-900 focus:border-zinc-400 focus:ring-2 focus:ring-zinc-500/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                    >
                        <option :value="null">Root (no parent)</option>
                        <option
                            v-for="opt in parentOptions"
                            :key="opt.id"
                            :value="opt.id"
                        >
                            {{ opt.label }}
                        </option>
                    </select>
                </div>

                <textarea v-model="form.description" placeholder="Description" class="rounded border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:ring-2 focus:ring-zinc-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:ring-zinc-400"></textarea>
                <input v-model="form.meta_title" type="text" placeholder="Meta title" class="rounded border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:ring-2 focus:ring-zinc-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:ring-zinc-400" />
                <textarea v-model="form.meta_description" placeholder="Meta description" class="rounded border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:ring-2 focus:ring-zinc-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:ring-zinc-400"></textarea>
                <input v-model="form.meta_keywords" type="text" placeholder="Meta keywords" class="rounded border border-zinc-300 bg-white p-2 text-zinc-900 placeholder:text-zinc-400 focus:ring-2 focus:ring-zinc-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:ring-zinc-400" />
                <input v-model="form.canonical_url" type="text" placeholder="Canonical URL" class="rounded border border-zinc-300 bg-white p-2 text-zinc-900 focus:ring-2 focus:ring-zinc-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:ring-zinc-400" />
                <button type="submit" class="w-fit rounded bg-primary px-3 py-2 text-white">Save</button>
            </form>
        </div>
    </AdminLayout>
</template>
