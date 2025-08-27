<script setup lang="ts">
import { onMounted, ref, watch, computed } from 'vue';

interface SelectOption {
    id: number | string;
    name: string;
}

function titleCase(str: string): string {
    return (str || '')
        .toLowerCase()
        .replace(/\b([a-z])/g, (m) => m.toUpperCase());
}

// v-model support for year, make, model, trim, condition (new|used)
const props = defineProps<{
    modelValueYear?: number | '';
    modelValueMake?: string | number | '';
    modelValueModel?: string | number | '';
    modelValueTrim?: string | number | '';
    modelValueCondition?: 'new' | 'used' | '';
    errorYear?: string;
    errorCondition?: string;
    errorMake?: string;
    errorModel?: string;
    errorTrim?: string;
}>();

const emit = defineEmits<{
    (e: 'update:modelValueYear', value: number | ''): void;
    (e: 'update:modelValueMake', value: string | number | ''): void;
    (e: 'update:modelValueModel', value: string | number | ''): void;
    (e: 'update:modelValueTrim', value: string | number | ''): void;
    (e: 'update:modelValueCondition', value: 'new' | 'used' | ''): void;
    (e: 'make-label', label: string | ''): void;
    (e: 'model-label', label: string | ''): void;
    (e: 'trim-label', label: string | ''): void;
}>();

const internalYear = ref<number | ''>(props.modelValueYear ?? '');
const internalMake = ref<string | number | ''>(props.modelValueMake ?? '');
const internalModel = ref<string | number | ''>(props.modelValueModel ?? '');
const internalTrim = ref<string | number | ''>(props.modelValueTrim ?? '');
const internalCondition = ref<'new' | 'used' | ''>(props.modelValueCondition ?? '');

// keep props → internal in sync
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
watch(
    () => props.modelValueCondition,
    (v) => (internalCondition.value = (v ?? '') as any),
);

// emit internal → parent
watch(internalYear, (v) => emit('update:modelValueYear', v));
watch(internalMake, (v) => emit('update:modelValueMake', v));
watch(internalModel, (v) => emit('update:modelValueModel', v));
watch(internalTrim, (v) => emit('update:modelValueTrim', v));
watch(internalCondition, (v) => emit('update:modelValueCondition', v));

const makes = ref<SelectOption[]>([]);
const models = ref<SelectOption[]>([]);
const trims = ref<SelectOption[]>([]);

const currentYear = new Date().getFullYear();
const years = ref<number[]>([currentYear + 1, ...Array.from({ length: 31 }, (_, i) => currentYear - i)]);
const showConditionSelect = computed(() => {
    if (typeof internalYear.value !== 'number') return false;
    const y = internalYear.value;
    return y === currentYear || y === currentYear + 1;
});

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
    internalCondition.value = ''; // reset condition when year changes
    models.value = [];
    trims.value = [];

    // Emit cleared labels
    emit('make-label', '');
    emit('model-label', '');
    emit('trim-label', '');

    if (typeof newYear === 'number') {
        loadMakes(newYear);
    } else {
        makes.value = [];
    }
});

watch(internalMake, (newMake) => {
    // Emit make label
    const makeLabelRaw = makes.value.find(m => String(m.id) === String(newMake))?.name || '';
    emit('make-label', titleCase(makeLabelRaw));

    // Reset dependent selections and labels
    internalModel.value = '';
    internalTrim.value = '';
    emit('model-label', '');
    emit('trim-label', '');
    trims.value = [];

    const y = typeof internalYear.value === 'number' ? internalYear.value : undefined;
    if (newMake && y) loadModels(newMake as any, y);
});

watch(internalModel, (newModel) => {
    // Emit model label
    const modelLabelRaw = models.value.find(m => String(m.id) === String(newModel))?.name || '';
    emit('model-label', titleCase(modelLabelRaw));

    // Reset trim and label
    internalTrim.value = '';
    emit('trim-label', '');

    const y = typeof internalYear.value === 'number' ? internalYear.value : undefined;
    if (newModel && y) loadTrims(newModel as any, y);
});

watch(internalTrim, (newTrim) => {
    // Emit trim label for display
    const trimLabelRaw = trims.value.find(t => String(t.id) === String(newTrim))?.name || '';
    emit('trim-label', titleCase(trimLabelRaw));
    // Parent component (Analyze.vue) reacts to trim changes and fetches value snapshots.
})
</script>

<template>
    <div class="contents">
        <!-- Year first -->
        <label class="block">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Year <span class="text-red-500 text-xxs">*</span></span>
            <select
                v-model="internalYear"
                required
                :aria-invalid="!!props.errorYear"
                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
            >
                <option value="" disabled>Select year</option>
                <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
            </select>
            <p v-if="props.errorYear" class="mt-1 text-xs text-red-600">{{ props.errorYear }}</p>
        </label>

        <!-- Condition (only for current or last model year) -->
        <label v-if="showConditionSelect" class="block">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Condition <span class="text-red-500 text-xxs">*</span></span>
            <select
                v-model="internalCondition"
                required
                :aria-invalid="!!props.errorCondition"
                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
            >
                <option value="" disabled>Select condition</option>
                <option value="new">New car</option>
                <option value="used">Used car</option>
            </select>
            <p v-if="props.errorCondition" class="mt-1 text-xs text-red-600">{{ props.errorCondition }}</p>
        </label>


        <!-- Make next; disabled until year chosen -->
        <label class="block">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Car Make <span class="text-red-500 text-xxs">*</span></span>
            <select
                v-model="internalMake"
                :disabled="!internalYear"
                required
                :aria-invalid="!!props.errorMake"
                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring disabled:cursor-not-allowed disabled:opacity-70 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
            >
                <option value="" disabled>Select make</option>
                <option v-for="m in makes" :key="m.id" :value="String(m.id).toLowerCase()">{{ titleCase(m.name) }}</option>
            </select>
            <p v-if="props.errorMake" class="mt-1 text-xs text-red-600">{{ props.errorMake }}</p>
        </label>

        <!-- Model next; disabled until make chosen -->
        <label class="block">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Model <span class="text-red-500 text-xxs">*</span></span>
            <select
                v-model="internalModel"
                :disabled="!internalMake"
                required
                :aria-invalid="!!props.errorModel"
                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring disabled:cursor-not-allowed disabled:opacity-70 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
            >
                <option value="" disabled>Select model</option>
                <option v-for="mdl in models" :key="mdl.id" :value="String(mdl.id).toLowerCase()">{{ titleCase(mdl.name) }}</option>
            </select>
            <p v-if="props.errorModel" class="mt-1 text-xs text-red-600">{{ props.errorModel }}</p>
        </label>

        <!-- Trim last; disabled until model chosen -->
        <label class="block">
            <span class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Trim <span class="text-red-500 text-xxs">*</span></span>
            <select
                v-model="internalTrim"
                :disabled="!internalModel"
                required
                :aria-invalid="!!props.errorTrim"
                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900 ring-emerald-400 outline-none focus:ring disabled:cursor-not-allowed disabled:opacity-70 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100"
            >
                <option value="" disabled>Select trim</option>
                <option v-for="t in trims" :key="t.id" :value="String(t.id).toLowerCase()">{{ titleCase(t.name) }}</option>
            </select>
            <p v-if="props.errorTrim" class="mt-1 text-xs text-red-600">{{ props.errorTrim }}</p>
        </label>
    </div>
</template>

<style scoped>
/* Styling handled by Tailwind classes */
</style>
