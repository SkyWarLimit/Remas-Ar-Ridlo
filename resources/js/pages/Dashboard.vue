<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowRight,
    BarChart3,
    CalendarClock,
    CalendarDays,
    CalendarRange,
    Clock,
    FileText,
    HeartHandshake,
    Layers,
    MapPin,
    Plus,
    Sparkles,
    Users,
    Wallet,
    Wheat,
} from 'lucide-vue-next';
import { computed } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import {
    eventCategoryLabel,
    formatDate,
    formatDateTime,
    formatKg,
    formatRupiah,
    roleLabel,
    scheduleTypeLabel,
} from '@/lib/format';

interface RecentItem {
    category: string;
    category_label: string;
    payment_medium: 'beras' | 'uang';
    qty: number | null;
    rice_kg: number | null;
    cash_amount: number | null;
}

interface RecentZakat {
    id: number;
    display_name: string;
    verified_at: string | null;
    items: RecentItem[];
}

interface ZakatKpis {
    total_rice_kg: number;
    total_cash_amount: number;
    total_fitrah_jiwa: number;
    verified_zakat_count: number;
    pending_zakat_count: number;
    pending_takjil_count: number;
    verified_takjil_count: number;
}

interface QurbanTypeSummary {
    label: string;
    count: number;
    slots_capacity: number;
    slots_filled: number;
}

interface QurbanKpis {
    total_animals: number;
    total_slots_capacity: number;
    total_slots_filled: number;
    total_participants: number;
    slaughtered_count: number;
    distributed_count: number;
    pending_submissions_count: number;
    by_type?: Record<string, QurbanTypeSummary>;
    by_status?: Record<string, { label: string; count: number }>;
}

interface PeriodSummaryRef {
    id: number;
    name: string;
    is_active: boolean;
}

interface SchedulePreview {
    id: number;
    schedule_type: string;
    event_date: string | null;
    start_time: string | null;
    speaker_name: string | null;
    topic: string | null;
    location: string | null;
    status: string;
}

interface EventPreview {
    id: number;
    title: string;
    event_category: string;
    start_date: string | null;
    end_date: string | null;
    location: string | null;
    status: string;
}

const props = defineProps<{
    period: {
        id: number;
        name: string;
        type?: string | null;
        settings: Record<string, any> | null;
    } | null;
    visibility?: {
        show_zakat_takjil: boolean;
        show_qurban: boolean;
        show_agenda: boolean;
    };
    zakatPeriod?: PeriodSummaryRef | null;
    qurbanPeriod?: PeriodSummaryRef | null;
    kpis: ZakatKpis;
    zakatKpis?: ZakatKpis | null;
    qurbanKpis?: QurbanKpis | null;
    recentZakat: RecentZakat[];
    upcomingSchedules?: SchedulePreview[];
    upcomingEvents?: EventPreview[];
    userRole: string;
}>();

const isAdmin = computed(() => props.userRole === 'system_admin');
const canOperate = computed(() => props.userRole === 'operator' || props.userRole === 'system_admin');

const showZakatTakjil = computed(() => {
    if (props.visibility) return props.visibility.show_zakat_takjil;
    return isAdmin.value || props.period?.type === 'ramadan' || !props.period?.type;
});

const showQurban = computed(() => {
    if (props.visibility) return props.visibility.show_qurban;
    return isAdmin.value || props.period?.type === 'idul_adha';
});

const showAgenda = computed(() => props.visibility?.show_agenda !== false);

const activeZakatKpis = computed<ZakatKpis | null>(() => {
    if (props.zakatKpis !== undefined) return props.zakatKpis;
    return props.kpis;
});

const schedules = computed(() => props.upcomingSchedules ?? []);
const events = computed(() => props.upcomingEvents ?? []);

const qurbanTypeCards = computed(() => {
    const byType = props.qurbanKpis?.by_type;
    if (!byType) return [];
    return ['sapi', 'kambing', 'domba']
        .filter((key) => byType[key])
        .map((key) => ({ key, ...byType[key] }));
});

const qurbanProgressPercent = (used: number, max: number): number => {
    if (max <= 0) return 0;
    return Math.min(100, Math.round((used / max) * 100));
};

