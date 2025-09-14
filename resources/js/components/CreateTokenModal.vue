<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue';
import axios, { initCsrfProtection } from '@/http';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { X } from 'lucide-vue-next';

interface AbilityGroup {
  name: string;
  abilities: string[];
}

interface Props {
  open: boolean;
  availableAbilities?: string[]; // flat list fallback
}

const props = defineProps<Props>();
const emit = defineEmits<{
  (e: 'update:open', value: boolean): void;
  (e: 'created', payload: { name: string; plainTextToken: string }): void;
}>();

const step = ref<1|2|3>(1);
const name = ref('');
const duration = ref<string>('7');
const expiresAt = ref<string | null>(null);

const durations = [
  { label: '7 days', value: '7' },
  { label: '14 days', value: '14' },
  { label: '30 days', value: '30' },
  { label: '90 days', value: '90' },
  { label: 'Never', value: 'never' },
];

const abilityGroups = ref<AbilityGroup[]>([]);
const selected = ref<Record<string, boolean>>({});
const createdToken = ref<string | null>(null);
const submitting = ref(false);

function groupAbilities(list: string[]): AbilityGroup[] {
  const map = new Map<string, string[]>();
  for (const ab of list) {
    const [domain] = ab.split(':');
    if (!map.has(domain)) map.set(domain, []);
    map.get(domain)!.push(ab);
  }
  return Array.from(map.entries()).map(([name, abilities]) => ({ name, abilities }));
}

onMounted(() => {
    console.log('mounted', props.availableAbilities);
  const list = props.availableAbilities && props.availableAbilities.length
    ? props.availableAbilities
    : [
        'cars:read','cars:write',
        'loans:read','loans:write',
        'car-values:read','car-values:write',
        'service-recalls:read','service-recalls:write',
        'content:view','content:create','content:edit','content:delete','content:publish',
        'editorial:approve','editorial:schedule','editorial:manage',
        'media:view','media:upload','media:edit','media:delete','media:manage',
        'social:view','social:publish','social:schedule','social:manage-accounts','social:delete',
      ];
  abilityGroups.value = groupAbilities(list);
});

watch(duration, (val) => {
  if (val === 'never') {
    expiresAt.value = null;
  } else {
    const days = parseInt(val || '0', 10);
    const dt = new Date();
    dt.setDate(dt.getDate() + days);
    // Format YYYY-MM-DD for backend (or ISO string acceptable)
    const yyyy = dt.getFullYear();
    const mm = String(dt.getMonth()+1).padStart(2,'0');
    const dd = String(dt.getDate()).padStart(2,'0');
    expiresAt.value = `${yyyy}-${mm}-${dd}`;
  }
}, { immediate: true });

function toggleGroup(g: AbilityGroup, value: boolean) {
  const next: Record<string, boolean> = { ...selected.value };
  for (const a of g.abilities) next[a] = value;
  selected.value = next;
}

function selectAllAbilities() {
  for (const g of abilityGroups.value) toggleGroup(g, true);
}

function clearAllAbilities() {
  selected.value = {};
}

function onAbilityChange(ability: string, event: Event) {
  const target = event.target as HTMLInputElement;
  const next: Record<string, boolean> = { ...selected.value, [ability]: !!target.checked };
  selected.value = next;
}

function isGroupAnySelected(g: AbilityGroup): boolean {
  return g.abilities.some((a) => !!selected.value[a]);
}

function isGroupAllSelected(g: AbilityGroup): boolean {
  return g.abilities.length > 0 && g.abilities.every((a) => !!selected.value[a]);
}

const anyAbilitiesSelected = computed(() =>
  abilityGroups.value.some((g) => g.abilities.some((a) => !!selected.value[a]))
);

const allAbilitiesSelected = computed(() =>
  abilityGroups.value.length > 0 &&
  abilityGroups.value.every((g) => g.abilities.every((a) => !!selected.value[a]))
);

function resetForm() {
  step.value = 1;
  name.value = '';
  duration.value = '7';
  // duration watcher will recompute expiresAt
  selected.value = {};
  createdToken.value = null;
}

const selectedAbilities = computed(() => Object.keys(selected.value).filter(k => selected.value[k]));

async function submit() {
  if (!name.value) return;
  submitting.value = true;
  try {
    await initCsrfProtection();
    const payload = {
      name: name.value,
      abilities: selectedAbilities.value.length ? selectedAbilities.value : ['*'],
      expires_at: expiresAt.value,
    };
    const { data } = await axios.post('/api/tokens', payload);
    createdToken.value = data?.plain_text_token || null;
    step.value = 3;
    emit('created', { name: name.value, plainTextToken: createdToken.value || '' });
  } finally {
    submitting.value = false;
  }
}

function close() {
  emit('update:open', false);
  // reset for next open
  step.value = 1;
  name.value = '';
  duration.value = '7';
  expiresAt.value = null;
  selected.value = {};
  createdToken.value = null;
}

function copyToken() {
  if (createdToken.value) navigator.clipboard.writeText(createdToken.value);
}

