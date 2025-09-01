<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import dayGridPlugin from '@fullcalendar/daygrid';
import interactionPlugin from '@fullcalendar/interaction';
import timeGridPlugin from '@fullcalendar/timegrid';
import FullCalendar from '@fullcalendar/vue3';
import { Link } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import SocialComposer from './components/SocialComposer.vue';

type Platform = 'x' | 'facebook' | 'linkedin';
interface Account {
    id: number;
    platform: Platform;
    account_name: string;
    account_handle?: string | null;
}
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

// Data
const events = ref<Event[]>([]);
const loading = ref(false);
const composerOpen = ref(false);
const selectedDateTime = ref<string>('');
const composerKey = ref(0);

// Calendars refs and shared date cursor
const weekCalRef = ref<any>(null);
const monthCalRef = ref<any>(null);
const currentDate = ref<Date>(new Date());

// Load events for list and to allow quick counts (calendar fetches separately)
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

// Helpers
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

// Event fetching for FullCalendar
async function fetchEvents(fetchInfo: any, success: any, failure: any) {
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
        success(mapped);
    } catch (e) {
        failure(e);
    }
}

// Titles
const fmtWeekStart = new Intl.DateTimeFormat(undefined, { month: 'short', day: 'numeric' });
const fmtWeekEnd = new Intl.DateTimeFormat(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
function startOfWeek(date: Date): Date {
    const d = new Date(date);
    const isoDow = (d.getDay() + 6) % 7; // Monday = 0
    d.setDate(d.getDate() - isoDow);
    d.setHours(0, 0, 0, 0);
    return d;
}
function addDays(date: Date, days: number): Date {
    const d = new Date(date);
    d.setDate(d.getDate() + days);
    return d;
}
const weekTitle = computed(() => {
    const start = startOfWeek(currentDate.value);
    const end = addDays(start, 6);
    return `${fmtWeekStart.format(start)} – ${fmtWeekEnd.format(end)}`;
});

// Navigation (sync week and month)
function syncMonthToWeek() {
    const mApi = monthCalRef.value?.getApi?.();
    const wApi = weekCalRef.value?.getApi?.();
    if (mApi && wApi) mApi.gotoDate(wApi.getDate());
}
function gotoWeekDate(date: Date) {
    weekCalRef.value?.getApi?.().gotoDate(date);
    currentDate.value = new Date(date);
    syncMonthToWeek();
}
function weekPrev() {
    weekCalRef.value?.getApi?.().prev();
    currentDate.value = weekCalRef.value?.getApi?.().getDate();
    syncMonthToWeek();
}
function weekNext() {
    weekCalRef.value?.getApi?.().next();
    currentDate.value = weekCalRef.value?.getApi?.().getDate();
    syncMonthToWeek();
}
function weekToday() {
    weekCalRef.value?.getApi?.().today();
    currentDate.value = new Date();
    syncMonthToWeek();
}

// Click/select behaviors
function onWeekDateClick(info: any) {
    const date = new Date(info.date);
    if (info.allDay) {
        const nowRounded = roundToNext(new Date(), 30);
        date.setHours(nowRounded.getHours(), nowRounded.getMinutes(), 0, 0);
    }
    openComposerAt(date);
}
function onWeekSelect(info: any) {
    const date = new Date(info.start);
    openComposerAt(date);
}
function onWeekDatesSet(info: any) {
    currentDate.value = new Date(info.start);
    syncMonthToWeek();
}
function onMonthDateClick(info: any) {
    // Jump week calendar to selected date
    gotoWeekDate(info.date);
}

// Calendar options
const weekOptions = computed(() => ({
    plugins: [dayGridPlugin, timeGridPlugin, interactionPlugin],
    initialView: 'timeGridWeek',
    firstDay: 1,
    headerToolbar: false,
    height: 'auto',
    slotMinTime: '08:00:00',
    slotMaxTime: '18:00:00',
    dayMaxEventRows: true,
    selectable: true,
    selectMirror: true,
    dateClick: onWeekDateClick,
    select: onWeekSelect,
    datesSet: onWeekDatesSet,
    events: fetchEvents,
    eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
}));

const monthOptions = computed(() => ({
    plugins: [dayGridPlugin, interactionPlugin],
    initialView: 'dayGridMonth',
    firstDay: 1,
    headerToolbar: false,
    height: 'auto',
    fixedWeekCount: false,
    dayMaxEventRows: false, // visual-only month, no events
    dateClick: onMonthDateClick,
}));

function handleSaved() {
    load();
    weekCalRef.value?.getApi?.().refetchEvents();
}
</script>

<template>
    <AdminLayout title="ConsumerLoanShield Auto: Calendar">
        <div class="space-y-6 p-6">
            <!-- Header actions -->
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-gray-100">Auto Loan Calendar</h1>
                <div class="flex items-center gap-3">
                    <Link
                        :href="route('admin.social.queue')"
                        class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:ring-2 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                    >
                        Queue
                    </Link>
                    <Link
                        :href="route('admin.social.accounts')"
                        class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:ring-2 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                    >
                        Accounts
                    </Link>
                    <button
                        type="button"
                        class="rounded-lg bg-emerald-700 hover:bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-emerald-700 hover:bg-emerald-600 focus:ring-2 focus:ring-emerald-500"
                        @click="openBlankComposer"
                    >
                        + New Auto Loan Note
                    </button>
                </div>
            </div>

            <!-- Two-column layout -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Weekly -->
                <div class="rounded-2xl border border-gray-200 bg-white shadow-md lg:col-span-2 dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Weekly View</h2>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                class="rounded-lg border border-gray-300 bg-white px-3 py-1 text-sm text-gray-700 hover:bg-gray-50 focus:ring-2 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                                @click="weekPrev"
                            >
                                ‹
                            </button>
                            <button
                                type="button"
                                class="rounded-lg border border-gray-300 bg-white px-3 py-1 text-sm text-gray-700 hover:bg-gray-50 focus:ring-2 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                                @click="weekNext"
                            >
                                ›
                            </button>
                            <button
                                type="button"
                                class="rounded-lg border border-gray-300 bg-white px-3 py-1 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:ring-2 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                                @click="weekToday"
                            >
                                Today
                            </button>
                        </div>
                    </div>
                    <div class="px-4 py-4">
                        <div class="pb-2 text-sm font-medium text-gray-600 dark:text-gray-300">
                            {{ weekTitle }}
                        </div>
                        <FullCalendar ref="weekCalRef" :options="weekOptions" />
                    </div>
                </div>

                <!-- Monthly -->
                <div class="rounded-2xl border border-gray-200 bg-white shadow-md dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Monthly View</h2>
                        <button
                            type="button"
                            class="rounded-lg border border-gray-300 bg-white px-3 py-1 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:ring-2 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                            @click="weekToday"
                        >
                            Today
                        </button>
                    </div>
                    <div class="px-4 py-4">
                        <FullCalendar ref="monthCalRef" :options="monthOptions" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Composer -->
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