const formatItemAmount = (item: RecentItem): string => {
    return item.payment_medium === 'beras' ? formatKg(item.rice_kg) : formatRupiah(item.cash_amount);
};
</script>

<template>
    <StaffLayout title="Dashboard Pengurus">
        <Head title="Dashboard Pengurus — Remas Ar-Ridlo" />

        <div class="space-y-6">
            <!-- Header Greeting & Period Status -->
            <section class="bg-hero-remas relative overflow-hidden rounded-3xl px-6 py-6 text-white shadow-sm sm:px-8 sm:py-7">
                <div class="hero-pattern-overlay pointer-events-none absolute inset-0" />
                <div class="relative z-10 flex flex-col justify-between gap-5 lg:flex-row lg:items-center">
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                v-if="period"
                                class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-semibold backdrop-blur-sm"
                            >
                                <span
                                    class="h-2 w-2 rounded-full"
                                    :class="period.type === 'idul_adha' ? 'bg-[#34D399]' : 'bg-[#F59E0B]'"
                                />
                                {{ period.name }} • Aktif
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center gap-1.5 rounded-full border border-[#FDE68A]/50 bg-[#FFFBEB]/15 px-3 py-1 text-xs font-semibold"
                            >
                                <AlertCircle class="h-3.5 w-3.5 text-[#FCD34D]" />
                                Belum Ada Periode Aktif
                            </span>
                            <span class="rounded-full bg-black/15 px-2.5 py-1 text-[11px] font-semibold text-emerald-50">
                                {{ roleLabel(userRole) }}
                            </span>
                        </div>
                        <h2 class="text-xl font-extrabold tracking-tight sm:text-2xl">
                            Ringkasan Operasional Hari Ini
                        </h2>
                        <p class="max-w-xl text-xs text-emerald-50/90 sm:text-sm">
                            <template v-if="isAdmin">
                                Tampilan menyeluruh System Admin: Zakat &amp; Takjil, Qurban, serta preview Jadwal Rutin dan Event dalam satu layar.
                            </template>
                            <template v-else-if="showQurban && !showZakatTakjil">
                                Pantau hewan qurban, progres slot patungan, pengajuan shohibul qurban, serta agenda masjid pada periode aktif.
                            </template>
                            <template v-else-if="showZakatTakjil && !showQurban">
                                Pantau akumulasi beras &amp; uang secara terpisah, antrean verifikasi zakat &amp; takjil, serta agenda masjid pada periode aktif.
                            </template>
                            <template v-else>
                                Belum ada periode musiman aktif saat ini. Anda tetap dapat memantau jadwal rutin dan agenda event masjid.
                            </template>
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2.5">
                        <template v-if="canOperate">
                            <Link
                                v-if="showZakatTakjil && zakatPeriod"
                                href="/zakat?tab=input"
                                class="btn-amber inline-flex min-h-11 items-center gap-1.5 rounded-xl px-4 py-2 text-sm font-bold shadow-sm transition"
                            >
                                <Plus class="h-4 w-4" />
                                Input Zakat Walk-In
                            </Link>
                            <Link
                                v-if="showZakatTakjil && zakatPeriod"
                                href="/zakat?status=pending"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-white/30 bg-white/10 px-4 py-2 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/20"
                            >
                                <Clock class="h-4 w-4" />
                                Antrean ({{ activeZakatKpis?.pending_zakat_count ?? 0 }})
                            </Link>
                            <Link
                                v-if="showQurban && qurbanPeriod"
                                href="/qurban/pengajuan"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-xl px-4 py-2 text-sm font-bold shadow-sm transition"
                                :class="
                                    !showZakatTakjil || !zakatPeriod
                                        ? 'btn-amber'
                                        : 'border border-white/30 bg-white/10 font-semibold text-white backdrop-blur-sm hover:bg-white/20'
                                "
                            >
                                <Layers class="h-4 w-4" />
                                Pengajuan Qurban ({{ qurbanKpis?.pending_submissions_count ?? 0 }})
                            </Link>
                            <Link
                                href="/surat"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-white/30 bg-white/10 px-4 py-2 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/20"
                            >
                                <FileText class="h-4 w-4" />
                                Buat Surat
                            </Link>
                        </template>
                        <template v-else>
                            <Link
                                href="/laporan"
                                class="btn-amber inline-flex min-h-11 items-center gap-1.5 rounded-xl px-4 py-2 text-sm font-bold shadow-sm transition"
                            >
                                <BarChart3 class="h-4 w-4" />
                                Buka Laporan
                            </Link>
                            <Link
                                v-if="showQurban"
                                href="/qurban"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-white/30 bg-white/10 px-4 py-2 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/20"
                            >
                                Lihat Qurban
                            </Link>
                            <Link
                                v-else-if="showZakatTakjil"
                                href="/zakat"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-white/30 bg-white/10 px-4 py-2 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/20"
                            >
                                Lihat Buku Besar
                            </Link>
                        </template>
                    </div>
                </div>
            </section>

            <!-- Neutral Off-Season Banner (Operator / Pengawas) -->
            <section
                v-if="!showZakatTakjil && !showQurban"
                class="rounded-2xl border border-[#E7E5E4] bg-white p-8 text-center"
            >
                <CalendarRange class="mx-auto mb-2.5 h-8 w-8 text-[#065F46]" />
                <h3 class="text-base font-bold text-[#1C1917]">Di Luar Periode Musiman Aktif</h3>
                <p class="mx-auto mt-1 max-w-lg text-sm text-[#57534E]">
                    Modul Zakat, Takjil, maupun Qurban akan otomatis tampil di dashboard ini saat System Admin mengaktifkan periode Ramadan atau Idul Adha.
                </p>
                <div class="mt-4 flex flex-wrap justify-center gap-2.5">
                    <Link
                        href="/jadwal-rutin"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-4 text-xs font-bold text-[#065F46] hover:bg-[#D1FAE5]"
                    >
                        <CalendarClock class="h-4 w-4" />
                        Kelola Jadwal Rutin
                    </Link>
                    <Link
                        href="/event"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-4 text-xs font-semibold text-[#1C1917] hover:bg-[#F5F5F4]"
                    >
                        <Sparkles class="h-4 w-4 text-[#D97706]" />
                        Kelola Event
                    </Link>
                </div>
            </section>

            <!-- SECTION: Zakat & Takjil (Ramadan / System Admin) -->
            <section v-if="showZakatTakjil" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <HeartHandshake class="h-5 w-5 text-[#065F46]" />
                        <h3 class="text-lg font-extrabold tracking-tight text-[#1C1917]">Zakat &amp; Takjil</h3>
                        <span
                            v-if="zakatPeriod"
                            class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold"
                            :class="
                                zakatPeriod.is_active
                                    ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]'
                                    : 'border-[#E7E5E4] bg-[#F5F5F4] text-[#57534E]'
                            "
                        >
                            {{ zakatPeriod.name }}{{ zakatPeriod.is_active ? ' • Aktif' : ' • Arsip Periode' }}
                        </span>
                    </div>
                    <Link
                        href="/zakat"
                        class="inline-flex items-center gap-1 text-xs font-bold text-[#065F46] hover:underline"
                    >
                        Kelola Zakat <ArrowRight class="h-3.5 w-3.5" />
                    </Link>
                </div>

                <div v-if="!activeZakatKpis" class="rounded-2xl border border-[#E7E5E4] bg-white p-8 text-center">
                    <HeartHandshake class="mx-auto mb-2 h-8 w-8 text-[#A8A29E]" />
                    <p class="text-sm font-semibold text-[#57534E]">Belum ada periode Ramadan yang tercatat.</p>
                    <Link
                        v-if="isAdmin"
                        href="/periode"
                        class="btn-emerald mt-3 inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold"
                    >
                        Buat Periode Ramadan
                    </Link>
                </div>

                <template v-else>
                    <!-- Strictly Separated Rice & Cash KPIs -->
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="card-rice flex items-center justify-between rounded-2xl p-5">
                            <div class="space-y-1">
                                <p class="text-xs font-bold tracking-wide text-[#B45309] uppercase">Total Beras (Sah)</p>
                                <p class="text-3xl font-extrabold tracking-tight text-[#1C1917] tabular-nums">
                                    {{ formatKg(activeZakatKpis.total_rice_kg) }}
                                </p>
                                <p class="text-xs text-[#57534E]">Hanya transaksi berstatus Terverifikasi</p>
                            </div>
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#FEF3C7] text-[#D97706]">
                                <Wheat class="h-6 w-6" />
                            </div>
                        </div>

                        <div class="card-cash flex items-center justify-between rounded-2xl p-5">
                            <div class="space-y-1">
                                <p class="text-xs font-bold tracking-wide text-[#065F46] uppercase">Total Uang (Sah)</p>
                                <p class="text-3xl font-extrabold tracking-tight text-[#1C1917] tabular-nums">
                                    {{ formatRupiah(activeZakatKpis.total_cash_amount) }}
                                </p>
                                <p class="text-xs text-[#57534E]">Hanya transaksi berstatus Terverifikasi</p>
                            </div>
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#D1FAE5] text-[#065F46]">
                                <Wallet class="h-6 w-6" />
                            </div>
                        </div>
                    </div>

                    <!-- Operational Counters -->
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <Link
                            href="/zakat?status=pending"
                            class="group rounded-2xl border bg-white p-4 transition hover:border-[#D97706]/60"
                            :class="activeZakatKpis.pending_zakat_count > 0 ? 'border-[#FDE68A] bg-[#FFFBEB]/40' : 'border-[#E7E5E4]'"
                        >
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-bold text-[#57534E]">Pending Zakat</p>
                                <Clock
                                    class="h-4 w-4"
                                    :class="activeZakatKpis.pending_zakat_count > 0 ? 'text-[#D97706]' : 'text-[#A8A29E]'"
                                />
                            </div>
                            <p class="mt-2 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                                {{ activeZakatKpis.pending_zakat_count }}
                            </p>
                            <p class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-[#B45309] group-hover:underline">
                                Cek antrean <ArrowRight class="h-3 w-3" />
                            </p>
                        </Link>

                        <Link
                            href="/takjil?status=pending"
                            class="group rounded-2xl border bg-white p-4 transition hover:border-[#D97706]/60"
                            :class="activeZakatKpis.pending_takjil_count > 0 ? 'border-[#FDE68A] bg-[#FFFBEB]/40' : 'border-[#E7E5E4]'"
                        >
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-bold text-[#57534E]">Pending Takjil</p>
                                <CalendarDays
                                    class="h-4 w-4"
                                    :class="activeZakatKpis.pending_takjil_count > 0 ? 'text-[#D97706]' : 'text-[#A8A29E]'"
                                />
                            </div>
                            <p class="mt-2 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                                {{ activeZakatKpis.pending_takjil_count }}
                            </p>
                            <p class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-[#B45309] group-hover:underline">
                                Verifikasi slot <ArrowRight class="h-3 w-3" />
                            </p>
                        </Link>

                        <div class="rounded-2xl border border-[#E7E5E4] bg-white p-4">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-bold text-[#57534E]">Fitrah Tercatat</p>
                                <Users class="h-4 w-4 text-[#065F46]" />
                            </div>
                            <p class="mt-2 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                                {{ activeZakatKpis.total_fitrah_jiwa }}
                            </p>
                            <p class="mt-1 text-xs text-[#78716C] tabular-nums">
                                Jiwa dari {{ activeZakatKpis.verified_zakat_count }} transaksi sah
                            </p>
                        </div>

                        <Link
                            href="/takjil?status=verified"
                            class="group rounded-2xl border border-[#E7E5E4] bg-white p-4 transition hover:border-[#065F46]/40"
                        >
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-bold text-[#57534E]">Takjil Terverifikasi</p>
                                <HeartHandshake class="h-4 w-4 text-[#065F46]" />
                            </div>
                            <p class="mt-2 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                                {{ activeZakatKpis.verified_takjil_count }}
                            </p>
                            <p class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-[#065F46] group-hover:underline">
                                Lihat kalender <ArrowRight class="h-3 w-3" />
                            </p>
                        </Link>
                    </div>

                    <!-- Recent Verified Zakat -->
                    <div class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white">
                        <div class="flex items-center justify-between border-b border-[#E7E5E4] px-5 py-4">
                            <div>
                                <h4 class="text-base font-bold text-[#1C1917]">Transaksi Zakat Sah Terbaru</h4>
                                <p class="text-xs text-[#57534E]">Menampilkan 5 transaksi terverifikasi terakhir.</p>
                            </div>
                            <Link
                                href="/zakat"
                                class="inline-flex items-center gap-1 text-xs font-bold text-[#065F46] hover:underline"
                            >
                                Semua Zakat <ArrowRight class="h-3.5 w-3.5" />
                            </Link>
                        </div>

                        <div v-if="recentZakat.length === 0" class="px-5 py-12 text-center">
                            <HeartHandshake class="mx-auto mb-2 h-8 w-8 text-[#A8A29E]" />
                            <p class="text-sm font-semibold text-[#57534E]">Belum ada transaksi zakat terverifikasi.</p>
                            <Link
                                v-if="canOperate"
                                href="/zakat?tab=input"
                                class="btn-emerald mt-3 inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold"
                            >
                                <Plus class="h-3.5 w-3.5" />
                                Input Transaksi Pertama
                            </Link>
                        </div>

                        <div v-else class="divide-y divide-[#E7E5E4]">
                            <div
                                v-for="tx in recentZakat"
                                :key="tx.id"
                                class="flex flex-col justify-between gap-3 px-5 py-4 sm:flex-row sm:items-center"
                            >
                                <div class="space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <Link
                                            :href="`/zakat/${tx.id}`"
                                            class="text-sm font-bold text-[#1C1917] hover:text-[#065F46] hover:underline"
                                        >
                                            {{ tx.display_name }}
                                        </Link>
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
                                </div>
                                <div class="flex items-center justify-between gap-3 sm:flex-col sm:items-end sm:gap-1">
                                    <span class="text-xs font-medium text-[#78716C] tabular-nums">
                                        {{ formatDateTime(tx.verified_at) }}
                                    </span>
                                    <Link
                                        :href="`/zakat/${tx.id}`"
                                        class="text-xs font-bold text-[#065F46] hover:underline"
                                    >
                                        Lihat Detail
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </section>

            <!-- SECTION: Qurban (Idul Adha / System Admin) -->
            <section v-if="showQurban" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <Layers class="h-5 w-5 text-[#065F46]" />
                        <h3 class="text-lg font-extrabold tracking-tight text-[#1C1917]">Qurban</h3>
                        <span
                            v-if="qurbanPeriod"
                            class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold"
                            :class="
                                qurbanPeriod.is_active
                                    ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]'
                                    : 'border-[#E7E5E4] bg-[#F5F5F4] text-[#57534E]'
                            "
                        >
                            {{ qurbanPeriod.name }}{{ qurbanPeriod.is_active ? ' • Aktif' : ' • Arsip Periode' }}
                        </span>
                    </div>
                    <div class="flex items-center gap-3">
                        <Link
                            href="/qurban/pengajuan"
                            class="inline-flex items-center gap-1 text-xs font-bold text-[#B45309] hover:underline"
                        >
                            Antrean Pengajuan
                        </Link>
                        <Link
                            href="/qurban"
                            class="inline-flex items-center gap-1 text-xs font-bold text-[#065F46] hover:underline"
                        >
                            Kelola Qurban <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>
                </div>

                <div v-if="!qurbanKpis" class="rounded-2xl border border-[#E7E5E4] bg-white p-8 text-center">
                    <Layers class="mx-auto mb-2 h-8 w-8 text-[#A8A29E]" />
                    <p class="text-sm font-semibold text-[#57534E]">Belum ada periode Idul Adha yang tercatat.</p>
                    <Link
                        v-if="isAdmin"
                        href="/periode"
                        class="btn-emerald mt-3 inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold"
                    >
                        Buat Periode Idul Adha
                    </Link>
                </div>

                <template v-else>
                    <!-- Qurban Main KPIs -->
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="card-cash flex items-center justify-between rounded-2xl p-5">
                            <div class="space-y-1">
                                <p class="text-xs font-bold tracking-wide text-[#065F46] uppercase">Total Hewan Qurban</p>
                                <p class="text-3xl font-extrabold tracking-tight text-[#1C1917] tabular-nums">
                                    {{ qurbanKpis.total_animals }}
                                    <span class="text-lg font-bold text-[#57534E]">Ekor</span>
                                </p>
                                <p class="text-xs text-[#57534E]">
                                    {{ qurbanKpis.total_participants }} shohibul qurban tercatat
                                </p>
                            </div>
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#D1FAE5] text-[#065F46]">
                                <Layers class="h-6 w-6" />
                            </div>
                        </div>

                        <div class="card-rice space-y-2 rounded-2xl p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="space-y-1">
                                    <p class="text-xs font-bold tracking-wide text-[#B45309] uppercase">Progres Slot Patungan</p>
                                    <p class="text-3xl font-extrabold tracking-tight text-[#1C1917] tabular-nums">
                                        {{ qurbanKpis.total_slots_filled }}
                                        <span class="text-lg font-bold text-[#78716C]">/ {{ qurbanKpis.total_slots_capacity }}</span>
                                    </p>
                                </div>
                                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#FEF3C7] text-[#D97706]">
                                    <Users class="h-6 w-6" />
                                </div>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-white/80">
                                <div
                                    class="h-full rounded-full bg-[#D97706] transition-all"
                                    :style="{ width: `${qurbanProgressPercent(qurbanKpis.total_slots_filled, qurbanKpis.total_slots_capacity)}%` }"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Qurban Counters -->
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <Link
                            href="/qurban/pengajuan"
                            class="group rounded-2xl border bg-white p-4 transition hover:border-[#D97706]/60"
                            :class="qurbanKpis.pending_submissions_count > 0 ? 'border-[#FDE68A] bg-[#FFFBEB]/40' : 'border-[#E7E5E4]'"
                        >
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-bold text-[#57534E]">Pengajuan Pending</p>
                                <Clock
                                    class="h-4 w-4"
                                    :class="qurbanKpis.pending_submissions_count > 0 ? 'text-[#D97706]' : 'text-[#A8A29E]'"
                                />
                            </div>
                            <p class="mt-2 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                                {{ qurbanKpis.pending_submissions_count }}
                            </p>
                            <p class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-[#B45309] group-hover:underline">
                                Verifikasi pengajuan <ArrowRight class="h-3 w-3" />
                            </p>
                        </Link>

                        <div class="rounded-2xl border border-[#E7E5E4] bg-white p-4">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-bold text-[#57534E]">Shohibul Qurban</p>
                                <Users class="h-4 w-4 text-[#065F46]" />
                            </div>
                            <p class="mt-2 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                                {{ qurbanKpis.total_participants }}
                            </p>
                            <p class="mt-1 text-xs text-[#78716C]">Peserta tercatat pada hewan</p>
                        </div>

                        <div class="rounded-2xl border border-[#E7E5E4] bg-white p-4">
                            <p class="text-xs font-bold text-[#57534E]">Sudah Disembelih</p>
                            <p class="mt-2 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                                {{ qurbanKpis.slaughtered_count }}
                            </p>
                            <p class="mt-1 text-xs text-[#78716C]">Ekor hewan</p>
                        </div>

                        <div class="rounded-2xl border border-[#E7E5E4] bg-white p-4">
                            <p class="text-xs font-bold text-[#57534E]">Sudah Terdistribusi</p>
                            <p class="mt-2 text-2xl font-extrabold text-[#065F46] tabular-nums">
                                {{ qurbanKpis.distributed_count }}
                            </p>
                            <p class="mt-1 text-xs text-[#78716C]">Ekor hewan</p>
                        </div>
                    </div>

                    <!-- Breakdown per Jenis Hewan -->
                    <div v-if="qurbanTypeCards.length > 0" class="grid gap-3 sm:grid-cols-3">
                        <div
                            v-for="item in qurbanTypeCards"
                            :key="item.key"
                            class="rounded-2xl border border-[#E7E5E4] bg-white p-4"
                        >
                            <p class="text-xs font-bold text-[#57534E]">{{ item.label }}</p>
                            <p class="mt-1 text-xl font-extrabold text-[#1C1917] tabular-nums">
                                {{ item.count }} <span class="text-xs font-semibold text-[#78716C]">ekor</span>
                            </p>
                            <p class="mt-0.5 text-xs font-medium text-[#065F46] tabular-nums">
                                Slot: {{ item.slots_filled }} / {{ item.slots_capacity }} bagian
                            </p>
                        </div>
                    </div>
                </template>
            </section>

            <!-- SECTION: Preview Jadwal Rutin & Event (Always Shown) -->
            <section v-if="showAgenda" class="grid gap-6 lg:grid-cols-2">
                <!-- Preview Jadwal Rutin -->
                <div class="rounded-2xl border border-[#E7E5E4] bg-white p-5">
                    <div class="mb-4 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <CalendarClock class="h-5 w-5 text-[#065F46]" />
                            <h3 class="text-base font-bold text-[#1C1917]">Preview Jadwal Rutin</h3>
                        </div>
                        <Link
                            href="/jadwal-rutin"
                            class="inline-flex items-center gap-1 text-xs font-bold text-[#065F46] hover:underline"
                        >
                            Lihat Semua <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <div v-if="schedules.length === 0" class="rounded-xl border border-dashed border-[#E7E5E4] bg-[#FAFAF9] px-4 py-8 text-center">
                        <CalendarClock class="mx-auto mb-1.5 h-7 w-7 text-[#A8A29E]" />
                        <p class="text-xs font-semibold text-[#57534E]">Belum ada jadwal rutin tercatat.</p>
                    </div>

                    <div v-else class="space-y-3">
                        <div
                            v-for="schedule in schedules"
                            :key="schedule.id"
                            class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5"
                        >
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <p class="text-xs font-bold text-[#065F46]">
                                    {{ scheduleTypeLabel(schedule.schedule_type) }}
                                </p>
                                <StatusBadge :value="schedule.status" />
                            </div>
                            <p v-if="schedule.topic" class="mt-1 text-sm font-bold text-[#1C1917]">
                                {{ schedule.topic }}
                            </p>
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-[#57534E]">
                                <span v-if="schedule.event_date" class="font-semibold tabular-nums">
                                    {{ formatDate(schedule.event_date) }}
                                    <template v-if="schedule.start_time"> • {{ schedule.start_time.slice(0, 5) }}</template>
                                </span>
                                <span v-if="schedule.speaker_name">
                                    Pemateri: {{ schedule.speaker_name }}
                                </span>
                                <span v-if="schedule.location" class="inline-flex items-center gap-0.5">
                                    <MapPin class="h-3 w-3 shrink-0" /> {{ schedule.location }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Preview Event -->
                <div class="rounded-2xl border border-[#E7E5E4] bg-white p-5">
                    <div class="mb-4 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <Sparkles class="h-5 w-5 text-[#D97706]" />
                            <h3 class="text-base font-bold text-[#1C1917]">Preview Event Masjid</h3>
                        </div>
                        <Link
                            href="/event"
                            class="inline-flex items-center gap-1 text-xs font-bold text-[#065F46] hover:underline"
                        >
                            Lihat Semua <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <div v-if="events.length === 0" class="rounded-xl border border-dashed border-[#E7E5E4] bg-[#FAFAF9] px-4 py-8 text-center">
                        <Sparkles class="mx-auto mb-1.5 h-7 w-7 text-[#A8A29E]" />
                        <p class="text-xs font-semibold text-[#57534E]">Belum ada agenda event tercatat.</p>
                    </div>

                    <div v-else class="space-y-3">
                        <div
                            v-for="event in events"
                            :key="event.id"
                            class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5"
                        >
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <span class="text-[11px] font-bold text-[#B45309] uppercase">
                                    {{ eventCategoryLabel(event.event_category) }}
                                </span>
                                <StatusBadge :value="event.status" />
                            </div>
                            <p class="mt-1 text-sm font-bold text-[#1C1917]">{{ event.title }}</p>
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-[#57534E]">
                                <span v-if="event.start_date" class="font-semibold tabular-nums">
                                    {{ formatDate(event.start_date) }}
                                    <template v-if="event.end_date && event.end_date !== event.start_date">
                                        – {{ formatDate(event.end_date) }}
                                    </template>
                                </span>
                                <span v-if="event.location" class="inline-flex items-center gap-0.5">
                                    <MapPin class="h-3 w-3 shrink-0" /> {{ event.location }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </StaffLayout>
</template>