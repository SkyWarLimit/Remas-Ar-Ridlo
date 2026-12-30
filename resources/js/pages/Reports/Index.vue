<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    Archive,
    CalendarDays,
    Download,
    ExternalLink,
    FileSpreadsheet,
    Layers,
    Lock,
    Printer,
    Users,
    Wallet,
    Wheat,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import {
    formatDate,
    formatDateTime,
    formatKg,
    formatRupiah,
    qurbanAnimalStatusClass,
    qurbanAnimalStatusLabel,
    qurbanAnimalTypeLabel,
    qurbanPaymentStatusClass,
    qurbanPaymentStatusLabel,
} from '@/lib/format';

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PeriodOption {
    id: number;
    name: string;
    type?: string | null;
    is_active: boolean;
}

interface LedgerRow {
    id: number;
    ledger_ref: string | null;
    receipt_code: string | null;
    muzakki_name: string;
    rt_rw: string | null;
    status: string;
    status_label: string;
    verified_at: string | null;
    verified_by_name: string | null;
    fitrah_jiwa: number;
    fitrah_rice_kg: number;
    fitrah_cash: number;
    mal_rice_kg: number;
    mal_cash: number;
    fidyah_hari: number;
    fidyah_rice_kg: number;
    fidyah_cash: number;
    infaq_rice_kg: number;
    infaq_cash: number;
    sedekah_rice_kg: number;
    sedekah_cash: number;
    total_rice_kg: number;
    total_cash_amount: number;
}

interface QurbanSummary {
    total_animals: number;
    total_slots_capacity: number;
    total_slots_filled: number;
    total_participants: number;
    slaughtered_count: number;
    distributed_count: number;
    by_type?: Record<string, { label: string; count: number; slots_capacity: number; slots_filled: number }>;
    by_status?: Record<string, { label: string; count: number }>;
    total_price_amount?: number;
    total_payment_amount?: number;
}

interface QurbanRowItem {
    id?: number;
    animal_id?: number;
    animal_code: string;
    animal_type: string;
    animal_type_label?: string;
    variant_name?: string | null;
    label?: string | null;
    max_shares?: number;
    shares_used?: number;
    participants_sum_share_count?: string | number | null;
    participants_count?: number;
    price_amount?: number | null;
    total_paid_amount?: number | null;
    slaughter_date?: string | null;
    status?: string;
    status_label?: string;
    // Bila backend mengirim baris datar per-peserta:
    participant_name?: string | null;
    on_behalf_of?: string | null;
    phone?: string | null;
    address?: string | null;
    share_count?: number;
    payment_amount?: number | null;
    payment_status?: string | null;
    payment_status_label?: string | null;
    animal_status?: string | null;
    animal_status_label?: string | null;
}

