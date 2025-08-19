<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import SocialComposer from './components/SocialComposer.vue';
import { ref, onMounted, computed, watch } from 'vue';
import FullCalendar from '@fullcalendar/vue3';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import interactionPlugin from '@fullcalendar/interaction';
import { Link } from '@inertiajs/vue3';

type Platform = 'x' | 'facebook' | 'linkedin';
interface Account { id: number; platform: Platform; account_name: string; account_handle?: string | null }
interface Event {
  id: number;
  platform: Platform;
  account: { id: number | null; name: string; handle: string };
  caption: string | null;
  link_url: string | null;
  scheduled_at: string | null;
  status: string;
}

const props = defineProps<{
  platforms: Platform[];
  accounts: Account[];
}>();

const view = ref<'list' | 'week' | 'month'>('list');
const events = ref<Event[]>([]);
const loading = ref(false);
const composerOpen = ref(false);

async function load() {
  loading.value = true;
  try {
    const resp = await fetch(route('admin.social.posts.index'), {
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    });
    if (resp.ok) {
      const data = await resp.json().catch(() => []);
      events.value = Array.isArray(data) ? data : [];
    }
  } finally {
    loading.value = false;
  }
}

onMounted(load);

// List view grouping
const groupedByDay = computed(() => {
  const map = new Map<string, Event[]>();
  for (const e of events.value) {
    const day = (e.scheduled_at || '').slice(0, 10);
    if (!map.has(day)) map.set(day, []);
    map.get(day)!.push(e);
  }
  // sort each bucket
  for (const [, arr] of map.entries()) {
    arr.sort((a, b) => (a.scheduled_at || '').localeCompare(b.scheduled_at || ''));
  }
  return Array.from(map.entries()).sort((a, b) => a[0].localeCompare(b[0]));
});

// Calendar plugin integration
const dateCursor = ref(new Date());

function startOfWeek(date: Date): Date {
  const d = new Date(date);
  const isoDow = (d.getDay() + 6) % 7; // Monday=0
  d.setDate(d.getDate() - isoDow);
  d.setHours(0, 0, 0, 0);
  return d;
}
function addDays(date: Date, days: number): Date {
  const d = new Date(date);
  d.setDate(d.getDate() + days);
  return d;
}

const calendarRef = ref<any>(null);

function onDatesSet(info: any) {
  // Update cursor when view range changes (used for displaying title)
  dateCursor.value = new Date(info.start);
}

async function fetchEvents(fetchInfo: any, successCallback: any, failureCallback: any) {
  try {
    const url = `${route('admin.social.posts.index')}?from=${encodeURIComponent(fetchInfo.startStr)}&to=${encodeURIComponent(fetchInfo.endStr)}`;
    const resp = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
    const data = resp.ok ? await resp.json().catch(() => []) : [];
    const mapped = (Array.isArray(data) ? data : [])
      .filter((e: any) => e.scheduled_at)
      .map((e: any) => ({
        id: String(e.id),
        title: `${String(e.platform).toUpperCase()} ${e.account?.name ?? ''}`.trim(),
        start: e.scheduled_at,
        allDay: false,
      }));
    successCallback(mapped);
  } catch (err) {
    failureCallback(err);
  }
}

// Compose at clicked time support
const selectedDateTime = ref<string>('');
const composerKey = ref(0);

