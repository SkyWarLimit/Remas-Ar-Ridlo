<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowRight,
    BarChart3,
    CalendarDays,
    Clock,
    FileText,
    HeartHandshake,
    Plus,
    Users,
    Wallet,
    Wheat,
} from 'lucide-vue-next';
import { computed } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { formatDateTime, formatKg, formatRupiah, roleLabel } from '@/lib/format';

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

const props = defineProps<{
    period: {
        id: number;
        name: string;
        settings: Record<string, any> | null;
    } | null;
    kpis: {
        total_rice_kg: number;
        total_cash_amount: number;
        total_fitrah_jiwa: number;
        verified_zakat_count: number;
        pending_zakat_count: number;
        pending_takjil_count: number;
        verified_takjil_count: number;
    };
    recentZakat: RecentZakat[];
    userRole: string;
}>();

const canOperate = computed(() => props.userRole === 'operator' || props.userRole === 'system_admin');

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
                                <span class="h-2 w-2 rounded-full bg-[#F59E0B]" />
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
                            Pantau akumulasi beras &amp; uang secara terpisah, selesaikan antrean verifikasi, dan akses pencatatan zakat serta takjil dengan cepat.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2.5">
                        <template v-if="canOperate">
                            <Link
                                href="/zakat?tab=input"
                                class="btn-amber inline-flex min-h-11 items-center gap-1.5 rounded-xl px-4 py-2 text-sm font-bold shadow-sm transition"
                            >
                                <Plus class="h-4 w-4" />
                                Input Zakat Walk-In
                            </Link>
                            <Link
                                href="/zakat?status=pending"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-white/30 bg-white/10 px-4 py-2 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/20"
                            >
                                <Clock class="h-4 w-4" />
                                Antrean ({{ kpis.pending_zakat_count }})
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
                                href="/zakat"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-white/30 bg-white/10 px-4 py-2 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/20"
                            >
                                Lihat Buku Besar
                            </Link>
                        </template>
                    </div>
                </div>
            </section>

            <!-- Strictly Separated Rice & Cash KPIs -->
            <section class="grid gap-4 sm:grid-cols-2">
                <div class="card-rice flex items-center justify-between rounded-2xl p-5">
                    <div class="space-y-1">
                        <p class="text-xs font-bold tracking-wide text-[#B45309] uppercase">Total Beras (Sah)</p>
                        <p class="text-3xl font-extrabold tracking-tight text-[#1C1917] tabular-nums">
                            {{ formatKg(kpis.total_rice_kg) }}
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
                            {{ formatRupiah(kpis.total_cash_amount) }}
                        </p>
                        <p class="text-xs text-[#57534E]">Hanya transaksi berstatus Terverifikasi</p>
                    </div>
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#D1FAE5] text-[#065F46]">
                        <Wallet class="h-6 w-6" />
                    </div>
                </div>
            </section>

            <!-- Operational Counters -->
            <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    href="/zakat?status=pending"
                    class="group rounded-2xl border bg-white p-4 transition hover:border-[#D97706]/60"
                    :class="kpis.pending_zakat_count > 0 ? 'border-[#FDE68A] bg-[#FFFBEB]/40' : 'border-[#E7E5E4]'"
                >
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-bold text-[#57534E]">Pending Zakat</p>
                        <Clock
                            class="h-4 w-4"
                            :class="kpis.pending_zakat_count > 0 ? 'text-[#D97706]' : 'text-[#A8A29E]'"
                        />
                    </div>
                    <p class="mt-2 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                        {{ kpis.pending_zakat_count }}
                    </p>
                    <p class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-[#B45309] group-hover:underline">
                        Cek antrean <ArrowRight class="h-3 w-3" />
                    </p>
                </Link>

                <Link
                    href="/takjil?status=pending"
                    class="group rounded-2xl border bg-white p-4 transition hover:border-[#D97706]/60"
                    :class="kpis.pending_takjil_count > 0 ? 'border-[#FDE68A] bg-[#FFFBEB]/40' : 'border-[#E7E5E4]'"
                >
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-bold text-[#57534E]">Pending Takjil</p>
                        <CalendarDays
                            class="h-4 w-4"
                            :class="kpis.pending_takjil_count > 0 ? 'text-[#D97706]' : 'text-[#A8A29E]'"
                        />
                    </div>
                    <p class="mt-2 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                        {{ kpis.pending_takjil_count }}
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
                        {{ kpis.total_fitrah_jiwa }}
                    </p>
                    <p class="mt-1 text-xs text-[#78716C] tabular-nums">
                        Jiwa dari {{ kpis.verified_zakat_count }} transaksi sah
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
                        {{ kpis.verified_takjil_count }}
                    </p>
                    <p class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-[#065F46] group-hover:underline">
                        Lihat kalender <ArrowRight class="h-3 w-3" />
                    </p>
                </Link>
            </section>

            <!-- Recent Verified Zakat -->
            <section class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white">
                <div class="flex items-center justify-between border-b border-[#E7E5E4] px-5 py-4">
                    <div>
                        <h3 class="text-base font-bold text-[#1C1917]">Transaksi Zakat Sah Terbaru</h3>
                        <p class="text-xs text-[#57534E]">Menampilkan 5 transaksi terverifikasi terakhir pada periode aktif.</p>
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
            </section>
        </div>
    </StaffLayout>
</template>