interface PaginatedQurbanRows {
    data: QurbanRowItem[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
}

const props = defineProps<{
    periods: PeriodOption[];
    selectedPeriod: { id: number; name: string; type?: string | null } | null;
    officialSummary: {
        total_transactions: number;
        total_fitrah_jiwa: number;
        total_rice_kg: number;
        total_cash_amount: number;
        by_category: Record<string, { label: string; qty: number; rice_kg: number; cash_amount: number }>;
    } | null;
    takjilSummary: {
        verified_count: number;
        pending_count: number;
        verified_portions: number;
    } | null;
    rows: {
        data: LedgerRow[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    };
    qurbanSummary?: QurbanSummary | null;
    qurbanRows?: PaginatedQurbanRows | QurbanRowItem[] | null;
    canViewQurban?: boolean;
    filters: {
        period_id: number | null;
        status: string;
        animal_type?: string | null;
    };
    isReadOnly: boolean;
    canAccessArchive?: boolean;
    isArchivePeriod?: boolean;
}>();

const page = usePage();
const selectedPeriodId = ref(props.filters.period_id ? String(props.filters.period_id) : '');
const selectedStatus = ref(props.filters.status || 'verified');
const selectedAnimalType = ref(props.filters.animal_type || '');

watch(
    () => props.filters,
    (filters) => {
        selectedPeriodId.value = filters.period_id ? String(filters.period_id) : '';
        selectedStatus.value = filters.status || 'verified';
        selectedAnimalType.value = filters.animal_type || '';
    },
    { deep: true },
);

const effectiveSelectedType = computed<string | null>(() => {
    if (props.selectedPeriod?.type) return props.selectedPeriod.type;
    if (props.selectedPeriod) {
        const matched = props.periods.find((p) => p.id === props.selectedPeriod!.id);
        if (matched?.type) return matched.type;
        const active = page.props.activePeriod as { id?: number; type?: string | null } | null | undefined;
        if (active?.id === props.selectedPeriod.id && active?.type) {
            return active.type;
        }
    }
    return null;
});

const isIdulAdhaSelected = computed(() => effectiveSelectedType.value === 'idul_adha');

const hasZakatData = computed(
    () =>
        (props.officialSummary?.total_transactions ?? 0) > 0 ||
        props.rows.total > 0 ||
        (props.takjilSummary?.verified_count ?? 0) > 0 ||
        (props.takjilSummary?.pending_count ?? 0) > 0,
);

const qurbanRowList = computed<QurbanRowItem[]>(() => {
    if (!props.qurbanRows) return [];
    return Array.isArray(props.qurbanRows) ? props.qurbanRows : (props.qurbanRows.data ?? []);
});

const qurbanPagination = computed<PaginatedQurbanRows | null>(() => {
    if (!props.qurbanRows || Array.isArray(props.qurbanRows)) return null;
    return props.qurbanRows;
});

const isQurbanParticipantMode = computed(() =>
    qurbanRowList.value.some((row) => typeof row.participant_name === 'string' && row.participant_name.length > 0),
);

const hasQurbanData = computed(
    () => (props.qurbanSummary?.total_animals ?? 0) > 0 || qurbanRowList.value.length > 0,
);

const showTabs = computed(() => {
    if (!props.selectedPeriod) return false;
    return (isIdulAdhaSelected.value && hasZakatData.value) || (!isIdulAdhaSelected.value && props.canViewQurban !== false && hasQurbanData.value);
});

const activeTab = ref<'zakat' | 'qurban'>(isIdulAdhaSelected.value ? 'qurban' : 'zakat');

watch(
    [() => props.selectedPeriod?.id, effectiveSelectedType],
    ([, type]) => {
        activeTab.value = type === 'idul_adha' ? 'qurban' : 'zakat';
    },
);

const showQurbanSection = computed(
    () => Boolean(props.selectedPeriod) && (showTabs.value ? activeTab.value === 'qurban' : isIdulAdhaSelected.value),
);

const showZakatSection = computed(
    () => Boolean(props.selectedPeriod) && !showQurbanSection.value,
);

const applyFilters = () => {
    router.get(
        '/laporan',
        {
            period_id: selectedPeriodId.value || undefined,
            status: selectedStatus.value || 'verified',
            animal_type: selectedAnimalType.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const exportCsvUrl = computed(() => {
    const params = new URLSearchParams();
    if (selectedPeriodId.value) params.set('period_id', selectedPeriodId.value);
    if (selectedStatus.value) params.set('status', selectedStatus.value);
    return `/laporan/export-csv?${params.toString()}`;
});

const exportQurbanCsvUrl = computed(() => {
    const params = new URLSearchParams();
    if (selectedPeriodId.value) params.set('period_id', selectedPeriodId.value);
    if (selectedAnimalType.value) params.set('animal_type', selectedAnimalType.value);
    return `/laporan/export-qurban-csv?${params.toString()}`;
});

const printUrl = computed(() => {
    const params = new URLSearchParams();
    if (selectedPeriodId.value) params.set('period_id', selectedPeriodId.value);
    return `/laporan/cetak?${params.toString()}`;
});

const qurbanModuleUrl = computed(() =>
    selectedPeriodId.value ? `/qurban?period_id=${selectedPeriodId.value}` : '/qurban',
);

const categoryOrder = ['zakat_fitrah', 'zakat_mal', 'fidyah', 'infaq', 'sedekah'];
const categorySummaryList = computed(() => {
    if (!props.officialSummary?.by_category) return [];
    return categoryOrder
        .filter((k) => props.officialSummary!.by_category[k])
        .map((k) => ({ key: k, ...props.officialSummary!.by_category[k] }));
});

const qurbanTypeList = computed(() => {
    const byType = props.qurbanSummary?.by_type;
    if (!byType) return [];
    const orderedKeys = ['sapi', 'kambing', 'domba'];
    const extras = Object.keys(byType).filter((k) => !orderedKeys.includes(k));
    return [...orderedKeys, ...extras]
        .filter((k) => byType[k])
        .map((k) => ({ key: k, ...byType[k] }));
});

const qurbanStatusList = computed(() => {
    const byStatus = props.qurbanSummary?.by_status;
    if (!byStatus) return [];
    return ['registered', 'paid', 'slaughtered', 'distributed', 'cancelled']
        .filter((k) => byStatus[k])
        .map((k) => ({ key: k, ...byStatus[k] }));
});

const qurbanSharesUsed = (row: QurbanRowItem): number =>
    Number(row.shares_used ?? row.participants_sum_share_count ?? 0);

const qurbanRowStatus = (row: QurbanRowItem): string =>
    String(row.animal_status ?? row.status ?? 'registered');

const cleanPageLabel = (label: string) => {
    if (label.includes('Previous')) return 'Sebelumnya';
    if (label.includes('Next')) return 'Berikutnya';
    return label.replace(/&laquo;|&raquo;/g, '').trim();
};

const fmtNumOrDash = (val: number, unit: 'kg' | 'rp' | 'int') => {
    if (!val || val === 0) return '—';
    if (unit === 'kg') return formatKg(val);
    if (unit === 'rp') return formatRupiah(val);
    return String(val);
};

const periodOptionLabel = (p: PeriodOption) => {
    if (p.is_active) return `${p.name} (Aktif)`;
    return `${p.name} (Arsip)`;
};
</script>

<template>
    <StaffLayout title="Laporan & Buku Besar">
        <Head title="Laporan & Export — Remas Ar-Ridlo" />

        <div class="space-y-6">
            <!-- Header & Actions -->
            <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl font-extrabold tracking-tight text-[#1C1917]">
                            Laporan &amp; Export Buku Besar
                        </h2>
                        <span
                            v-if="isReadOnly"
                            class="rounded-full border border-[#E7E5E4] bg-[#F5F5F4] px-2.5 py-0.5 text-xs font-semibold text-[#57534E]"
                        >
                            Mode Baca
                        </span>
                        <span
                            v-if="isArchivePeriod"
                            class="inline-flex items-center gap-1 rounded-full border border-[#FDE68A] bg-[#FFFBEB] px-2.5 py-0.5 text-xs font-bold text-[#B45309]"
                        >
                            <Archive class="h-3.5 w-3.5" />
                            Arsip Periode
                        </span>
                    </div>
                    <p class="mt-0.5 text-sm text-[#57534E]">
                        <template v-if="showQurbanSection">
                            Rekap hewan, slot patungan, dan shohibul qurban per periode Idul Adha.
                        </template>
                        <template v-else>
                            Rekap resmi terpisah antara beras (kg) dan uang (Rp), selaras format buku besar fisik.
                        </template>
                    </p>
                </div>

                <!-- Actions Zakat -->
                <div v-if="showZakatSection" class="flex flex-wrap gap-2">
                    <a
                        :href="exportCsvUrl"
                        class="btn-emerald inline-flex min-h-10 items-center gap-2 rounded-xl px-4 text-xs font-bold shadow-sm"
                    >
                        <Download class="h-4 w-4" />
                        Export CSV (Excel)
                    </a>
                    <Link
                        :href="printUrl"
                        class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-[#E7E5E4] bg-white px-4 text-xs font-bold text-[#1C1917] hover:bg-[#F5F5F4]"
                    >
                        <Printer class="h-4 w-4" />
                        Cetak Format Buku Besar
                    </Link>
                </div>

                <!-- Actions Qurban -->
                <div v-else-if="showQurbanSection && canViewQurban !== false" class="flex flex-wrap gap-2">
                    <a
                        :href="exportQurbanCsvUrl"
                        class="btn-emerald inline-flex min-h-10 items-center gap-2 rounded-xl px-4 text-xs font-bold shadow-sm"
                    >
                        <Download class="h-4 w-4" />
                        Export CSV Qurban
                    </a>
                    <Link
                        :href="qurbanModuleUrl"
                        class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-[#E7E5E4] bg-white px-4 text-xs font-bold text-[#1C1917] hover:bg-[#F5F5F4]"
                    >
                        <ExternalLink class="h-4 w-4" />
                        Buka Modul Qurban
                    </Link>
                </div>
            </div>

            <!-- Info Arsip Banner -->
            <div
                v-if="isArchivePeriod && selectedPeriod"
                class="flex items-start gap-2.5 rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] px-4 py-3 text-xs text-[#B45309]"
            >
                <Archive class="mt-0.5 h-4 w-4 shrink-0" />
                <p>
                    Anda sedang melihat data <strong>arsip</strong> dari periode <strong>{{ selectedPeriod.name }}</strong> yang sudah tidak aktif.
                </p>
            </div>

            <!-- Optional Tabs when both datasets exist -->
            <div v-if="showTabs" class="inline-flex rounded-xl border border-[#E7E5E4] bg-white p-1">
                <button
                    type="button"
                    class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-bold transition"
                    :class="
                        activeTab === 'qurban'
                            ? 'bg-[#065F46] text-white'
                            : 'text-[#57534E] hover:text-[#1C1917]'
                    "
                    @click="activeTab = 'qurban'"
                >
                    <Layers class="h-3.5 w-3.5" />
                    Rekap Qurban
                </button>
                <button
                    type="button"
                    class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-bold transition"
                    :class="
                        activeTab === 'zakat'
                            ? 'bg-[#065F46] text-white'
                            : 'text-[#57534E] hover:text-[#1C1917]'
                    "
                    @click="activeTab = 'zakat'"
                >
                    <FileSpreadsheet class="h-3.5 w-3.5" />
                    Buku Besar Zakat &amp; Takjil
                </button>
            </div>

            <!-- Filters -->
            <form
                v-if="periods.length > 0"
                class="flex flex-wrap items-end gap-3 rounded-2xl border border-[#E7E5E4] bg-white p-4"
                @submit.prevent="applyFilters"
            >
                <div class="min-w-[220px] flex-1">
                    <label class="mb-1 block text-xs font-semibold text-[#57534E]">Periode</label>
                    <select
                        v-model="selectedPeriodId"
                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                        @change="applyFilters"
                    >
                        <option v-for="p in periods" :key="p.id" :value="String(p.id)">
                            {{ periodOptionLabel(p) }}
                        </option>
                    </select>
                </div>

                <div v-if="showZakatSection" class="min-w-[180px]">
                    <label class="mb-1 block text-xs font-semibold text-[#57534E]">Status Tabel &amp; CSV</label>
                    <select
                        v-model="selectedStatus"
                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                        @change="applyFilters"
                    >
                        <option value="verified">Terverifikasi saja</option>
                        <option value="all">Semua status</option>
                        <option value="pending">Menunggu</option>
                        <option value="rejected">Ditolak</option>
                    </select>
                </div>

                <div v-else-if="showQurbanSection && canViewQurban !== false" class="min-w-[180px]">
                    <label class="mb-1 block text-xs font-semibold text-[#57534E]">Jenis Hewan (Tabel &amp; CSV)</label>
                    <select
                        v-model="selectedAnimalType"
                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm focus:border-[#065F46] focus:outline-none"
                        @change="applyFilters"
                    >
                        <option value="">Semua Jenis</option>
                        <option value="sapi">Sapi</option>
                        <option value="kambing">Kambing</option>
                        <option value="domba">Domba</option>
                    </select>
                </div>

                <div class="w-full space-y-1">
                    <p v-if="showZakatSection" class="text-[11px] text-[#78716C]">
                        * Kartu KPI &amp; tampilan cetak selalu menghitung transaksi <strong>Terverifikasi</strong> saja.
                    </p>
                    <p
                        v-if="canAccessArchive === false"
                        class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#57534E]"
                    >
                        <Lock class="h-3 w-3 shrink-0 text-[#B45309]" />
                        <span>Akses arsip periode sebelumnya dikunci oleh System Admin.</span>
                    </p>
                </div>
            </form>

            <!-- Empty State: Tidak ada periode (mis. off-season + akses arsip terkunci) -->
            <div
                v-if="!selectedPeriod"
                class="rounded-2xl border border-[#E7E5E4] bg-white px-6 py-12 text-center"
            >
                <Lock v-if="canAccessArchive === false" class="mx-auto mb-2.5 h-8 w-8 text-[#B45309]" />
                <FileSpreadsheet v-else class="mx-auto mb-2.5 h-8 w-8 text-[#A8A29E]" />
                <h3 class="text-base font-bold text-[#1C1917]">
                    Belum Ada Periode Laporan yang Dapat Ditampilkan
                </h3>
                <p class="mx-auto mt-1 max-w-md text-sm text-[#57534E]">
                    <template v-if="canAccessArchive === false">
                        Saat ini tidak ada periode aktif dan akses arsip periode sebelumnya belum dibuka untuk peran Anda. Silakan hubungi System Admin.
                    </template>
                    <template v-else>
                        Belum ada periode yang terdaftar. Tambahkan periode di menu Periode Kegiatan untuk mulai mencatat dan merekap data.
                    </template>
                </p>
            </div>

            <!-- Konten Rekap & Export Qurban -->
            <template v-else-if="showQurbanSection">
                <!-- Qurban Access Locked -->
                <div
                    v-if="canViewQurban === false"
                    class="rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] p-8 text-center"
                >
                    <Lock class="mx-auto mb-2.5 h-8 w-8 text-[#B45309]" />
                    <h3 class="text-base font-bold text-[#1C1917]">Akses Laporan Qurban Terkunci</h3>
                    <p class="mx-auto mt-1 max-w-md text-sm text-[#57534E]">
                        Rekap dan export CSV Qurban untuk periode <strong>{{ selectedPeriod.name }}</strong> hanya dapat dibuka setelah System Admin mengaktifkan izin pada menu Pengaturan → Akses Modul Qurban.
                    </p>
                </div>

                <template v-else>
                    <!-- Qurban Summary KPIs -->
                    <div v-if="qurbanSummary" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="card-cash rounded-2xl p-5">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-bold text-[#065F46] uppercase">Total Hewan</p>
                                <Layers class="h-5 w-5 text-[#065F46]" />
                            </div>
                            <p class="mt-2 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                                {{ qurbanSummary.total_animals }} Ekor
                            </p>
                        </div>

                        <div class="card-rice rounded-2xl p-5">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-bold text-[#B45309] uppercase">Slot Terisi</p>
                                <Wallet class="h-5 w-5 text-[#D97706]" />
                            </div>
                            <p class="mt-2 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                                {{ qurbanSummary.total_slots_filled }}
                                <span class="text-base font-bold text-[#78716C]">/ {{ qurbanSummary.total_slots_capacity }}</span>
                            </p>
                        </div>

                        <div class="rounded-2xl border border-[#E7E5E4] bg-white p-5">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-bold text-[#57534E] uppercase">Shohibul Qurban</p>
                                <Users class="h-5 w-5 text-[#065F46]" />
                            </div>
                            <p class="mt-2 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                                {{ qurbanSummary.total_participants }}
                            </p>
                            <p
                                v-if="typeof qurbanSummary.total_payment_amount === 'number'"
                                class="text-xs font-semibold text-[#065F46] tabular-nums"
                            >
                                Terbayar: {{ formatRupiah(qurbanSummary.total_payment_amount) }}
                            </p>
                        </div>

                        <div class="rounded-2xl border border-[#E7E5E4] bg-white p-5">
                            <p class="text-xs font-bold text-[#57534E] uppercase">Status Eksekusi</p>
                            <p class="mt-2 text-sm font-extrabold text-[#065F46] tabular-nums">
                                Disembelih: {{ qurbanSummary.slaughtered_count }} ekor
                            </p>
                            <p class="text-xs font-semibold text-[#57534E] tabular-nums">
                                Terdistribusi: {{ qurbanSummary.distributed_count }} ekor
                            </p>
                            <p
                                v-if="typeof qurbanSummary.total_price_amount === 'number'"
                                class="mt-0.5 text-[11px] text-[#78716C] tabular-nums"
                            >
                                Total nilai: {{ formatRupiah(qurbanSummary.total_price_amount) }}
                            </p>
                        </div>
                    </div>

                    <!-- Qurban Breakdown Chips -->
                    <div
                        v-if="qurbanTypeList.length > 0 || qurbanStatusList.length > 0"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E7E5E4] bg-white p-4"
                    >
                        <div class="flex flex-wrap gap-2">
                            <span
                                v-for="t in qurbanTypeList"
                                :key="t.key"
                                class="inline-flex items-center gap-1.5 rounded-full border border-[#E7E5E4] bg-[#FAFAF9] px-3 py-1 text-xs font-bold text-[#1C1917] tabular-nums"
                            >
                                <span>{{ t.label }}:</span>
                                <span class="text-[#065F46]">{{ t.count }} ekor</span>
                                <span class="text-[#78716C]">({{ t.slots_filled }}/{{ t.slots_capacity }})</span>
                            </span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <span
                                v-for="st in qurbanStatusList"
                                :key="st.key"
                                class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold tabular-nums"
                                :class="qurbanAnimalStatusClass(st.key)"
                            >
                                {{ st.label }}: {{ st.count }}
                            </span>
                        </div>
                    </div>

                    <!-- Qurban Table -->
                    <div class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white">
                        <div class="flex items-center justify-between border-b border-[#E7E5E4] px-5 py-4">
                            <h3 class="flex items-center gap-2 text-sm font-bold text-[#1C1917]">
                                <Layers class="h-4 w-4 text-[#065F46]" />
                                Rincian Qurban ({{ selectedPeriod.name }})
                            </h3>
                        </div>

                        <div v-if="qurbanRowList.length === 0" class="px-6 py-12 text-center text-sm font-semibold text-[#57534E]">
                            Belum ada data qurban pada filter ini.
                        </div>

                        <!-- Mode Baris Datar Per-Peserta -->
                        <div v-else-if="isQurbanParticipantMode" class="overflow-x-auto">
                            <table class="w-full min-w-[980px] text-left text-xs">
                                <thead class="border-b border-[#E7E5E4] bg-[#FAFAF9] font-bold text-[#57534E] uppercase">
                                    <tr>
                                        <th class="px-4 py-3">Kode &amp; Varian</th>
                                        <th class="px-3 py-3">Shohibul Qurban</th>
                                        <th class="px-3 py-3">Kontak &amp; Alamat</th>
                                        <th class="px-3 py-3 text-right">Bagian</th>
                                        <th class="px-3 py-3 text-right">Nominal Bayar</th>
                                        <th class="px-3 py-3">Status Bayar</th>
                                        <th class="px-4 py-3">Status Hewan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E7E5E4] tabular-nums">
                                    <tr v-for="(row, idx) in qurbanRowList" :key="row.id ?? idx" class="hover:bg-[#FAFAF9]/70">
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <p class="font-extrabold text-[#1C1917]">{{ row.animal_code }}</p>
                                            <p class="text-[11px] text-[#065F46]">
                                                {{ row.variant_name || row.animal_type_label || qurbanAnimalTypeLabel(row.animal_type) }}
                                            </p>
                                        </td>
                                        <td class="px-3 py-3">
                                            <p class="font-semibold text-[#1C1917]">{{ row.participant_name || '—' }}</p>
                                            <p v-if="row.on_behalf_of" class="text-[11px] text-[#78716C]">a.n. {{ row.on_behalf_of }}</p>
                                        </td>
                                        <td class="px-3 py-3 text-[#57534E]">
                                            <p class="font-semibold text-[#1C1917]">{{ row.phone || '—' }}</p>
                                            <p class="text-[11px]">{{ row.address || '—' }}</p>
                                        </td>
                                        <td class="px-3 py-3 text-right font-bold text-[#065F46]">
                                            {{ row.share_count ?? 1 }} bag.
                                        </td>
                                        <td class="px-3 py-3 text-right font-bold text-[#1C1917] whitespace-nowrap">
                                            {{ row.payment_amount != null ? formatRupiah(row.payment_amount) : '—' }}
                                        </td>
                                        <td class="px-3 py-3">
                                            <span
                                                v-if="row.payment_status"
                                                class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-bold"
                                                :class="qurbanPaymentStatusClass(row.payment_status)"
                                            >
                                                {{ row.payment_status_label || qurbanPaymentStatusLabel(row.payment_status) }}
                                            </span>
                                            <span v-else>—</span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span
                                                class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-bold"
                                                :class="qurbanAnimalStatusClass(qurbanRowStatus(row))"
                                            >
                                                {{ row.animal_status_label || row.status_label || qurbanAnimalStatusLabel(qurbanRowStatus(row)) }}
                                            </span>
                                            <p v-if="row.slaughter_date" class="mt-0.5 text-[10px] text-[#78716C]">
                                                {{ formatDate(row.slaughter_date) }}
                                            </p>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Mode Baris Per-Hewan -->
                        <div v-else class="overflow-x-auto">
                            <table class="w-full min-w-[920px] text-left text-xs">
                                <thead class="border-b border-[#E7E5E4] bg-[#FAFAF9] font-bold text-[#57534E] uppercase">
                                    <tr>
                                        <th class="px-4 py-3">Kode &amp; Label</th>
                                        <th class="px-3 py-3">Jenis / Varian</th>
                                        <th class="px-3 py-3 text-right">Slot Terisi</th>
                                        <th class="px-3 py-3 text-right">Harga Hewan</th>
                                        <th class="px-3 py-3 text-right">Total Bayar</th>
                                        <th class="px-3 py-3">Jadwal Sembelih</th>
                                        <th class="px-3 py-3">Status</th>
                                        <th class="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E7E5E4] tabular-nums">
                                    <tr v-for="(row, idx) in qurbanRowList" :key="row.id ?? idx" class="hover:bg-[#FAFAF9]/70">
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <p class="font-extrabold text-[#1C1917]">{{ row.animal_code }}</p>
                                            <p v-if="row.label" class="text-[11px] text-[#78716C]">{{ row.label }}</p>
                                        </td>
                                        <td class="px-3 py-3 font-semibold text-[#1C1917]">
                                            {{ row.variant_name || row.animal_type_label || qurbanAnimalTypeLabel(row.animal_type) }}
                                        </td>
                                        <td class="px-3 py-3 text-right font-bold text-[#1C1917]">
                                            {{ qurbanSharesUsed(row) }} / {{ row.max_shares ?? 1 }}
                                            <span v-if="typeof row.participants_count === 'number'" class="font-normal text-[#78716C]">
                                                ({{ row.participants_count }} org)
                                            </span>
                                        </td>
                                        <td class="px-3 py-3 text-right whitespace-nowrap text-[#57534E]">
                                            {{ row.price_amount != null ? formatRupiah(row.price_amount) : '—' }}
                                        </td>
                                        <td class="px-3 py-3 text-right font-bold text-[#065F46] whitespace-nowrap">
                                            {{ row.total_paid_amount != null ? formatRupiah(row.total_paid_amount) : '—' }}
                                        </td>
                                        <td class="px-3 py-3 whitespace-nowrap text-[#57534E]">
                                            {{ formatDate(row.slaughter_date ?? null) }}
                                        </td>
                                        <td class="px-3 py-3">
                                            <span
                                                class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-bold"
                                                :class="qurbanAnimalStatusClass(qurbanRowStatus(row))"
                                            >
                                                {{ row.status_label || qurbanAnimalStatusLabel(qurbanRowStatus(row)) }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <Link
                                                v-if="row.animal_id || row.id"
                                                :href="`/qurban/${row.animal_id ?? row.id}`"
                                                class="inline-flex items-center rounded-lg border border-[#E7E5E4] bg-white px-2.5 py-1 text-[11px] font-bold text-[#1C1917] hover:border-[#065F46]/40 hover:text-[#065F46]"
                                            >
                                                Detail
                                            </Link>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div
                            v-if="qurbanPagination && qurbanPagination.links.length > 3"
                            class="flex flex-wrap items-center justify-between gap-3 border-t border-[#E7E5E4] bg-[#FAFAF9] px-5 py-3 text-xs"
                        >
                            <p class="text-[#57534E] tabular-nums">
                                Menampilkan {{ qurbanPagination.from ?? 0 }}–{{ qurbanPagination.to ?? 0 }} dari {{ qurbanPagination.total }} data
                            </p>
                            <div class="flex flex-wrap gap-1">
                                <template v-for="(link, i) in qurbanPagination.links" :key="i">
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
                                    <span v-else class="rounded-lg border border-[#E7E5E4] px-2.5 py-1 text-[#A8A29E]">
                                        {{ cleanPageLabel(link.label) }}
                                    </span>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>
            </template>

            <!-- Konten Buku Besar Zakat & Takjil -->
            <template v-else-if="showZakatSection">
                <!-- Summary KPIs -->
                <div v-if="officialSummary" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="card-rice rounded-2xl p-5">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-bold text-[#B45309] uppercase">Total Beras Sah</p>
                            <Wheat class="h-5 w-5 text-[#D97706]" />
                        </div>
                        <p class="mt-2 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                            {{ formatKg(officialSummary.total_rice_kg) }}
                        </p>
                    </div>

                    <div class="card-cash rounded-2xl p-5">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-bold text-[#065F46] uppercase">Total Uang Sah</p>
                            <Wallet class="h-5 w-5 text-[#065F46]" />
                        </div>
                        <p class="mt-2 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                            {{ formatRupiah(officialSummary.total_cash_amount) }}
                        </p>
                    </div>

                    <div class="rounded-2xl border border-[#E7E5E4] bg-white p-5">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-bold text-[#57534E] uppercase">Fitrah &amp; Transaksi</p>
                            <Users class="h-5 w-5 text-[#065F46]" />
                        </div>
                        <p class="mt-2 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                            {{ officialSummary.total_fitrah_jiwa }} Jiwa
                        </p>
                        <p class="text-xs text-[#78716C] tabular-nums">{{ officialSummary.total_transactions }} transaksi sah</p>
                    </div>

                    <div v-if="takjilSummary" class="rounded-2xl border border-[#E7E5E4] bg-white p-5">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-bold text-[#57534E] uppercase">Takjil Terverifikasi</p>
                            <CalendarDays class="h-5 w-5 text-[#D97706]" />
                        </div>
                        <p class="mt-2 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                            {{ takjilSummary.verified_portions }} Porsi
                        </p>
                        <p class="text-xs text-[#78716C] tabular-nums">
                            {{ takjilSummary.verified_count }} donatur sah • {{ takjilSummary.pending_count }} menunggu
                        </p>
                    </div>
                </div>

                <!-- Breakdown 5 Kategori -->
                <div
                    v-if="categorySummaryList.length > 0"
                    class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5"
                >
                    <div
                        v-for="cat in categorySummaryList"
                        :key="cat.key"
                        class="rounded-2xl border border-[#E7E5E4] bg-white p-4"
                    >
                        <p class="text-xs font-bold text-[#57534E]">{{ cat.label }}</p>
                        <p class="mt-1.5 text-sm font-extrabold text-[#B45309] tabular-nums">
                            {{ formatKg(cat.rice_kg) }}
                        </p>
                        <p class="text-sm font-extrabold text-[#065F46] tabular-nums">
                            {{ formatRupiah(cat.cash_amount) }}
                        </p>
                        <p v-if="cat.qty > 0" class="mt-1 text-[11px] text-[#78716C] tabular-nums">
                            {{ cat.qty }} {{ cat.key === 'fidyah' ? 'hari' : 'jiwa' }}
                        </p>
                    </div>
                </div>

                <!-- Ledger Table -->
                <div class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white">
                    <div class="flex items-center justify-between border-b border-[#E7E5E4] px-5 py-4">
                        <h3 class="flex items-center gap-2 text-sm font-bold text-[#1C1917]">
                            <FileSpreadsheet class="h-4 w-4 text-[#065F46]" />
                            Rincian Buku Besar ({{ selectedPeriod?.name ?? 'Semua Periode' }})
                        </h3>
                    </div>

                    <div v-if="rows.data.length === 0" class="px-6 py-12 text-center text-sm font-semibold text-[#57534E]">
                        Belum ada transaksi pada filter ini.
                    </div>

                    <template v-else>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[1100px] text-left text-xs">
                                <thead class="border-b border-[#E7E5E4] bg-[#FAFAF9] font-bold text-[#57534E] uppercase">
                                    <tr>
                                        <th class="px-3 py-3">No. Buku / Kuitansi</th>
                                        <th class="px-3 py-3">Muzakki</th>
                                        <th class="px-3 py-3">Status</th>
                                        <th class="px-3 py-3 text-right">Fitrah (J/B/U)</th>
                                        <th class="px-3 py-3 text-right">Mal (B/U)</th>
                                        <th class="px-3 py-3 text-right">Fidyah (H/B/U)</th>
                                        <th class="px-3 py-3 text-right">Infaq (B/U)</th>
                                        <th class="px-3 py-3 text-right">Sedekah (B/U)</th>
                                        <th class="px-3 py-3 text-right text-[#B45309]">Tot. Beras</th>
                                        <th class="px-3 py-3 text-right text-[#065F46]">Tot. Uang</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E7E5E4] tabular-nums">
                                    <tr v-for="row in rows.data" :key="row.id" class="hover:bg-[#FAFAF9]/70">
                                        <td class="px-3 py-3 whitespace-nowrap">
                                            <p class="font-bold text-[#1C1917]">{{ row.receipt_code ?? '—' }}</p>
                                            <p class="text-[11px] text-[#78716C]">{{ row.ledger_ref ?? 'Tanpa ref.' }}</p>
                                        </td>
                                        <td class="px-3 py-3">
                                            <p class="font-semibold text-[#1C1917]">{{ row.muzakki_name }}</p>
                                            <p class="text-[11px] text-[#78716C]">
                                                {{ row.rt_rw ? `RT/RW ${row.rt_rw} • ` : '' }}{{ formatDateTime(row.verified_at) }}
                                            </p>
                                        </td>
                                        <td class="px-3 py-3">
                                            <StatusBadge :value="row.status" :label="row.status_label" />
                                        </td>
                                        <td class="px-3 py-3 text-right whitespace-nowrap">
                                            <p v-if="row.fitrah_jiwa" class="text-[#78716C]">{{ row.fitrah_jiwa }} jiwa</p>
                                            <p v-if="row.fitrah_rice_kg" class="text-[#B45309]">{{ formatKg(row.fitrah_rice_kg) }}</p>
                                            <p v-if="row.fitrah_cash" class="text-[#065F46]">{{ formatRupiah(row.fitrah_cash) }}</p>
                                            <span v-if="!row.fitrah_jiwa && !row.fitrah_rice_kg && !row.fitrah_cash">—</span>
                                        </td>
                                        <td class="px-3 py-3 text-right whitespace-nowrap">
                                            <p v-if="row.mal_rice_kg" class="text-[#B45309]">{{ formatKg(row.mal_rice_kg) }}</p>
                                            <p v-if="row.mal_cash" class="text-[#065F46]">{{ formatRupiah(row.mal_cash) }}</p>
                                            <span v-if="!row.mal_rice_kg && !row.mal_cash">—</span>
                                        </td>
                                        <td class="px-3 py-3 text-right whitespace-nowrap">
                                            <p v-if="row.fidyah_hari" class="text-[#78716C]">{{ row.fidyah_hari }} hari</p>
                                            <p v-if="row.fidyah_rice_kg" class="text-[#B45309]">{{ formatKg(row.fidyah_rice_kg) }}</p>
                                            <p v-if="row.fidyah_cash" class="text-[#065F46]">{{ formatRupiah(row.fidyah_cash) }}</p>
                                            <span v-if="!row.fidyah_hari && !row.fidyah_rice_kg && !row.fidyah_cash">—</span>
                                        </td>
                                        <td class="px-3 py-3 text-right whitespace-nowrap">
                                            <p v-if="row.infaq_rice_kg" class="text-[#B45309]">{{ formatKg(row.infaq_rice_kg) }}</p>
                                            <p v-if="row.infaq_cash" class="text-[#065F46]">{{ formatRupiah(row.infaq_cash) }}</p>
                                            <span v-if="!row.infaq_rice_kg && !row.infaq_cash">—</span>
                                        </td>
                                        <td class="px-3 py-3 text-right whitespace-nowrap">
                                            <p v-if="row.sedekah_rice_kg" class="text-[#B45309]">{{ formatKg(row.sedekah_rice_kg) }}</p>
                                            <p v-if="row.sedekah_cash" class="text-[#065F46]">{{ formatRupiah(row.sedekah_cash) }}</p>
                                            <span v-if="!row.sedekah_rice_kg && !row.sedekah_cash">—</span>
                                        </td>
                                        <td class="px-3 py-3 text-right font-extrabold text-[#B45309] whitespace-nowrap">
                                            {{ fmtNumOrDash(row.total_rice_kg, 'kg') }}
                                        </td>
                                        <td class="px-3 py-3 text-right font-extrabold text-[#065F46] whitespace-nowrap">
                                            {{ fmtNumOrDash(row.total_cash_amount, 'rp') }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div
                            v-if="rows.links.length > 3"
                            class="flex flex-wrap items-center justify-between gap-3 border-t border-[#E7E5E4] bg-[#FAFAF9] px-5 py-3 text-xs"
                        >
                            <p class="text-[#57534E] tabular-nums">
                                Menampilkan {{ rows.from ?? 0 }}–{{ rows.to ?? 0 }} dari {{ rows.total }} transaksi
                            </p>
                            <div class="flex flex-wrap gap-1">
                                <template v-for="(link, i) in rows.links" :key="i">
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
                                    <span v-else class="rounded-lg border border-[#E7E5E4] px-2.5 py-1 text-[#A8A29E]">
                                        {{ cleanPageLabel(link.label) }}
                                    </span>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </StaffLayout>
</template>