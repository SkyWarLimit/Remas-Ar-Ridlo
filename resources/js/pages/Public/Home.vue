<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    CalendarClock,
    CalendarDays,
    HeartHandshake,
    Info,
    MapPin,
    RefreshCw,
    Sparkles,
    Users,
    Wallet,
    Wheat,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import {
    eventCategoryLabel,
    formatDate,
    formatDateTime,
    formatKg,
    formatRupiah,
    scheduleTypeLabel,
} from '@/lib/format';

interface BoardItem {
    category: string;
    category_label: string;
    payment_medium: 'beras' | 'uang';
    qty: number | null;
    rice_kg: number | null;
    cash_amount: number | null;
}

interface BoardRecent {
    id: number;
    display_name: string;
    display_address: string | null;
    verified_at: string | null;
    items: BoardItem[];
}

interface CategorySummary {
    label: string;
    qty: number;
    rice_kg: number;
    cash_amount: number;
}

interface BoardSummary {
    period: { id: number; name: string };
    show_muzakki_list?: boolean;
    total_transactions: number;
    total_fitrah_jiwa: number;
    total_rice_kg: number;
    total_cash_amount: number;
    by_category: Record<string, CategorySummary>;
    recent: BoardRecent[];
    generated_at: string;
}

interface ScheduleItem {
    id: number;
    schedule_type: string;
    event_date: string;
    start_time: string | null;
    speaker_name: string | null;
    topic: string | null;
    location: string | null;
    poster_path: string | null;
}

interface EventItem {
    id: number;
    title: string;
    slug: string;
    event_category: string;
    start_date: string;
    end_date: string | null;
    location: string | null;
    poster_path: string | null;
}

const props = defineProps<{
    orgProfile: {
        organization_name?: string;
        mosque_name?: string;
        address?: string;
        whatsapp_committee?: string;
    };
    selfService: {
        zakat_enabled: boolean;
        zakat_rice_enabled?: boolean;
        takjil_enabled: boolean;
    };
    period: {
        id: number;
        name: string;
        start_date: string | null;
        end_date: string | null;
        settings: Record<string, number> | null;
    } | null;
    board: BoardSummary | null;
    upcomingSchedules: ScheduleItem[];
    upcomingEvents: EventItem[];
}>();

const liveBoard = ref<BoardSummary | null>(props.board);
const isRefreshing = ref(false);
let pollTimer: ReturnType<typeof setInterval> | null = null;

watch(
    () => props.board,
    (val) => {
        liveBoard.value = val;
    },
);

const categoryOrder = ['zakat_fitrah', 'zakat_mal', 'fidyah', 'infaq', 'sedekah'];

const categoryCards = computed(() => {
    if (!liveBoard.value) return [];
    return categoryOrder
        .filter((key) => liveBoard.value?.by_category[key])
        .map((key) => ({
            key,
            ...liveBoard.value!.by_category[key],
        }));
});

const showMuzakkiList = computed(() => liveBoard.value?.show_muzakki_list !== false);

const fetchBoard = async () => {
    if (!props.board || isRefreshing.value) return;
    isRefreshing.value = true;
    try {
        const res = await fetch('/papan-zakat/data', {
            headers: { Accept: 'application/json' },
        });
        if (!res.ok) return;
        const json = await res.json();
        if (json.enabled && json.data) {
            liveBoard.value = json.data;
        }
    } catch {
        // Diamkan agar tampilan lama tetap terbaca jika koneksi sempat putus
    } finally {
        isRefreshing.value = false;
    }
};

const formatItemAmount = (item: BoardItem): string => {
    return item.payment_medium === 'beras' ? formatKg(item.rice_kg) : formatRupiah(item.cash_amount);
};

onMounted(() => {
    if (props.board) {
        pollTimer = setInterval(() => {
            if (typeof document !== 'undefined' && !document.hidden) {
                fetchBoard();
            }
        }, 30000);
    }
});

onUnmounted(() => {
    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
});
</script>