function toLocalDateTimeInputValue(d: Date): string {
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

function roundToNext(d: Date, stepMinutes: number): Date {
  const ms = stepMinutes * 60 * 1000;
  const rounded = Math.ceil(d.getTime() / ms) * ms;
  const nd = new Date(rounded);
  nd.setSeconds(0, 0);
  return nd;
}

function openComposerAt(date: Date) {
  selectedDateTime.value = toLocalDateTimeInputValue(date);
  composerKey.value++;
  composerOpen.value = true;
}

function openBlankComposer() {
  selectedDateTime.value = '';
  composerKey.value++;
  composerOpen.value = true;
}

function onDateClick(info: any) {
  const date = new Date(info.date);
  if (info.allDay) {
    // For month/day grid clicks without time, use next 30-minute slot from now on the clicked day
    const nowRounded = roundToNext(new Date(), 30);
    date.setHours(nowRounded.getHours(), nowRounded.getMinutes(), 0, 0);
  }
  openComposerAt(date);
}

function onSelect(info: any) {
  const date = new Date(info.start);
  openComposerAt(date);
}

const calendarOptions = computed(() => ({
  plugins: [dayGridPlugin, timeGridPlugin, interactionPlugin],
  initialView: view.value === 'week' ? 'timeGridWeek' : 'dayGridMonth',
  firstDay: 1,
  headerToolbar: false,
  height: 'auto',
  dayMaxEventRows: true,
  selectable: true,
  selectMirror: true,
  dateClick: onDateClick,
  select: onSelect,
  datesSet: onDatesSet,
  events: fetchEvents,
  eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
}));

// Titles and navigation (computed based on dateCursor and active view)
const fmtWeekStart = new Intl.DateTimeFormat(undefined, { month: 'short', day: 'numeric' });
const fmtWeekEnd = new Intl.DateTimeFormat(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
const fmtMonth = new Intl.DateTimeFormat(undefined, { month: 'long', year: 'numeric' });

const currentTitle = computed(() => {
  if (view.value === 'week') {
    const start = startOfWeek(dateCursor.value);
    const end = addDays(start, 6);
    return `${fmtWeekStart.format(start)} – ${fmtWeekEnd.format(end)}`;
  }
  return fmtMonth.format(dateCursor.value);
});

function calPrev() { const api = calendarRef.value?.getApi?.(); api?.prev(); }
function calNext() { const api = calendarRef.value?.getApi?.(); api?.next(); }
function calToday() { const api = calendarRef.value?.getApi?.(); api?.today(); }

watch(view, (v) => {
  const api = calendarRef.value?.getApi?.();
  if (!api) return;
  if (v === 'week') {
    api.changeView('timeGridWeek');
  } else if (v === 'month') {
    api.changeView('dayGridMonth');
  } // when 'list', FullCalendar is unmounted; no action needed
}, { flush: 'post' });

function handleSaved() {
  // Refresh list view and calendar events after saving a post
  load();
  const api = calendarRef.value?.getApi?.();
  api?.refetchEvents();
}
</script>

<template>
  <AdminLayout title="Social Manager: Calendar">
    <div class="space-y-4 p-6">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold text-zinc-900 dark:text-zinc-100">Social Calendar</h1>
        <div class="flex items-center gap-2">
          <Link :href="route('admin.social.queue')" class="rounded border border-zinc-300 px-3 py-1.5 text-sm dark:border-zinc-700 dark:text-zinc-200">Queue</Link>
          <Link :href="route('admin.social.accounts')" class="rounded border border-zinc-300 px-3 py-1.5 text-sm dark:border-zinc-700 dark:text-zinc-200">Accounts</Link>
          <button type="button" class="rounded bg-primary px-3 py-1.5 text-sm text-white" @click="openBlankComposer">
            New Social Post
          </button>
        </div>
      </div>

      <div class="flex items-center gap-2">
        <button
          type="button"
          :class="['rounded px-2 py-1 text-sm', view === 'list' ? 'bg-zinc-200 dark:bg-zinc-800' : 'border border-zinc-300 dark:border-zinc-700']"
          @click="view = 'list'"
        >List</button>
        <button
          type="button"
          :class="['rounded px-2 py-1 text-sm', view === 'week' ? 'bg-zinc-200 dark:bg-zinc-800' : 'border border-zinc-300 dark:border-zinc-700']"
          @click="view = 'week'"
        >Week</button>
        <button
          type="button"
          :class="['rounded px-2 py-1 text-sm', view === 'month' ? 'bg-zinc-200 dark:bg-zinc-800' : 'border border-zinc-300 dark:border-zinc-700']"
          @click="view = 'month'"
        >Month</button>
      </div>

      <!-- Simple list view grouped by day -->
      <div v-if="view === 'list'" class="space-y-4">
        <div v-if="loading" class="text-sm text-zinc-500 dark:text-zinc-400">Loading…</div>
        <div v-for="[day, items] in groupedByDay" :key="day" class="rounded border border-zinc-200 dark:border-zinc-800">
          <div class="border-b border-zinc-200 bg-zinc-50 p-2 text-sm font-medium dark:border-zinc-800 dark:bg-zinc-900">
            {{ day }}
          </div>
          <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
            <div v-for="e in items" :key="e.id" class="p-3">
              <div class="flex items-center justify-between">
                <div class="text-sm">
                  <span class="mr-2 rounded bg-zinc-200 px-1.5 py-0.5 text-xs dark:bg-zinc-800">{{ e.platform.toUpperCase() }}</span>
                  <span class="text-zinc-700 dark:text-zinc-300">{{ e.account?.name }}</span>
                  <span class="text-xs text-zinc-500">• {{ e.scheduled_at?.slice(11,16) || '—' }}</span>
                </div>
                <div class="text-xs capitalize" :class="e.status === 'failed' ? 'text-red-600' : e.status === 'published' ? 'text-green-600' : 'text-zinc-500'">
                  {{ e.status }}
                </div>
              </div>
              <div v-if="e.caption" class="mt-1 line-clamp-2 text-sm text-zinc-700 dark:text-zinc-300">{{ e.caption }}</div>
              <div v-if="e.link_url" class="mt-1 truncate text-xs text-blue-600 underline dark:text-blue-400">
                <a :href="e.link_url" target="_blank">{{ e.link_url }}</a>
              </div>
            </div>
          </div>
        </div>
        <div v-if="!loading && !groupedByDay.length" class="text-sm text-zinc-500 dark:text-zinc-400">No scheduled posts.</div>
      </div>

      <!-- FullCalendar for Week/Month views -->
      <div v-else class="space-y-2">
        <div class="flex items-center justify-between">
          <div class="text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ currentTitle }}</div>
          <div class="flex items-center gap-2">
            <button type="button" class="rounded border border-zinc-300 px-2 py-1 text-sm dark:border-zinc-700" @click="calPrev">Prev</button>
            <button type="button" class="rounded border border-zinc-300 px-2 py-1 text-sm dark:border-zinc-700" @click="calToday">Today</button>
            <button type="button" class="rounded border border-zinc-300 px-2 py-1 text-sm dark:border-zinc-700" @click="calNext">Next</button>
          </div>
        </div>
        <FullCalendar ref="calendarRef" :options="calendarOptions" />
      </div>
    </div>

    <SocialComposer
      :key="composerKey"
      :open="composerOpen"
      :platforms="props.platforms"
      :accounts="props.accounts"
      :initial="selectedDateTime ? { scheduled_at: selectedDateTime } : undefined"
      @close="composerOpen = false"
      @saved="handleSaved"
    />
  </AdminLayout>
</template>
