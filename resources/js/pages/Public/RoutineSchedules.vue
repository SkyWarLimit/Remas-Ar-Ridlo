<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { CalendarClock, MapPin, RotateCcw, Search, User, X } from 'lucide-vue-next';
import { ref } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { formatDate, scheduleTypeLabel } from '@/lib/format';

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface ScheduleItem {
    id: number;
    schedule_type: string;
    event_date: string;
    start_time: string | null;
    speaker_name: string | null;
    imam_name: string | null;
    muadzin_name: string | null;
    topic: string | null;
    location: string | null;
    poster_path: string | null;
    note: string | null;
    status: string;
}

const props = defineProps<{
    schedules: {
        data: ScheduleItem[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    };
    filters: {
        schedule_type: string;
        time: string;
        search: string;
    };
}>();

const scheduleTypes = [
    { value: 'pengajian_ahad_subuh', label: 'Pengajian Ahad Subuh' },
    { value: 'pengajian_ahad_maghrib', label: 'Pengajian Ahad Maghrib' },
    { value: 'khotib_jumat', label: 'Khotib Jumat' },
];

const timeTabs = [
    { value: 'upcoming', label: 'Mendatang' },
    { value: 'past', label: 'Riwayat' },
    { value: 'all', label: 'Semua' },
];

const filterType = ref(props.filters.schedule_type || '');
const filterTime = ref(props.filters.time || 'upcoming');
const filterSearch = ref(props.filters.search || '');
const posterZoom = ref<{ src: string; alt: string } | null>(null);

const applyFilters = () => {
    router.get(
        '/agenda-rutin',
        {
            schedule_type: filterType.value || undefined,
            time: filterTime.value !== 'upcoming' ? filterTime.value : undefined,
            search: filterSearch.value.trim() || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const switchTime = (value: string) => {
    filterTime.value = value;
    applyFilters();
};

const resetFilters = () => {
    filterType.value = '';
    filterTime.value = 'upcoming';
    filterSearch.value = '';
    router.get('/agenda-rutin', {}, { preserveState: true, preserveScroll: true, replace: true });
};

const cleanPageLabel = (label: string) => {
    if (label.includes('Previous')) return 'Sebelumnya';
    if (label.includes('Next')) return 'Berikutnya';
    return label.replace(/&laquo;|&raquo;/g, '').trim();
};
</script>

<template>
    <PublicLayout>
        <Head title="Jadwal Rutin Masjid — Remas Ar-Ridlo" />

        <div class="space-y-6">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2 text-[#065F46]">
                    <CalendarClock class="h-5 w-5" />
                    <span class="text-xs font-bold tracking-wider uppercase">Agenda Mingguan</span>
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight text-[#1C1917] sm:text-3xl">
                    Jadwal Kajian &amp; Khotib Jumat
                </h1>
                <p class="max-w-2xl text-sm text-[#57534E]">
                    Informasi resmi jadwal Pengajian Ahad Subuh, Pengajian Ahad Maghrib, serta petugas Sholat Jumat.
                </p>
            </div>

            <!-- Time Tabs -->
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="tab in timeTabs"
                    :key="tab.value"
                    type="button"
                    class="min-h-10 rounded-xl px-4 text-xs font-bold transition"
                    :class="
                        filterTime === tab.value
                            ? 'bg-[#065F46] text-white'
                            : 'border border-[#E7E5E4] bg-white text-[#57534E] hover:text-[#1C1917]'
                    "
                    @click="switchTime(tab.value)"
                >
                    {{ tab.label }}
                </button>
            </div>

            <!-- Filter Bar -->
            <form
                class="grid gap-3 rounded-2xl border border-[#E7E5E4] bg-white p-4 sm:grid-cols-12"
                @submit.prevent="applyFilters"
            >
                <div class="relative sm:col-span-5">
                    <Search class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-[#78716C]" />
                    <input
                        v-model="filterSearch"
                        type="text"
                        placeholder="Cari pemateri, imam, muadzin, atau tema..."
                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] pr-3 pl-9 text-sm focus:border-[#065F46] focus:bg-white focus:outline-none"
                    />
                </div>
                <select
                    v-model="filterType"
                    class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm sm:col-span-4 focus:border-[#065F46] focus:outline-none"
                >
                    <option value="">Semua Jenis Jadwal</option>
                    <option v-for="t in scheduleTypes" :key="t.value" :value="t.value">
                        {{ t.label }}
                    </option>
                </select>
                <div class="flex gap-2 sm:col-span-3">
                    <button type="submit" class="btn-emerald min-h-10 flex-1 rounded-xl px-3 text-xs font-bold">
                        Cari
                    </button>
                    <button
                        type="button"
                        class="inline-flex min-h-10 items-center justify-center rounded-xl border border-[#E7E5E4] px-3 text-[#57534E] hover:bg-[#F5F5F4]"
                        aria-label="Reset filter"
                        @click="resetFilters"
                    >
                        <RotateCcw class="h-4 w-4" />
                    </button>
                </div>
            </form>

            <!-- Empty State -->
            <div
                v-if="schedules.data.length === 0"
                class="space-y-3 rounded-2xl border border-[#E7E5E4] bg-white px-6 py-12 text-center"
            >
                <CalendarClock class="mx-auto h-9 w-9 text-[#78716C]" />
                <p class="text-sm font-bold text-[#1C1917]">Belum ada jadwal yang sesuai filter ini.</p>
                <button
                    v-if="filterTime === 'upcoming'"
                    type="button"
                    class="inline-flex min-h-10 items-center rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-4 text-xs font-bold text-[#065F46] hover:bg-[#ECFDF5]"
                    @click="switchTime('all')"
                >
                    Lihat Semua Jadwal &amp; Riwayat
                </button>
            </div>

            <!-- Cards -->
            <div v-else class="grid gap-4 md:grid-cols-2">
                <article
                    v-for="item in schedules.data"
                    :key="item.id"
                    class="flex gap-4 rounded-2xl border bg-white p-5 transition"
                    :class="item.status === 'cancelled' ? 'border-[#FECACA]' : 'border-[#E7E5E4]'"
                >
                    <button
                        v-if="item.poster_path"
                        type="button"
                        class="h-24 w-24 shrink-0 overflow-hidden rounded-xl border border-[#E7E5E4]"
                        @click="posterZoom = { src: `/storage/${item.poster_path}`, alt: item.topic || scheduleTypeLabel(item.schedule_type) }"
                    >
                        <img
                            :src="`/storage/${item.poster_path}`"
                            :alt="item.topic || scheduleTypeLabel(item.schedule_type)"
                            class="h-full w-full object-cover"
                        />
                    </button>

                    <div class="min-w-0 flex-1 space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-extrabold text-[#065F46]">
                                {{ scheduleTypeLabel(item.schedule_type) }}
                            </span>
                            <StatusBadge
                                v-if="item.status === 'cancelled'"
                                value="cancelled"
                                label="Libur / Dibatalkan"
                            />
                        </div>

                        <p class="text-sm font-extrabold text-[#1C1917] tabular-nums">
                            {{ formatDate(item.event_date) }}
                            <template v-if="item.start_time"> • {{ item.start_time.slice(0, 5) }} WIB</template>
                        </p>

                        <p v-if="item.topic" class="text-sm font-semibold text-[#57534E]">
                            {{ item.topic }}
                        </p>

                        <div class="space-y-0.5 text-xs text-[#57534E]">
                            <p v-if="item.speaker_name" class="flex items-center gap-1.5">
                                <User class="h-3.5 w-3.5 shrink-0 text-[#065F46]" />
                                <span>
                                    {{ item.schedule_type === 'khotib_jumat' ? 'Khotib' : 'Pemateri' }}:
                                    <strong class="text-[#1C1917]">{{ item.speaker_name }}</strong>
                                </span>
                            </p>
                            <p v-if="item.imam_name || item.muadzin_name">
                                <span v-if="item.imam_name">Imam: <strong class="text-[#1C1917]">{{ item.imam_name }}</strong></span>
                                <span v-if="item.imam_name && item.muadzin_name"> • </span>
                                <span v-if="item.muadzin_name">Muadzin: <strong class="text-[#1C1917]">{{ item.muadzin_name }}</strong></span>
                            </p>
                            <p v-if="item.location" class="flex items-center gap-1.5">
                                <MapPin class="h-3.5 w-3.5 shrink-0 text-[#78716C]" />
                                {{ item.location }}
                            </p>
                        </div>

                        <p
                            v-if="item.note"
                            class="rounded-lg border px-2.5 py-1.5 text-xs"
                            :class="
                                item.status === 'cancelled'
                                    ? 'border-[#FECACA] bg-[#FEF2F2] text-[#B91C1C]'
                                    : 'border-[#E7E5E4] bg-[#FAFAF9] text-[#57534E]'
                            "
                        >
                            {{ item.note }}
                        </p>
                    </div>
                </article>
            </div>

            <!-- Pagination -->
            <div
                v-if="schedules.links.length > 3"
                class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E7E5E4] bg-white px-5 py-3 text-xs"
            >
                <p class="text-[#57534E] tabular-nums">
                    Menampilkan {{ schedules.from ?? 0 }}–{{ schedules.to ?? 0 }} dari {{ schedules.total }} jadwal
                </p>
                <div class="flex flex-wrap gap-1">
                    <template v-for="(link, i) in schedules.links" :key="i">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            class="rounded-lg border px-2.5 py-1 font-semibold"
                            :class="
                                link.active
                                    ? 'border-[#065F46] bg-[#065F46] text-white'
                                    : 'border-[#E7E5E4] bg-white text-[#57534E]'
                            "
                        >
                            {{ cleanPageLabel(link.label) }}
                        </Link>
                        <span v-else class="rounded-lg border border-[#E7E5E4] px-2.5 py-1 text-[#78716C]">
                            {{ cleanPageLabel(link.label) }}
                        </span>
                    </template>
                </div>
            </div>
        </div>

        <!-- Zoom Modal Poster -->
        <div v-if="posterZoom" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/75" @click="posterZoom = null" />
            <div class="relative z-10 max-h-[90vh] w-full max-w-lg overflow-auto rounded-2xl border border-[#E7E5E4] bg-white p-3 shadow-xl">
                <div class="mb-2 flex items-center justify-between">
                    <p class="truncate text-xs font-bold text-[#1C1917]">{{ posterZoom.alt }}</p>
                    <button type="button" class="rounded-lg p-1 text-[#57534E]" @click="posterZoom = null">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <img :src="posterZoom.src" :alt="posterZoom.alt" class="w-full rounded-xl object-contain" />
            </div>
        </div>
    </PublicLayout>
</template>