<template>
    <PublicLayout>
        <Head :title="`Beranda — ${orgProfile.organization_name || 'Remas Ar-Ridlo'}`" />

        <div class="space-y-8">
            <!-- Hero Banner -->
            <section class="bg-hero-remas relative overflow-hidden rounded-3xl px-6 py-9 text-white shadow-sm sm:px-10 sm:py-12">
                <div class="hero-pattern-overlay pointer-events-none absolute inset-0" />
                <div class="relative z-10 max-w-2xl space-y-5">
                    <div class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-1 text-xs font-semibold backdrop-blur-sm">
                        <span class="h-2 w-2 rounded-full bg-[#F59E0B]" />
                        <span>{{ period?.name ?? (orgProfile.mosque_name || 'Masjid Ar-Ridlo') }}</span>
                    </div>

                    <div class="space-y-2">
                        <h1 class="text-2xl leading-tight font-extrabold tracking-tight sm:text-4xl">
                            Layanan Zakat, Takjil &amp; Informasi {{ orgProfile.mosque_name || 'Masjid Ar-Ridlo' }}
                        </h1>
                        <p class="max-w-xl text-sm leading-relaxed text-emerald-50/90 sm:text-base">
                            Pantau rekap penerimaan zakat secara transparan, ajukan zakat atau donasi mandiri, dan cek ketersediaan slot takjil Ramadan langsung dari satu portal.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-3 pt-1">
                        <Link
                            href="/ajukan-zakat"
                            class="btn-amber inline-flex min-h-11 items-center gap-2 rounded-xl px-5 py-2.5 text-sm font-bold shadow-sm transition"
                        >
                            <HeartHandshake class="h-4 w-4" />
                            Ajukan Zakat / Donasi
                        </Link>
                        <Link
                            href="/jadwal-takjil"
                            class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-white/35 bg-white/10 px-5 py-2.5 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/20"
                        >
                            <CalendarDays class="h-4 w-4" />
                            Lihat Jadwal Takjil
                        </Link>
                    </div>
                </div>
            </section>

            <!-- Papan Rekap Zakat Live -->
            <section v-if="liveBoard" class="space-y-5">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2.5">
                            <h2 class="text-xl font-extrabold tracking-tight text-[#1C1917]">
                                Papan Rekap Zakat Live
                            </h2>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-0.5 text-xs font-semibold text-[#065F46]">
                                <span class="h-2 w-2 animate-pulse rounded-full bg-[#059669]" />
                                Live • Terverifikasi
                            </span>
                        </div>
                        <p class="text-xs text-[#57534E]">
                            Pembaruan terakhir: {{ formatDateTime(liveBoard.generated_at) }}
                        </p>
                    </div>

                    <button
                        type="button"
                        class="inline-flex w-fit items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3.5 py-2 text-xs font-semibold text-[#57534E] transition hover:border-[#065F46]/40 hover:text-[#065F46] disabled:opacity-60"
                        :disabled="isRefreshing"
                        @click="fetchBoard"
                    >
                        <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': isRefreshing }" />
                        Segarkan
                    </button>
                </div>

                <!-- Strictly Separated Rice & Cash KPI Cards -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="card-rice flex items-center justify-between rounded-2xl p-5 sm:p-6">
                        <div class="space-y-1">
                            <p class="text-xs font-bold tracking-wide text-[#B45309] uppercase">Total Beras</p>
                            <p class="text-3xl font-extrabold tracking-tight text-[#1C1917] tabular-nums sm:text-4xl">
                                {{ formatKg(liveBoard.total_rice_kg) }}
                            </p>
                            <p class="text-xs text-[#57534E]">Akumulasi seluruh setoran beras sah</p>
                        </div>
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#FEF3C7] text-[#D97706]">
                            <Wheat class="h-6 w-6" />
                        </div>
                    </div>

                    <div class="card-cash flex items-center justify-between rounded-2xl p-5 sm:p-6">
                        <div class="space-y-1">
                            <p class="text-xs font-bold tracking-wide text-[#065F46] uppercase">Total Uang</p>
                            <p class="text-3xl font-extrabold tracking-tight text-[#1C1917] tabular-nums sm:text-4xl">
                                {{ formatRupiah(liveBoard.total_cash_amount) }}
                            </p>
                            <p class="text-xs text-[#57534E]">Akumulasi seluruh setoran uang sah</p>
                        </div>
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#D1FAE5] text-[#065F46]">
                            <Wallet class="h-6 w-6" />
                        </div>
                    </div>
                </div>

                <!-- Slim Summary Strip -->
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-[#E7E5E4] bg-white px-5 py-3 text-sm">
                    <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 font-semibold text-[#1C1917] tabular-nums">
                        <span class="inline-flex items-center gap-1.5">
                            <Users class="h-4 w-4 text-[#065F46]" />
                            Total Fitrah: {{ liveBoard.total_fitrah_jiwa }} Jiwa
                        </span>
                        <span class="text-[#D6D3D1]">•</span>
                        <span>{{ liveBoard.total_transactions }} Transaksi Sah</span>
                    </div>
                    <p class="text-xs text-[#57534E]">
                        Otomatis diperbarui tiap 30 detik
                    </p>
                </div>

                <!-- Category Breakdown Chips -->
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <div
                        v-for="cat in categoryCards"
                        :key="cat.key"
                        class="rounded-2xl border border-[#E7E5E4] bg-white p-4"
                    >
                        <p class="text-xs font-bold text-[#57534E]">{{ cat.label }}</p>
                        <div class="mt-2 space-y-1 text-sm font-bold text-[#1C1917] tabular-nums">
                            <p v-if="cat.rice_kg > 0 || (cat.rice_kg === 0 && cat.cash_amount === 0)" class="text-[#B45309]">
                                {{ formatKg(cat.rice_kg) }}
                            </p>
                            <p v-if="cat.cash_amount > 0 || (cat.rice_kg === 0 && cat.cash_amount === 0)" class="text-[#065F46]">
                                {{ formatRupiah(cat.cash_amount) }}
                            </p>
                        </div>
                        <p v-if="cat.qty > 0" class="mt-1 text-[11px] font-medium text-[#78716C] tabular-nums">
                            {{ cat.qty }} {{ cat.key === 'fidyah' ? 'hari' : 'jiwa' }}
                        </p>
                    </div>
                </div>

                <!-- Recent Verified Muzakki (Privacy-Safe) -->
                <div v-if="showMuzakkiList" class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white">
                    <div class="flex flex-col justify-between gap-2 border-b border-[#E7E5E4] px-5 py-4 sm:flex-row sm:items-center">
                        <h3 class="text-base font-bold text-[#1C1917]">Daftar Muzakki Terbaru</h3>
                        <p class="inline-flex items-center gap-1.5 text-xs text-[#57534E]">
                            <Info class="h-3.5 w-3.5 shrink-0 text-[#065F46]" />
                            Nama atau alamat disamarkan sesuai pilihan privasi muzakki
                        </p>
                    </div>

                    <div v-if="liveBoard.recent.length === 0" class="px-5 py-12 text-center">
                        <HeartHandshake class="mx-auto mb-2 h-8 w-8 text-[#A8A29E]" />
                        <p class="text-sm font-semibold text-[#57534E]">Belum ada transaksi terverifikasi pada periode ini.</p>
                    </div>

                    <!-- Desktop Table -->
                    <div v-else class="hidden overflow-x-auto md:block">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-[#E7E5E4] bg-[#FAFAF9] text-xs font-bold text-[#57534E] uppercase">
                                <tr>
                                    <th class="px-5 py-3">Nama / Hamba Allah</th>
                                    <th class="px-5 py-3">Rincian Setoran</th>
                                    <th class="px-5 py-3">Status</th>
                                    <th class="px-5 py-3 text-right">Waktu Verifikasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E7E5E4]">
                                <tr v-for="tx in liveBoard.recent" :key="tx.id" class="hover:bg-[#FAFAF9]/70">
                                    <td class="px-5 py-3.5">
                                        <p class="font-semibold text-[#1C1917]">{{ tx.display_name }}</p>
                                        <p
                                            v-if="tx.display_address"
                                            class="mt-0.5 flex items-center gap-1 text-xs font-normal text-[#78716C]"
                                        >
                                            <MapPin class="h-3 w-3 shrink-0" />
                                            <span>{{ tx.display_address }}</span>
                                        </p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex flex-wrap gap-1.5">
                                            <span
                                                v-for="(item, idx) in tx.items"
                                                :key="idx"
                                                class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold tabular-nums"
                                                :class="
                                                    item.payment_medium === 'beras'
                                                        ? 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]'
                                                        : 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]'
                                                "
                                            >
                                                <span>{{ item.category_label }}</span>
                                                <span v-if="item.qty">({{ item.qty }})</span>
                                                <span>• {{ formatItemAmount(item) }}</span>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <StatusBadge value="verified" />
                                    </td>
                                    <td class="px-5 py-3.5 text-right text-xs font-medium text-[#57534E] tabular-nums">
                                        {{ formatDateTime(tx.verified_at) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Stacked List -->
                    <div v-if="liveBoard.recent.length > 0" class="divide-y divide-[#E7E5E4] md:hidden">
                        <div v-for="tx in liveBoard.recent" :key="tx.id" class="space-y-2 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-bold text-[#1C1917]">{{ tx.display_name }}</p>
                                    <p
                                        v-if="tx.display_address"
                                        class="mt-0.5 flex items-center gap-1 text-xs text-[#78716C]"
                                    >
                                        <MapPin class="h-3 w-3 shrink-0" />
                                        <span class="truncate">{{ tx.display_address }}</span>
                                    </p>
                                </div>
                                <StatusBadge value="verified" />
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                <span
                                    v-for="(item, idx) in tx.items"
                                    :key="idx"
                                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold tabular-nums"
                                    :class="
                                        item.payment_medium === 'beras'
                                            ? 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]'
                                            : 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]'
                                    "
                                >
                                    {{ item.category_label }}<span v-if="item.qty"> ({{ item.qty }})</span> • {{ formatItemAmount(item) }}
                                </span>
                            </div>
                            <p class="text-[11px] text-[#78716C] tabular-nums">{{ formatDateTime(tx.verified_at) }}</p>
                        </div>
                    </div>
                </div>

                <!-- Notice when muzakki list hidden by admin -->
                <div
                    v-else
                    class="flex items-center gap-2 rounded-2xl border border-[#E7E5E4] bg-white px-5 py-3.5 text-xs text-[#57534E]"
                >
                    <Info class="h-4 w-4 shrink-0 text-[#065F46]" />
                    <span>Daftar rincian nama muzakki sedang disembunyikan sementara oleh panitia. Total penerimaan tetap diperbarui secara langsung.</span>
                </div>
            </section>

            <!-- Info When Board Disabled / No Period -->
            <section v-else class="rounded-2xl border border-[#E7E5E4] bg-white p-8 text-center">
                <HeartHandshake class="mx-auto mb-2 h-8 w-8 text-[#065F46]" />
                <h2 class="text-base font-bold text-[#1C1917]">Papan Rekap Zakat Sedang Tidak Ditampilkan</h2>
                <p class="mt-1 text-sm text-[#57534E]">
                    Silakan pantau kembali saat periode penerimaan aktif atau hubungi panitia {{ orgProfile.mosque_name || 'Masjid Ar-Ridlo' }}.
                </p>
            </section>

            <!-- Upcoming Routine Schedules & Events -->
            <section
                v-if="upcomingSchedules.length > 0 || upcomingEvents.length > 0"
                class="grid gap-6 lg:grid-cols-2"
            >
                <div v-if="upcomingSchedules.length > 0" class="rounded-2xl border border-[#E7E5E4] bg-white p-5">
                    <div class="mb-4 flex items-center gap-2">
                        <CalendarClock class="h-5 w-5 text-[#065F46]" />
                        <h3 class="text-base font-bold text-[#1C1917]">Jadwal Kajian &amp; Khatib Mendatang</h3>
                    </div>
                    <div class="space-y-3">
                        <div
                            v-for="schedule in upcomingSchedules"
                            :key="schedule.id"
                            class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-xs font-bold text-[#065F46]">
                                    {{ scheduleTypeLabel(schedule.schedule_type) }}
                                </p>
                                <span class="text-xs font-semibold text-[#57534E] tabular-nums">
                                    {{ formatDate(schedule.event_date) }}
                                    <template v-if="schedule.start_time">• {{ schedule.start_time.slice(0, 5) }}</template>
                                </span>
                            </div>
                            <p v-if="schedule.topic" class="mt-1 text-sm font-bold text-[#1C1917]">{{ schedule.topic }}</p>
                            <p v-if="schedule.speaker_name" class="mt-0.5 text-xs text-[#57534E]">
                                Pemateri: {{ schedule.speaker_name }}
                            </p>
                        </div>
                    </div>
                </div>

                <div v-if="upcomingEvents.length > 0" class="rounded-2xl border border-[#E7E5E4] bg-white p-5">
                    <div class="mb-4 flex items-center gap-2">
                        <Sparkles class="h-5 w-5 text-[#D97706]" />
                        <h3 class="text-base font-bold text-[#1C1917]">Agenda &amp; Event Masjid</h3>
                    </div>
                    <div class="space-y-3">
                        <div
                            v-for="event in upcomingEvents"
                            :key="event.id"
                            class="flex gap-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5"
                        >
                            <img
                                v-if="event.poster_path"
                                :src="`/storage/${event.poster_path}`"
                                :alt="event.title"
                                class="h-16 w-16 shrink-0 rounded-lg object-cover"
                            />
                            <div class="min-w-0 flex-1">
                                <span class="text-[11px] font-bold text-[#B45309] uppercase">
                                    {{ eventCategoryLabel(event.event_category) }}
                                </span>
                                <p class="truncate text-sm font-bold text-[#1C1917]">{{ event.title }}</p>
                                <p class="mt-0.5 flex items-center gap-1.5 text-xs text-[#57534E] tabular-nums">
                                    <span>{{ formatDate(event.start_date) }}</span>
                                    <span v-if="event.location" class="inline-flex items-center gap-0.5 truncate">
                                        • <MapPin class="h-3 w-3 shrink-0" /> {{ event.location }}
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </PublicLayout>
</template>