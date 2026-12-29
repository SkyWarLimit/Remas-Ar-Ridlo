<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowRight,
    CalendarDays,
    Layers,
    MapPin,
    RotateCcw,
    Search,
    Sparkles,
} from 'lucide-vue-next';
import { ref } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { eventCategoryLabel, formatDate } from '@/lib/format';

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface EventItem {
    id: number;
    title: string;
    slug: string;
    event_category: string;
    description: string | null;
    start_date: string;
    end_date: string | null;
    location: string | null;
    poster_path: string | null;
    status: string;
    sessions_count: number;
    period: { id: number; name: string } | null;
}

const props = defineProps<{
    events: {
        data: EventItem[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    };
    filters: {
        event_category: string;
        tab: string;
        search: string;
    };
}>();

const categories = [
    { value: 'ramadan', label: 'Ramadan' },
    { value: 'idul_adha', label: 'Idul Adha' },
    { value: 'maulid', label: 'Maulid Nabi' },
    { value: 'isra_miraj', label: "Isra' Mi'raj" },
    { value: 'umum', label: 'Kegiatan Umum' },
];

const tabs = [
    { value: 'active', label: 'Aktif & Mendatang' },
    { value: 'completed', label: 'Selesai' },
    { value: 'all', label: 'Semua' },
];

const filterCategory = ref(props.filters.event_category || '');
const filterTab = ref(props.filters.tab || 'active');
const filterSearch = ref(props.filters.search || '');

const applyFilters = () => {
    router.get(
        '/kegiatan',
        {
            event_category: filterCategory.value || undefined,
            tab: filterTab.value !== 'active' ? filterTab.value : undefined,
            search: filterSearch.value.trim() || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const switchTab = (val: string) => {
    filterTab.value = val;
    applyFilters();
};

const resetFilters = () => {
    filterCategory.value = '';
    filterTab.value = 'active';
    filterSearch.value = '';
    router.get('/kegiatan', {}, { preserveState: true, preserveScroll: true, replace: true });
};

const cleanPageLabel = (label: string) => {
    if (label.includes('Previous')) return 'Sebelumnya';
    if (label.includes('Next')) return 'Berikutnya';
    return label.replace(/&laquo;|&raquo;/g, '').trim();
};
</script>

<template>
    <PublicLayout>
        <Head title="Event & Hari Besar Islam — Remas Ar-Ridlo" />

        <div class="space-y-6">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2 text-[#D97706]">
                    <Sparkles class="h-5 w-5" />
                    <span class="text-xs font-bold tracking-wider uppercase">Agenda Spesial</span>
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight text-[#1C1917] sm:text-3xl">
                    Event &amp; Hari Besar Islam
                </h1>
                <p class="max-w-2xl text-sm text-[#57534E]">
                    Rangkaian peringatan hari besar Islam dan kegiatan tematik beserta jadwal sesi lengkapnya.
                </p>
            </div>

            <!-- Tabs -->
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="t in tabs"
                    :key="t.value"
                    type="button"
                    class="min-h-10 rounded-xl px-4 text-xs font-bold transition"
                    :class="
                        filterTab === t.value
                            ? 'bg-[#065F46] text-white'
                            : 'border border-[#E7E5E4] bg-white text-[#57534E] hover:text-[#1C1917]'
                    "
                    @click="switchTab(t.value)"
                >
                    {{ t.label }}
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
                        placeholder="Cari judul event..."
                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] pr-3 pl-9 text-sm focus:border-[#065F46] focus:bg-white focus:outline-none"
                    />
                </div>
                <select
                    v-model="filterCategory"
                    class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm sm:col-span-4 focus:border-[#065F46] focus:outline-none"
                >
                    <option value="">Semua Kategori</option>
                    <option v-for="c in categories" :key="c.value" :value="c.value">
                        {{ c.label }}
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
                v-if="events.data.length === 0"
                class="space-y-3 rounded-2xl border border-[#E7E5E4] bg-white px-6 py-12 text-center"
            >
                <Sparkles class="mx-auto h-9 w-9 text-[#78716C]" />
                <p class="text-sm font-bold text-[#1C1917]">Belum ada event yang ditemukan.</p>
                <button
                    v-if="filterTab === 'active'"
                    type="button"
                    class="inline-flex min-h-10 items-center rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-4 text-xs font-bold text-[#065F46] hover:bg-[#ECFDF5]"
                    @click="switchTab('all')"
                >
                    Lihat Semua Event Termasuk Arsip
                </button>
            </div>

            <!-- Grid -->
            <div v-else class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <article
                    v-for="item in events.data"
                    :key="item.id"
                    class="flex flex-col overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white transition hover:shadow-sm"
                >
                    <div class="relative h-44 bg-[#ECFDF5]">
                        <img
                            v-if="item.poster_path"
                            :src="`/storage/${item.poster_path}`"
                            :alt="item.title"
                            class="h-full w-full object-cover"
                        />
                        <div v-else class="bg-hero-remas flex h-full w-full items-center justify-center text-white/80">
                            <Sparkles class="h-10 w-10" />
                        </div>
                        <div class="absolute top-3 left-3">
                            <span class="rounded-full bg-white/95 px-2.5 py-0.5 text-[11px] font-bold text-[#B45309] shadow-sm">
                                {{ eventCategoryLabel(item.event_category) }}
                            </span>
                        </div>
                        <div v-if="item.status !== 'published'" class="absolute top-3 right-3">
                            <StatusBadge :value="item.status" />
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col justify-between gap-4 p-5">
                        <div class="space-y-2">
                            <h2 class="line-clamp-2 text-base font-extrabold text-[#1C1917]">
                                {{ item.title }}
                            </h2>
                            <p v-if="item.period" class="text-[11px] font-bold text-[#065F46]">
                                {{ item.period.name }}
                            </p>
                            <p v-if="item.description" class="line-clamp-2 text-xs leading-relaxed text-[#57534E]">
                                {{ item.description }}
                            </p>
                            <div class="space-y-1 pt-1 text-xs text-[#57534E]">
                                <p class="flex items-center gap-1.5 tabular-nums">
                                    <CalendarDays class="h-3.5 w-3.5 shrink-0 text-[#065F46]" />
                                    {{ formatDate(item.start_date) }}
                                    <template v-if="item.end_date">– {{ formatDate(item.end_date) }}</template>
                                </p>
                                <p v-if="item.location" class="flex items-center gap-1.5">
                                    <MapPin class="h-3.5 w-3.5 shrink-0 text-[#78716C]" />
                                    <span class="truncate">{{ item.location }}</span>
                                </p>
                                <p v-if="item.sessions_count > 0" class="flex items-center gap-1.5 tabular-nums">
                                    <Layers class="h-3.5 w-3.5 shrink-0 text-[#D97706]" />
                                    {{ item.sessions_count }} Sesi Rundown
                                </p>
                            </div>
                        </div>

                        <Link
                            :href="`/kegiatan/${item.slug}`"
                            class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-4 text-xs font-bold text-[#065F46] transition hover:bg-[#D1FAE5]"
                        >
                            Lihat Detail Acara
                            <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>
                </article>
            </div>

            <!-- Pagination -->
            <div
                v-if="events.links.length > 3"
                class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E7E5E4] bg-white px-5 py-3 text-xs"
            >
                <p class="text-[#57534E] tabular-nums">
                    Menampilkan {{ events.from ?? 0 }}–{{ events.to ?? 0 }} dari {{ events.total }} event
                </p>
                <div class="flex flex-wrap gap-1">
                    <template v-for="(link, i) in events.links" :key="i">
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
    </PublicLayout>
</template>