<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';

interface SelectOption {
    id: number | string;
    name: string;
}

// v-model support for year, make, model, trim
const props = defineProps<{
    modelValueYear?: number | '';
    modelValueMake?: string;
    modelValueModel?: string;
    modelValueTrim?: string;
}>();

const emit = defineEmits<{
    (e: 'update:modelValueYear', value: number | ''): void;
    (e: 'update:modelValueMake', value: string): void;
    (e: 'update:modelValueModel', value: string): void;
    (e: 'update:modelValueTrim', value: string): void;
}>();

const internalYear = ref<number | ''>(props.modelValueYear ?? '');
const internalMake = ref<string>(props.modelValueMake ?? '');
const internalModel = ref<string>(props.modelValueModel ?? '');
const internalTrim = ref<string>(props.modelValueTrim ?? '');

watch(
    () => props.modelValueYear,
    (v) => (internalYear.value = v ?? ''),
);
watch(
    () => props.modelValueMake,
    (v) => (internalMake.value = v ?? ''),
);
watch(
    () => props.modelValueModel,
    (v) => (internalModel.value = v ?? ''),
);
watch(
    () => props.modelValueTrim,
    (v) => (internalTrim.value = v ?? ''),
);

watch(internalYear, (v) => emit('update:modelValueYear', v));
watch(internalMake, (v) => emit('update:modelValueMake', v));
watch(internalModel, (v) => emit('update:modelValueModel', v));
watch(internalTrim, (v) => emit('update:modelValueTrim', v));

const makes = ref<SelectOption[]>([]);
const models = ref<SelectOption[]>([]);
const trims = ref<SelectOption[]>([]);

async function fetchJSON(url: string): Promise<any[]> {
    try {
        const res = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!res.ok) return [];
        return await res.json();
    } catch {
        return [];
    }
}

async function loadMakes(year?: number) {
    const y = year ? `?year=${encodeURIComponent(String(year))}` : '';
    makes.value = await fetchJSON(`/api/vehicles/makes${y}`);
}
async function loadModels(makeIdOrSlug: string | number, year?: number) {
    if (!makeIdOrSlug) {
        models.value = [];
        return;
    }
    const y = year ? `?year=${encodeURIComponent(String(year))}` : '';
    models.value = await fetchJSON(`/api/vehicles/makes/${encodeURIComponent(String(makeIdOrSlug))}/models${y}`);
}
async function loadTrims(modelIdOrSlug: string | number, year?: number) {
    if (!modelIdOrSlug) {
        trims.value = [];
        return;
    }
    const y = year ? `?year=${encodeURIComponent(String(year))}` : '';
    trims.value = await fetchJSON(`/api/vehicles/models/${encodeURIComponent(String(modelIdOrSlug))}/trims${y}`);
}

const currentYear = new Date().getFullYear();
const years = ref<number[]>(Array.from({ length: 31 }, (_, i) => currentYear - i));

// Initial load: do not load makes until a year is selected, to ensure filtering by year
onMounted(() => {
    if (typeof internalYear.value === 'number') {
        loadMakes(internalYear.value);
    }
});

watch(internalYear, (newYear) => {
    // Reset dependent selections
    internalMake.value = '';
    internalModel.value = '';
    internalTrim.value = '';
    models.value = [];
    trims.value = [];

    if (typeof newYear === 'number') {
        loadMakes(newYear);
    } else {
        makes.value = [];
    }
});

watch(internalMake, (newMake) => {
    internalModel.value = '';
    internalTrim.value = '';
    trims.value = [];
    const y = typeof internalYear.value === 'number' ? internalYear.value : undefined;
    if (newMake && y) loadModels(newMake as any, y);
});

watch(internalModel, (newModel) => {
    internalTrim.value = '';
    const y = typeof internalYear.value === 'number' ? internalYear.value : undefined;
    if (newModel && y) loadTrims(newModel as any, y);
});
</script>

<template>
    <div class="contents">
        <!-- Year first -->
        <label class="block">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Year</span>
            <select
                v-model="internalYear"
                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
            >
                <option value="" disabled>Select year</option>
                <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
            </select>
        </label>

        <!-- Make next; disabled until year chosen -->
        <label class="block">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Car Make</span>
            <select
                v-model="internalMake"
                :disabled="!internalYear"
                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring disabled:cursor-not-allowed disabled:opacity-70 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
            >
                <option value="" disabled>Select make</option>
                <option v-for="m in makes" :key="m.id" :value="m.id">{{ m.name }}</option>
            </select>
        </label>

        <!-- Model next; disabled until make chosen -->
        <label class="block">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Model</span>
            <select
                v-model="internalModel"
                :disabled="!internalMake"
                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring disabled:cursor-not-allowed disabled:opacity-70 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
            >
                <option value="" disabled>Select model</option>
                <option v-for="mdl in models" :key="mdl.id" :value="mdl.id">{{ mdl.name }}</option>
            </select>
        </label>

        <!-- Trim last; disabled until model chosen -->
        <label class="block">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Trim</span>
            <select
                v-model="internalTrim"
                :disabled="!internalModel"
                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring disabled:cursor-not-allowed disabled:opacity-70 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
            >
                <option value="" disabled>Select trim</option>
                <option v-for="t in trims" :key="t.id" :value="t.id">{{ t.name }}</option>
            </select>
        </label>
    </div>
</template>

<style scoped>
/* Styling handled by Tailwind classes */
</style>
