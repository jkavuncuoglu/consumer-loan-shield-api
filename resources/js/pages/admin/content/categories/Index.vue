<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { computed, defineComponent, h, PropType } from 'vue';

interface Category {
    id: number;
    name: string;
    slug: string;
    parent_id: number | null;
    children?: Category[];
}

const props = defineProps<{ categories: Category[] }>();

const buildTree = (items: Category[]) => {
    const map = new Map<number, Category>();
    const roots: Category[] = [];
    items.forEach((i) => {
        map.set(i.id, { ...i, children: [] });
    });
    map.forEach((node) => {
        if (node.parent_id && map.has(node.parent_id)) {
            map.get(node.parent_id)!.children!.push(node);
        } else {
            roots.push(node);
        }
    });
    const sortRec = (nodes: Category[]) => {
        nodes.sort((a, b) => a.name.localeCompare(b.name));
        nodes.forEach((n) => sortRec(n.children || []));
    };
    sortRec(roots);
    return roots;
};

const tree = computed(() => buildTree(props.categories));

let draggedId: number | null = null;

function onDragStart(id: number, e: DragEvent) {
    draggedId = id;
    e.dataTransfer?.setData('text/plain', String(id));
}

function allowDrop(e: DragEvent) {
    e.preventDefault();
}

function onDropOn(targetId: number | null) {
    if (!draggedId || draggedId === targetId) return;
    router.post(
        route('admin.content.categories.move'),
        { id: draggedId, new_parent_id: targetId },
        { preserveScroll: true }
    );
    draggedId = null;
}

function onDragEnd() {
    draggedId = null;
}

function onDelete(id: number) {
    if (confirm('Delete this category?')) {
        router.delete(route('admin.content.categories.destroy', id), { preserveScroll: true });
    }
}

const CategoryItem = defineComponent({
    name: 'CategoryItem',
    props: {
        node: { type: Object as PropType<Category>, required: true },
    },
    setup(props) {
        const card = () =>
            h(
                'div',
                {
                    class:
                        'flex items-center justify-between rounded border border-zinc-200 bg-zinc-50 p-4 transition-colors ' +
                        'hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-900 dark:hover:bg-zinc-800',
                    draggable: true,
                    onDragstart: (e: DragEvent) => onDragStart(props.node.id, e),
                    onDragend: onDragEnd,
                    onDragover: allowDrop,
                    onDrop: () => onDropOn(props.node.id),
                },
                [
                    h('div', {}, [
                        h('div', { class: 'font-medium text-zinc-900 dark:text-zinc-100' }, props.node.name),
                        h('div', { class: 'text-xs text-muted-foreground' }, `Slug: ${props.node.slug}`),
                    ]),
                    h('div', { class: 'flex gap-2' }, [
                        h(
                            Link,
                            {
                                href: route('admin.content.categories.edit', props.node.id),
                                class:
                                    'rounded border border-zinc-200 px-2 py-1 text-zinc-700 hover:bg-zinc-100 ' +
                                    'dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800',
                            },
                            { default: () => 'Edit' }
                        ),
                        h(
                            'button',
                            {
                                class:
                                    'rounded border border-red-200 px-2 py-1 text-red-600 hover:bg-red-50 ' +
                                    'dark:border-red-800 dark:text-red-400 dark:hover:bg-red-900/20',
                                onClick: () => onDelete(props.node.id),
                                type: 'button',
                            },
                            'Delete'
                        ),
                    ]),
                ]
            );

        const children = () =>
            h(
                'div',
                {
                    class: 'ml-6 space-y-2',
                    onDragover: allowDrop,
                    onDrop: () => onDropOn(props.node.id),
                },
                (props.node.children || []).map((child) => h(CategoryItem, { node: child, key: child.id }))
            );

        return () =>
            h('div', { class: 'space-y-2' }, [
                card(),
                (props.node.children && props.node.children.length) ? children() : null,
            ]);
    },
});
</script>

<template>
    <AdminLayout title="Categories">
        <div class="space-y-4 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold text-zinc-900 dark:text-zinc-100">Categories</h1>
                <Link
                    :href="route('admin.content.categories.create')"
                    class="rounded bg-primary px-3 py-2 text-white hover:opacity-90"
                >
                    New Category
                </Link>
            </div>

            <div
                class="rounded border border-dashed border-zinc-300 p-3 text-xs text-muted-foreground dark:border-zinc-700"
                @dragover.prevent="allowDrop"
                @drop.prevent="onDropOn(null)"
            >
                Drop here to move a category to the top level
            </div>

            <div class="space-y-2">
                <CategoryItem v-for="node in tree" :key="node.id" :node="node" />
            </div>
        </div>
    </AdminLayout>
</template>