function downloadToken() {
  if (!createdToken.value) return;
  const blob = new Blob([createdToken.value], { type: 'text/plain;charset=utf-8' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `${name.value || 'token'}.txt`;
  a.click();
  URL.revokeObjectURL(url);
}
</script>

<template>
  <teleport to="body">
  <div v-if="open" class="fixed inset-0 z-[100] flex items-center justify-center">
    <div class="absolute inset-0 bg-black/40" @click="close" />
    <div class="relative z-10 w-full max-w-2xl rounded-lg border border-zinc-200 bg-white p-6 shadow-xl dark:border-zinc-800 dark:bg-zinc-900 text-zinc-800 dark:text-zinc-200">
      <button class="absolute right-3 top-3 text-zinc-500 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-zinc-200" @click="close" aria-label="Close">
        <X class="h-5 w-5" />
      </button>
      <h2 class="mb-1 text-lg font-semibold text-zinc-800 dark:text-zinc-200">Create personal access token</h2>
      <p class="mb-4 text-sm text-zinc-600 dark:text-zinc-300">Follow the steps to generate a new token.</p>

      <div class="mb-4 flex items-center gap-2 text-xs font-medium text-zinc-700 dark:text-zinc-300">
        <span :class="step===1 ? 'text-emerald-700 dark:text-emerald-300' : 'text-zinc-500'">1. Details</span>
        <span>→</span>
        <span :class="step===2 ? 'text-emerald-700 dark:text-emerald-300' : 'text-zinc-500'">2. Abilities</span>
        <span>→</span>
        <span :class="step===3 ? 'text-emerald-700 dark:text-emerald-300' : 'text-zinc-500'">3. Done</span>
      </div>

      <div v-if="step===1" class="space-y-4">
        <div>
          <label class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Token name</label>
          <Input v-model="name" placeholder="e.g. CLI, Integration" />
        </div>
        <div>
          <label class="mb-1 block text-sm text-zinc-700 dark:text-zinc-300">Duration</label>
          <select v-model="duration" class="mt-1 block w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm focus:ring-2 focus:ring-zinc-400 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
            <option v-for="d in durations" :key="d.value" :value="d.value">{{ d.label }}</option>
          </select>
          <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400" v-if="expiresAt">Expires on {{ expiresAt }}</p>
          <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400" v-else>Never expires</p>
        </div>
        <div class="flex justify-between gap-2">
          <div>
            <Button variant="ghost" @click="resetForm">Reset</Button>
          </div>
          <div class="flex gap-2">
            <Button variant="secondary" @click="close">Cancel</Button>
            <Button :disabled="!name" @click="step=2">Next</Button>
          </div>
        </div>
      </div>

      <div v-else-if="step===2" class="space-y-4">
        <div class="flex items-center justify-between text-xs">
          <div class="flex items-center gap-2">
            <button v-if="!allAbilitiesSelected" type="button" class="text-emerald-700 hover:underline dark:text-emerald-400" @click="selectAllAbilities">Select all abilities</button>
            <span v-if="!allAbilitiesSelected && anyAbilitiesSelected" class="text-zinc-400">|</span>
            <button v-if="anyAbilitiesSelected" type="button" class="text-zinc-700 hover:underline dark:text-zinc-300" @click="clearAllAbilities">Clear all</button>
          </div>
          <div>
            <button type="button" class="text-zinc-700 hover:underline dark:text-zinc-300" @click="resetForm">Reset</button>
          </div>
        </div>
        <div class="rounded-md border border-zinc-200 p-3 dark:border-zinc-800">
          <div v-for="g in abilityGroups" :key="g.name" class="border-b border-zinc-100 py-2 last:border-none dark:border-zinc-800">
            <div class="mb-2 flex items-center justify-between">
              <div class="font-medium capitalize text-zinc-800 dark:text-zinc-200">{{ g.name }}</div>
              <div class="flex items-center gap-2 text-xs">
                <button v-if="!isGroupAllSelected(g)" type="button" class="text-emerald-700 hover:underline dark:text-emerald-400" @click="toggleGroup(g, true)">Select all</button>
                <span v-if="!isGroupAllSelected(g) && isGroupAnySelected(g)" class="text-zinc-400">|</span>
                <button v-if="isGroupAnySelected(g)" type="button" class="text-zinc-700 hover:underline dark:text-zinc-300" @click="toggleGroup(g, false)">Clear</button>
              </div>
            </div>
            <div class="flex flex-wrap gap-3 text-sm">
              <label v-for="a in g.abilities" :key="a" class="inline-flex items-center gap-2">
                <input type="checkbox" :checked="!!selected[a]" @change="onAbilityChange(a, $event)" class="h-4 w-4 rounded border-zinc-300 accent-emerald-600 focus:ring-emerald-500 dark:accent-emerald-500 dark:border-zinc-700 dark:bg-zinc-900" />
                <span class="text-zinc-700 dark:text-zinc-300 capitalize">{{ a.split(':')[1] }}</span>
              </label>
            </div>
          </div>
        </div>
        <div class="flex justify-between">
          <Button variant="secondary" @click="step=1">Back</Button>
          <Button :disabled="submitting || !name" @click="submit">Create token</Button>
        </div>
      </div>

      <div v-else class="space-y-4">
        <div class="rounded-md border border-amber-300 bg-amber-50 p-3 text-amber-900 dark:border-amber-700 dark:bg-amber-900/20 dark:text-amber-200">
          <div class="text-sm font-medium">Copy this token now; you won't be able to see it again.</div>
          <div class="mt-2 overflow-x-auto rounded bg-white p-2 font-mono text-sm dark:bg-zinc-950">{{ createdToken }}</div>
          <div class="mt-3 flex items-center gap-2">
            <Button size="sm" @click="copyToken">Copy</Button>
            <Button size="sm" variant="secondary" @click="downloadToken">Download</Button>
          </div>
        </div>
        <div class="flex justify-end">
          <Button @click="close">Close</Button>
        </div>
      </div>
    </div>
  </div>
  </teleport>
</template>
