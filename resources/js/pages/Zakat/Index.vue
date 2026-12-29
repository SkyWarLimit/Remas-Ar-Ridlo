<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    CheckCircle2,
    ClipboardList,
    Eye,
    HeartHandshake,
    Inbox,
    Minus,
    Plus,
    RotateCcw,
    Search,
    Trash2,
    Wallet,
    Wheat,
    X,
    XCircle,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { formatDateTime, formatKg, formatRupiah } from '@/lib/format';

interface ZakatItem {
    id?: number;
    category: string;
    payment_medium: 'beras' | 'uang';
    qty: number | null;
    rice_kg: number | string | null;
    cash_amount: number | string | null;
    note?: string | null;
}

interface ZakatTx {
    id: number;
    period_id: number;
    receipt_code: string | null;
    ledger_ref: string | null;
    source: string;
    status: string;
    muzakki_name: string;
    phone: string | null;
    rt_rw: string | null;
    show_on_board: boolean;
    reject_reason: string | null;
    verified_at: string | null;
    created_at: string;
    deleted_at: string | null;
    items: ZakatItem[];
    creator?: { id: number; name: string } | null;
    verifier?: { id: number; name: string } | null;
}

interface PeriodOption {
    id: number;
    name: string;
    is_active: boolean;
    settings: {
        beras_per_jiwa_kg?: number;
        uang_per_jiwa?: number;
        fidyah_per_hari?: number;
    } | null;
}

interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface FormItemRow {
    category: string;
    payment_medium: 'beras' | 'uang';
    qty: number | string;
    rice_kg: number | string;
    cash_amount: number | string;
    note: string;
}

const props = defineProps<{
    transactions: Paginated<ZakatTx>;
    pendingCount: number;
    periods: PeriodOption[];
    activePeriod: PeriodOption | null;
    summary: {
        total_rice_kg: number;
        total_cash_amount: number;
        total_fitrah_jiwa: number;
        total_transactions: number;
    } | null;
    filters: {
        period_id: number | null;
        status: string;
        search: string;
        trashed: string;
    };
    categories: Array<{ value: string; label: string }>;
    mediums: Array<{ value: string; label: string }>;
    canCreate: boolean;
}>();

const page = usePage();
const user = computed(() => (page.props.auth as Record<string, any> | undefined)?.user ?? null);
const isAdmin = computed(() => user.value?.role === 'system_admin');
const isOperatorOrAdmin = computed(() => user.value?.role === 'operator' || user.value?.role === 'system_admin');

const resolveInitialTab = (): 'input' | 'pending' | 'ledger' => {
    const queryTab = typeof window !== 'undefined' ? new URLSearchParams(window.location.search).get('tab') : null;
    if (queryTab === 'input' && props.canCreate) return 'input';
    if (queryTab === 'pending' || props.filters.status === 'pending') return 'pending';
    if (queryTab === 'ledger' || props.filters.search || props.filters.trashed || props.filters.status) return 'ledger';
    return props.canCreate ? 'input' : 'ledger';
};

const activeTab = ref<'input' | 'pending' | 'ledger'>(resolveInitialTab());

const filterPeriodId = ref<number | string>(props.filters.period_id ?? props.activePeriod?.id ?? '');
const filterStatus = ref<string>(props.filters.status ?? '');
const filterSearch = ref<string>(props.filters.search ?? '');
const filterTrashed = ref<string>(props.filters.trashed ?? '');

watch(
    () => props.filters,
    (next) => {
        filterPeriodId.value = next.period_id ?? props.activePeriod?.id ?? '';
        filterStatus.value = next.status ?? '';
        filterSearch.value = next.search ?? '';
        filterTrashed.value = next.trashed ?? '';
        if (next.status === 'pending' && activeTab.value === 'ledger') {
            activeTab.value = 'pending';
        }
    },
);

const applyFilters = (overrides: Partial<{ period_id: number | string; status: string; search: string; trashed: string }> = {}) => {
    router.get(
        '/zakat',
        {
            period_id: overrides.period_id ?? (filterPeriodId.value || undefined),
            status: overrides.status !== undefined ? (overrides.status || undefined) : (filterStatus.value || undefined),
            search: overrides.search !== undefined ? (overrides.search.trim() || undefined) : (filterSearch.value.trim() || undefined),
            trashed: isAdmin.value ? (overrides.trashed !== undefined ? (overrides.trashed || undefined) : (filterTrashed.value || undefined)) : undefined,
        },
        { preserveState: true, preserveScroll: true },
    );
};

const switchTab = (tab: 'input' | 'pending' | 'ledger') => {
    activeTab.value = tab;
    if (tab === 'pending') {
        filterStatus.value = 'pending';
        filterSearch.value = '';
        filterTrashed.value = '';
        applyFilters({ status: 'pending', search: '', trashed: '' });
    } else if (tab === 'ledger') {
        const nextStatus = filterStatus.value === 'pending' ? '' : filterStatus.value;
        filterStatus.value = nextStatus;
        applyFilters({ status: nextStatus });
    }
};

// Walk-In Form
const selectedPeriodSettings = computed(() => props.activePeriod?.settings ?? null);

const defaultItem = (): FormItemRow => ({
    category: 'zakat_fitrah',
    payment_medium: 'beras',
    qty: 1,
    rice_kg: selectedPeriodSettings.value?.beras_per_jiwa_kg ?? 2.5,
    cash_amount: '',
    note: '',
});

const walkInForm = useForm({
    period_id: props.activePeriod?.id ?? 0,
    ledger_ref: '',
    muzakki_name: '',
    phone: '',
    rt_rw: '',
    show_on_board: false,
    items: [defaultItem()] as FormItemRow[],
});

watch(
    () => props.activePeriod?.id,
    (id) => {
        if (id) walkInForm.period_id = id;
    },
);

const walkInErrors = computed(() => walkInForm.errors as Record<string, string>);

const itemError = (index: number, field: string): string | undefined => {
    return walkInErrors.value[`items.${index}.${field}`];
};

const addItemRow = () => {
    walkInForm.items.push({
        category: 'infaq',
        payment_medium: 'uang',
        qty: '',
        rice_kg: '',
        cash_amount: '',
        note: '',
    });
};

const removeItemRow = (index: number) => {
    if (walkInForm.items.length > 1) {
        walkInForm.items.splice(index, 1);
    }
};

const hasStandardCalc = (item: FormItemRow): boolean => {
    return item.category === 'zakat_fitrah' || (item.category === 'fidyah' && item.payment_medium === 'uang');
};

const applyStandardCalc = (item: FormItemRow) => {
    const count = Number(item.qty) || 0;
    if (count <= 0) return;
    if (item.category === 'zakat_fitrah') {
        if (item.payment_medium === 'beras') {
            item.rice_kg = Number((count * (selectedPeriodSettings.value?.beras_per_jiwa_kg ?? 2.5)).toFixed(2));
        } else {
            item.cash_amount = count * (selectedPeriodSettings.value?.uang_per_jiwa ?? 45000);
        }
    } else if (item.category === 'fidyah' && item.payment_medium === 'uang') {
        item.cash_amount = count * (selectedPeriodSettings.value?.fidyah_per_hari ?? 30000);
    }
};

const switchMedium = (item: FormItemRow, medium: 'beras' | 'uang') => {
    item.payment_medium = medium;
    if (medium === 'beras') {
        item.cash_amount = '';
        if (!item.rice_kg && hasStandardCalc(item)) applyStandardCalc(item);
    } else {
        item.rice_kg = '';
        if (!item.cash_amount && hasStandardCalc(item)) applyStandardCalc(item);
    }
};

const stepQty = (item: FormItemRow, delta: number) => {
    item.qty = Math.max(1, (Number(item.qty) || 0) + delta);
    applyStandardCalc(item);
};

const walkInTotalRice = computed(() =>
    walkInForm.items.reduce(
        (sum, item) => (item.payment_medium === 'beras' ? sum + (Number(item.rice_kg) || 0) : sum),
        0,
    ),
);

const walkInTotalCash = computed(() =>
    walkInForm.items.reduce(
        (sum, item) => (item.payment_medium === 'uang' ? sum + (Number(item.cash_amount) || 0) : sum),
        0,
    ),
);

const submitWalkIn = () => {
    walkInForm
        .transform((data) => ({
            period_id: data.period_id,
            ledger_ref: data.ledger_ref.trim() || null,
            muzakki_name: data.muzakki_name,
            phone: data.phone.trim() || null,
            rt_rw: data.rt_rw.trim() || null,
            show_on_board: data.show_on_board,
            items: data.items.map((item) => ({
                category: item.category,
                payment_medium: item.payment_medium,
                qty: item.qty === '' ? null : Number(item.qty),
                rice_kg: item.payment_medium === 'beras' && item.rice_kg !== '' ? Number(item.rice_kg) : null,
                cash_amount: item.payment_medium === 'uang' && item.cash_amount !== '' ? Number(item.cash_amount) : null,
                note: item.note.trim() || null,
            })),
        }))
        .post('/zakat', {
            preserveScroll: true,
        });
};

// Label & Category Aggregation Helpers (Strictly Separated Rice & Cash)
const categoryLabel = (key: string): string => {
    return props.categories.find((c) => c.value === key)?.label ?? key;
};

const refCode = (tx: ZakatTx): string => {
    return tx.receipt_code ?? `REF-${String(tx.id).padStart(4, '0')}`;
};

const categoryTotals = (tx: ZakatTx, catKey: string) => {
    let rice = 0;
    let cash = 0;
    let qty = 0;
    for (const item of tx.items) {
        if (item.category !== catKey) continue;
        if (item.payment_medium === 'beras') rice += Number(item.rice_kg ?? 0);
        if (item.payment_medium === 'uang') cash += Number(item.cash_amount ?? 0);
        if (item.qty) qty += Number(item.qty);
    }
    return { rice, cash, qty };
};

const ledgerColumns = [
    { key: 'zakat_fitrah', label: 'Zakat Fitrah' },
    { key: 'zakat_mal', label: 'Zakat Mal' },
    { key: 'fidyah', label: 'Fidyah' },
    { key: 'infaq', label: 'Infaq' },
    { key: 'sedekah', label: 'Sedekah' },
];

// Modals: Verify, Reject, Soft Delete
const verifyTarget = ref<ZakatTx | null>(null);
const verifyForm = useForm({ ledger_ref: '' });

const openVerifyModal = (tx: ZakatTx) => {
    verifyForm.clearErrors();
    verifyForm.ledger_ref = tx.ledger_ref ?? '';
    verifyTarget.value = tx;
};

const submitVerify = () => {
    if (!verifyTarget.value) return;
    verifyForm
        .transform((d) => ({ ledger_ref: d.ledger_ref.trim() || null }))
        .post(`/zakat/${verifyTarget.value.id}/verify`, {
            preserveScroll: true,
            onSuccess: () => {
                verifyTarget.value = null;
            },
        });
};

const rejectTarget = ref<ZakatTx | null>(null);
const rejectForm = useForm({ reject_reason: '' });

const openRejectModal = (tx: ZakatTx) => {
    rejectForm.clearErrors();
    rejectForm.reject_reason = '';
    rejectTarget.value = tx;
};

const submitReject = () => {
    if (!rejectTarget.value) return;
    rejectForm.post(`/zakat/${rejectTarget.value.id}/reject`, {
        preserveScroll: true,
        onSuccess: () => {
            rejectTarget.value = null;
        },
    });
};

const deleteTarget = ref<ZakatTx | null>(null);
const isDeleting = ref(false);

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    isDeleting.value = true;
    router.delete(`/zakat/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            deleteTarget.value = null;
        },
    });
};

const restoreTx = (tx: ZakatTx) => {
    router.post(`/zakat/${tx.id}/restore`, {}, { preserveScroll: true });
};

const closeAllModals = () => {
    verifyTarget.value = null;
    rejectTarget.value = null;
    deleteTarget.value = null;
};

const onKeyDown = (e: KeyboardEvent) => {
    if (e.key === 'Escape') closeAllModals();
};

onMounted(() => window.addEventListener('keydown', onKeyDown));
onUnmounted(() => window.removeEventListener('keydown', onKeyDown));
</script>

<template>
    <StaffLayout title="Meja Zakat">
        <Head title="Meja Zakat — Remas Ar-Ridlo" />

        <div class="space-y-6">
            <!-- Top Bar: Period Selector & Summary Strip -->
            <div class="flex flex-col justify-between gap-4 rounded-2xl border border-[#E7E5E4] bg-white p-4 sm:flex-row sm:items-center sm:p-5">
                <div class="space-y-1">
                    <p class="text-xs font-bold tracking-wide text-[#065F46] uppercase">Periode Aktif / Dipilih</p>
                    <select
                        v-model="filterPeriodId"
                        class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 pr-8 text-sm font-bold text-[#1C1917] outline-none focus:border-[#065F46]"
                        @change="applyFilters({ period_id: filterPeriodId })"
                    >
                        <option v-for="p in periods" :key="p.id" :value="p.id">
                            {{ p.name }}{{ p.is_active ? ' (Aktif)' : '' }}
                        </option>
                    </select>
                </div>

                <div v-if="summary" class="grid grid-cols-2 gap-3 sm:flex sm:items-center sm:gap-4">
                    <div class="card-rice rounded-xl px-3.5 py-2">
                        <p class="text-[10px] font-bold text-[#B45309] uppercase">Beras Sah</p>
                        <p class="text-sm font-extrabold text-[#1C1917] tabular-nums">{{ formatKg(summary.total_rice_kg) }}</p>
                    </div>
                    <div class="card-cash rounded-xl px-3.5 py-2">
                        <p class="text-[10px] font-bold text-[#065F46] uppercase">Uang Sah</p>
                        <p class="text-sm font-extrabold text-[#1C1917] tabular-nums">{{ formatRupiah(summary.total_cash_amount) }}</p>
                    </div>
                </div>
            </div>

            <!-- 3-Tab Switcher -->
            <div class="flex flex-wrap gap-2 rounded-2xl border border-[#E7E5E4] bg-white p-1.5">
                <button
                    v-if="canCreate"
                    type="button"
                    class="flex min-h-10 flex-1 items-center justify-center gap-2 rounded-xl px-4 text-sm font-bold whitespace-nowrap transition sm:flex-initial"
                    :class="
                        activeTab === 'input'
                            ? 'btn-emerald shadow-sm'
                            : 'text-[#57534E] hover:bg-[#F5F5F4] hover:text-[#1C1917]'
                    "
                    @click="switchTab('input')"
                >
                    <Plus class="h-4 w-4" />
                    Input Baru (Walk-In)
                </button>

                <button
                    type="button"
                    class="flex min-h-10 flex-1 items-center justify-center gap-2 rounded-xl px-4 text-sm font-bold whitespace-nowrap transition sm:flex-initial"
                    :class="
                        activeTab === 'pending'
                            ? 'btn-amber shadow-sm'
                            : 'text-[#57534E] hover:bg-[#F5F5F4] hover:text-[#1C1917]'
                    "
                    @click="switchTab('pending')"
                >
                    <Inbox class="h-4 w-4" />
                    Antrean Verifikasi
                    <span
                        v-if="pendingCount > 0"
                        class="rounded-full px-2 py-0.5 text-[11px] font-extrabold tabular-nums"
                        :class="
                            activeTab === 'pending'
                                ? 'bg-white/25 text-white'
                                : 'bg-[#FFFBEB] text-[#B45309] ring-1 ring-[#FDE68A]'
                        "
                    >
                        {{ pendingCount }}
                    </span>
                </button>

                <button
                    type="button"
                    class="flex min-h-10 flex-1 items-center justify-center gap-2 rounded-xl px-4 text-sm font-bold whitespace-nowrap transition sm:flex-initial"
                    :class="
                        activeTab === 'ledger'
                            ? 'btn-emerald shadow-sm'
                            : 'text-[#57534E] hover:bg-[#F5F5F4] hover:text-[#1C1917]'
                    "
                    @click="switchTab('ledger')"
                >
                    <ClipboardList class="h-4 w-4" />
                    Buku Besar (Riwayat)
                </button>
            </div>

            <!-- TAB 1: INPUT BARU (WALK-IN) -->
            <div v-if="activeTab === 'input' && canCreate">
                <div v-if="!activePeriod" class="rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] p-6 text-center text-sm font-semibold text-[#92400E]">
                    <AlertCircle class="mx-auto mb-2 h-7 w-7 text-[#D97706]" />
                    Belum ada periode aktif. Silakan aktifkan periode di menu Periode terlebih dahulu.
                </div>

                <form v-else class="grid items-start gap-6 lg:grid-cols-12" @submit.prevent="submitWalkIn">
                    <div class="space-y-5 lg:col-span-8">
                        <div
                            v-if="walkInErrors.form"
                            class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm font-medium text-[#B91C1C]"
                        >
                            {{ walkInErrors.form }}
                        </div>

                        <!-- Muzakki & Physical Ledger Ref -->
                        <div class="space-y-4 rounded-2xl border border-[#E7E5E4] bg-white p-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 class="text-base font-bold text-[#1C1917]">Identitas Muzakki (Walk-In)</h2>
                                <span class="rounded-full bg-[#ECFDF5] px-2.5 py-0.5 text-[11px] font-bold text-[#065F46]">
                                    Langsung Terverifikasi
                                </span>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label class="mb-1.5 block text-xs font-bold text-[#1C1917]" for="w_name">
                                        Nama Muzakki <span class="text-[#DC2626]">*</span>
                                    </label>
                                    <input
                                        id="w_name"
                                        v-model="walkInForm.muzakki_name"
                                        type="text"
                                        required
                                        placeholder="Contoh: Budi Santoso"
                                        class="min-h-11 w-full rounded-xl border border-[#E7E5E4] px-3.5 text-sm outline-none focus:border-[#065F46]"
                                    />
                                    <p v-if="walkInForm.errors.muzakki_name" class="mt-1 text-xs text-[#DC2626]">
                                        {{ walkInForm.errors.muzakki_name }}
                                    </p>
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold text-[#1C1917]" for="w_ledger_ref">
                                        No. Buku Besar <span class="font-normal text-[#78716C]">(opsional)</span>
                                    </label>
                                    <input
                                        id="w_ledger_ref"
                                        v-model="walkInForm.ledger_ref"
                                        type="text"
                                        placeholder="Contoh: Hal 3 - No 14"
                                        class="min-h-11 w-full rounded-xl border border-[#E7E5E4] px-3.5 text-sm outline-none focus:border-[#065F46]"
                                    />
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold text-[#1C1917]" for="w_rt_rw">
                                        RT/RW <span class="font-normal text-[#78716C]">(opsional)</span>
                                    </label>
                                    <input
                                        id="w_rt_rw"
                                        v-model="walkInForm.rt_rw"
                                        type="text"
                                        placeholder="Contoh: 02/05"
                                        class="min-h-11 w-full rounded-xl border border-[#E7E5E4] px-3.5 text-sm outline-none focus:border-[#065F46]"
                                    />
                                </div>

                                <div class="sm:col-span-2">
                                    <label class="mb-1.5 block text-xs font-bold text-[#1C1917]" for="w_phone">
                                        No. WhatsApp <span class="font-normal text-[#78716C]">(opsional, untuk kirim link kuitansi)</span>
                                    </label>
                                    <input
                                        id="w_phone"
                                        v-model="walkInForm.phone"
                                        type="tel"
                                        placeholder="081234567890"
                                        class="min-h-11 w-full rounded-xl border border-[#E7E5E4] px-3.5 text-sm tabular-nums outline-none focus:border-[#065F46]"
                                    />
                                </div>
                            </div>

                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3">
                                <input
                                    v-model="walkInForm.show_on_board"
                                    type="checkbox"
                                    class="mt-0.5 h-4 w-4 accent-[#065F46]"
                                />
                                <div class="text-xs">
                                    <p class="font-bold text-[#1C1917]">Tampilkan nama asli di Papan Live</p>
                                    <p class="text-[#57534E]">Jika mati, tampil sebagai <strong>Hamba Allah</strong> di papan publik.</p>
                                </div>
                            </label>
                        </div>

                        <!-- Multi-Item Rows -->
                        <div class="space-y-4 rounded-2xl border border-[#E7E5E4] bg-white p-5">
                            <div>
                                <h2 class="text-base font-bold text-[#1C1917]">Rincian Setoran</h2>
                                <p class="text-xs text-[#57534E]">
                                    Standar: {{ selectedPeriodSettings?.beras_per_jiwa_kg ?? 2.5 }} kg/jiwa atau
                                    {{ formatRupiah(selectedPeriodSettings?.uang_per_jiwa ?? 45000) }}/jiwa •
                                    Fidyah {{ formatRupiah(selectedPeriodSettings?.fidyah_per_hari ?? 30000) }}/hari
                                </p>
                            </div>

                            <div
                                v-for="(item, index) in walkInForm.items"
                                :key="index"
                                class="space-y-3 rounded-2xl border border-[#E7E5E4] bg-[#FAFAF9] p-4"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-[#065F46] uppercase">Baris #{{ index + 1 }}</span>
                                    <button
                                        v-if="walkInForm.items.length > 1"
                                        type="button"
                                        class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold text-[#B91C1C] hover:bg-[#FEF2F2]"
                                        @click="removeItemRow(index)"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                        Hapus
                                    </button>
                                </div>

                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Kategori</label>
                                        <select
                                            v-model="item.category"
                                            class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm font-medium outline-none focus:border-[#065F46]"
                                            @change="hasStandardCalc(item) && applyStandardCalc(item)"
                                        >
                                            <option v-for="cat in categories" :key="cat.value" :value="cat.value">
                                                {{ cat.label }}
                                            </option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Medium</label>
                                        <div class="grid grid-cols-2 gap-1.5 rounded-xl border border-[#E7E5E4] bg-white p-1">
                                            <button
                                                v-for="med in mediums"
                                                :key="med.value"
                                                type="button"
                                                class="flex min-h-9 items-center justify-center gap-1.5 rounded-lg text-xs font-bold transition"
                                                :class="
                                                    item.payment_medium === med.value
                                                        ? med.value === 'beras'
                                                            ? 'bg-[#FFFBEB] text-[#B45309] ring-1 ring-[#FDE68A]'
                                                            : 'bg-[#ECFDF5] text-[#065F46] ring-1 ring-[#A7F3D0]'
                                                        : 'text-[#57534E] hover:bg-[#F5F5F4]'
                                                "
                                                @click="switchMedium(item, med.value as 'beras' | 'uang')"
                                            >
                                                <Wheat v-if="med.value === 'beras'" class="h-3.5 w-3.5" />
                                                <Wallet v-else class="h-3.5 w-3.5" />
                                                {{ med.label }}
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div v-if="item.category === 'zakat_fitrah' || item.category === 'fidyah'">
                                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">
                                            {{ item.category === 'fidyah' ? 'Jumlah Hari' : 'Jumlah Jiwa' }}
                                        </label>
                                        <div class="flex items-center gap-2">
                                            <button
                                                type="button"
                                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-[#E7E5E4] bg-white hover:bg-[#F5F5F4]"
                                                @click="stepQty(item, -1)"
                                            >
                                                <Minus class="h-4 w-4" />
                                            </button>
                                            <input
                                                v-model="item.qty"
                                                type="number"
                                                min="1"
                                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-center text-sm font-bold tabular-nums outline-none focus:border-[#065F46]"
                                                @input="hasStandardCalc(item) && applyStandardCalc(item)"
                                            />
                                            <button
                                                type="button"
                                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-[#E7E5E4] bg-white hover:bg-[#F5F5F4]"
                                                @click="stepQty(item, 1)"
                                            >
                                                <Plus class="h-4 w-4" />
                                            </button>
                                        </div>
                                        <p v-if="itemError(index, 'qty')" class="mt-1 text-xs text-[#DC2626]">
                                            {{ itemError(index, 'qty') }}
                                        </p>
                                    </div>

                                    <div
                                        v-if="item.payment_medium === 'beras'"
                                        :class="item.category !== 'zakat_fitrah' && item.category !== 'fidyah' ? 'sm:col-span-2' : ''"
                                    >
                                        <label class="mb-1 block text-xs font-semibold text-[#B45309]">Berat Beras (kg) *</label>
                                        <input
                                            v-model="item.rice_kg"
                                            type="number"
                                            step="0.01"
                                            min="0.01"
                                            required
                                            class="min-h-11 w-full rounded-xl border border-[#FDE68A] bg-white px-3.5 text-sm font-bold tabular-nums outline-none focus:border-[#D97706]"
                                        />
                                        <p v-if="itemError(index, 'rice_kg')" class="mt-1 text-xs text-[#DC2626]">
                                            {{ itemError(index, 'rice_kg') }}
                                        </p>
                                    </div>

                                    <div
                                        v-else
                                        :class="item.category !== 'zakat_fitrah' && item.category !== 'fidyah' ? 'sm:col-span-2' : ''"
                                    >
                                        <label class="mb-1 block text-xs font-semibold text-[#065F46]">Nominal Uang (Rp) *</label>
                                        <input
                                            v-model="item.cash_amount"
                                            type="number"
                                            step="500"
                                            min="1"
                                            required
                                            class="min-h-11 w-full rounded-xl border border-[#A7F3D0] bg-white px-3.5 text-sm font-bold tabular-nums outline-none focus:border-[#065F46]"
                                        />
                                        <p v-if="itemError(index, 'cash_amount')" class="mt-1 text-xs text-[#DC2626]">
                                            {{ itemError(index, 'cash_amount') }}
                                        </p>
                                    </div>
                                </div>

                                <input
                                    v-model="item.note"
                                    type="text"
                                    placeholder="Catatan singkat (opsional)"
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-xs outline-none focus:border-[#065F46]"
                                />
                            </div>

                            <button
                                type="button"
                                class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-dashed border-[#065F46]/45 bg-[#ECFDF5]/60 px-4 text-xs font-bold text-[#065F46] hover:bg-[#ECFDF5]"
                                @click="addItemRow"
                            >
                                <Plus class="h-4 w-4" />
                                Tambah Jenis Setoran Lain
                            </button>
                        </div>
                    </div>

                    <!-- Right Sticky Total & Submit Panel -->
                    <aside class="space-y-4 rounded-2xl border border-[#E7E5E4] bg-white p-5 lg:sticky lg:top-24 lg:col-span-4">
                        <h3 class="text-sm font-bold text-[#1C1917]">Ringkasan Input</h3>
                        <div class="space-y-2.5">
                            <div class="card-rice rounded-xl p-4">
                                <p class="text-[11px] font-bold text-[#B45309] uppercase">Total Beras</p>
                                <p class="mt-0.5 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                                    {{ formatKg(walkInTotalRice) }}
                                </p>
                            </div>
                            <div class="card-cash rounded-xl p-4">
                                <p class="text-[11px] font-bold text-[#065F46] uppercase">Total Uang</p>
                                <p class="mt-0.5 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                                    {{ formatRupiah(walkInTotalCash) }}
                                </p>
                            </div>
                        </div>

                        <p class="text-xs leading-relaxed text-[#57534E]">
                            Setelah disimpan, transaksi langsung berstatus <strong>Terverifikasi</strong> dan nomor kuitansi resmi (<strong>ZKT-...</strong>) otomatis diterbitkan.
                        </p>

                        <button
                            type="submit"
                            class="btn-emerald flex min-h-12 w-full items-center justify-center gap-2 rounded-xl px-4 text-sm font-bold shadow-sm transition disabled:opacity-60"
                            :disabled="walkInForm.processing"
                        >
                            <HeartHandshake class="h-4 w-4" />
                            {{ walkInForm.processing ? 'Menyimpan...' : 'Simpan & Terbitkan Kuitansi' }}
                        </button>
                    </aside>
                </form>
            </div>

            <!-- TAB 2: ANTREAN VERIFIKASI (PENDING) -->
            <div v-else-if="activeTab === 'pending'" class="space-y-4">
                <div v-if="transactions.data.length === 0" class="rounded-2xl border border-[#E7E5E4] bg-white px-6 py-14 text-center">
                    <CheckCircle2 class="mx-auto mb-2 h-9 w-9 text-[#059669]" />
                    <p class="text-sm font-bold text-[#1C1917]">Antrean verifikasi kosong</p>
                    <p class="mt-1 text-xs text-[#57534E]">Semua pengajuan mandiri warga pada periode ini sudah diproses.</p>
                </div>

                <div v-else class="grid gap-4 md:grid-cols-2">
                    <div
                        v-for="tx in transactions.data"
                        :key="tx.id"
                        class="flex flex-col justify-between gap-4 rounded-2xl border border-[#FDE68A]/80 bg-white p-5"
                    >
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="inline-block rounded-lg border border-dashed border-[#FDE68A] bg-[#FFFBEB] px-2 py-0.5 text-[11px] font-extrabold text-[#B45309] tabular-nums">
                                        {{ refCode(tx) }}
                                    </span>
                                    <h3 class="mt-1.5 text-base font-extrabold text-[#1C1917]">{{ tx.muzakki_name }}</h3>
                                    <p class="text-xs text-[#57534E]">
                                        <span v-if="tx.rt_rw">RT/RW {{ tx.rt_rw }}</span>
                                        <span v-if="tx.rt_rw && tx.phone"> • </span>
                                        <span v-if="tx.phone" class="tabular-nums">{{ tx.phone }}</span>
                                        <span v-if="!tx.rt_rw && !tx.phone">Tanpa kontak/RT/RW</span>
                                    </p>
                                </div>
                                <StatusBadge :value="tx.status" />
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
                                    {{ categoryLabel(item.category) }}<span v-if="item.qty"> ({{ item.qty }})</span> •
                                    {{ item.payment_medium === 'beras' ? formatKg(item.rice_kg) : formatRupiah(item.cash_amount) }}
                                </span>
                            </div>

                            <p class="text-[11px] text-[#78716C] tabular-nums">
                                Masuk: {{ formatDateTime(tx.created_at) }} •
                                Papan Live: {{ tx.show_on_board ? 'Nama Asli' : 'Hamba Allah' }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 border-t border-[#E7E5E4] pt-3">
                            <template v-if="isOperatorOrAdmin && !tx.deleted_at">
                                <button
                                    type="button"
                                    class="inline-flex min-h-10 flex-1 items-center justify-center gap-1.5 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3 text-xs font-bold text-[#B91C1C] hover:bg-[#FEE2E2]"
                                    @click="openRejectModal(tx)"
                                >
                                    <XCircle class="h-4 w-4" />
                                    Tolak
                                </button>
                                <button
                                    type="button"
                                    class="btn-emerald inline-flex min-h-10 flex-1 items-center justify-center gap-1.5 rounded-xl px-3 text-xs font-bold"
                                    @click="openVerifyModal(tx)"
                                >
                                    <CheckCircle2 class="h-4 w-4" />
                                    Verifikasi
                                </button>
                            </template>
                            <Link
                                :href="`/zakat/${tx.id}`"
                                class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3 text-xs font-semibold text-[#57534E] hover:text-[#1C1917]"
                            >
                                <Eye class="h-4 w-4" />
                                Detail
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 3: BUKU BESAR (RIWAYAT) -->
            <div v-else class="space-y-4">
                <!-- Filter Bar -->
                <div class="flex flex-col gap-3 rounded-2xl border border-[#E7E5E4] bg-white p-4 sm:flex-row sm:items-center">
                    <form class="relative flex-1" @submit.prevent="applyFilters()">
                        <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-[#78716C]" />
                        <input
                            v-model="filterSearch"
                            type="search"
                            placeholder="Cari nama, kode ZKT, atau No. Buku Besar..."
                            class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] pr-3 pl-9 text-sm outline-none focus:border-[#065F46]"
                        />
                    </form>

                    <div class="flex flex-wrap gap-2">
                        <select
                            v-model="filterStatus"
                            class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-xs font-semibold outline-none focus:border-[#065F46]"
                            @change="applyFilters({ status: filterStatus })"
                        >
                            <option value="">Semua Status</option>
                            <option value="verified">Terverifikasi</option>
                            <option value="pending">Menunggu</option>
                            <option value="rejected">Ditolak</option>
                        </select>

                        <select
                            v-if="isAdmin"
                            v-model="filterTrashed"
                            class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-xs font-semibold outline-none focus:border-[#065F46]"
                            @change="applyFilters({ trashed: filterTrashed })"
                        >
                            <option value="">Aktif Saja</option>
                            <option value="with">Termasuk Arsip</option>
                            <option value="only">Hanya Arsip</option>
                        </select>

                        <button
                            type="button"
                            class="btn-emerald min-h-10 rounded-xl px-4 text-xs font-bold"
                            @click="applyFilters()"
                        >
                            Terapkan
                        </button>
                    </div>
                </div>

                <div class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white">
                    <div v-if="transactions.data.length === 0" class="px-6 py-12 text-center">
                        <ClipboardList class="mx-auto mb-2 h-8 w-8 text-[#A8A29E]" />
                        <p class="text-sm font-semibold text-[#57534E]">Tidak ada data transaksi yang cocok.</p>
                    </div>

                    <!-- Desktop Ledger Table -->
                    <div v-else class="hidden overflow-x-auto md:block">
                        <table class="w-full min-w-[980px] text-left text-xs">
                            <thead class="border-b border-[#E7E5E4] bg-[#FAFAF9] font-bold text-[#57534E] uppercase">
                                <tr>
                                    <th class="px-4 py-3">No. Buku / Kode</th>
                                    <th class="px-4 py-3">Muzakki</th>
                                    <th v-for="col in ledgerColumns" :key="col.key" class="px-3 py-3 whitespace-nowrap">
                                        {{ col.label }}
                                    </th>
                                    <th class="px-3 py-3">Status</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E7E5E4]">
                                <tr
                                    v-for="tx in transactions.data"
                                    :key="tx.id"
                                    class="hover:bg-[#FAFAF9]/80"
                                    :class="tx.deleted_at ? 'bg-[#FEF2F2]/40 opacity-80' : ''"
                                >
                                    <td class="px-4 py-3 align-top tabular-nums">
                                        <p class="font-extrabold text-[#1C1917]">{{ refCode(tx) }}</p>
                                        <p v-if="tx.ledger_ref" class="text-[11px] font-medium text-[#57534E]">
                                            {{ tx.ledger_ref }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <p class="font-bold text-[#1C1917]">{{ tx.muzakki_name }}</p>
                                        <p class="text-[11px] text-[#78716C]">
                                            {{ tx.source === 'walk_in' ? 'Walk-In' : 'Mandiri' }}
                                            <span v-if="tx.rt_rw"> • {{ tx.rt_rw }}</span>
                                        </p>
                                    </td>
                                    <td v-for="col in ledgerColumns" :key="col.key" class="px-3 py-3 align-top tabular-nums">
                                        <template v-if="categoryTotals(tx, col.key).rice > 0 || categoryTotals(tx, col.key).cash > 0">
                                            <p v-if="categoryTotals(tx, col.key).rice > 0" class="font-bold text-[#B45309]">
                                                {{ formatKg(categoryTotals(tx, col.key).rice) }}
                                            </p>
                                            <p v-if="categoryTotals(tx, col.key).cash > 0" class="font-bold text-[#065F46]">
                                                {{ formatRupiah(categoryTotals(tx, col.key).cash) }}
                                            </p>
                                            <p v-if="categoryTotals(tx, col.key).qty > 0" class="text-[10px] text-[#78716C]">
                                                {{ categoryTotals(tx, col.key).qty }} {{ col.key === 'fidyah' ? 'hari' : 'jiwa' }}
                                            </p>
                                        </template>
                                        <span v-else class="text-[#A8A29E]">-</span>
                                    </td>
                                    <td class="px-3 py-3 align-top">
                                        <StatusBadge :value="tx.status" />
                                        <p v-if="tx.deleted_at" class="mt-1 text-[10px] font-bold text-[#B91C1C]">Diarsipkan</p>
                                    </td>
                                    <td class="px-4 py-3 text-right align-top">
                                        <div class="inline-flex items-center gap-1.5">
                                            <Link
                                                :href="`/zakat/${tx.id}`"
                                                class="rounded-lg border border-[#E7E5E4] bg-white p-1.5 text-[#57534E] hover:border-[#065F46] hover:text-[#065F46]"
                                                title="Lihat Detail / Kuitansi"
                                            >
                                                <Eye class="h-4 w-4" />
                                            </Link>
                                            <button
                                                v-if="isAdmin && tx.deleted_at"
                                                type="button"
                                                class="rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] p-1.5 text-[#065F46] hover:bg-[#D1FAE5]"
                                                title="Pulihkan"
                                                @click="restoreTx(tx)"
                                            >
                                                <RotateCcw class="h-4 w-4" />
                                            </button>
                                            <button
                                                v-else-if="isOperatorOrAdmin && !tx.deleted_at"
                                                type="button"
                                                class="rounded-lg border border-[#FECACA] bg-[#FEF2F2] p-1.5 text-[#B91C1C] hover:bg-[#FEE2E2]"
                                                title="Arsipkan (Soft Delete)"
                                                @click="deleteTarget = tx"
                                            >
                                                <Trash2 class="h-4 w-4" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Stacked Ledger List -->
                    <div v-if="transactions.data.length > 0" class="divide-y divide-[#E7E5E4] md:hidden">
                        <div v-for="tx in transactions.data" :key="tx.id" class="space-y-2.5 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-xs font-extrabold text-[#065F46] tabular-nums">
                                        {{ refCode(tx) }}
                                        <span v-if="tx.ledger_ref" class="font-medium text-[#78716C]"> • {{ tx.ledger_ref }}</span>
                                    </p>
                                    <p class="font-bold text-[#1C1917]">{{ tx.muzakki_name }}</p>
                                </div>
                                <StatusBadge :value="tx.status" />
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                <span
                                    v-for="(item, idx) in tx.items"
                                    :key="idx"
                                    class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] font-semibold tabular-nums"
                                    :class="
                                        item.payment_medium === 'beras'
                                            ? 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]'
                                            : 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]'
                                    "
                                >
                                    {{ categoryLabel(item.category) }} •
                                    {{ item.payment_medium === 'beras' ? formatKg(item.rice_kg) : formatRupiah(item.cash_amount) }}
                                </span>
                            </div>
                            <div class="flex items-center gap-2 pt-1">
                                <Link
                                    :href="`/zakat/${tx.id}`"
                                    class="flex-1 rounded-xl border border-[#E7E5E4] py-2 text-center text-xs font-bold text-[#1C1917]"
                                >
                                    Detail / Kuitansi
                                </Link>
                                <button
                                    v-if="isAdmin && tx.deleted_at"
                                    type="button"
                                    class="rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-2 text-xs font-bold text-[#065F46]"
                                    @click="restoreTx(tx)"
                                >
                                    Pulihkan
                                </button>
                                <button
                                    v-else-if="isOperatorOrAdmin && !tx.deleted_at"
                                    type="button"
                                    class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3 py-2 text-xs font-bold text-[#B91C1C]"
                                    @click="deleteTarget = tx"
                                >
                                    Arsip
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagination (Pending & Ledger Tabs) -->
            <div
                v-if="activeTab !== 'input' && transactions.last_page > 1"
                class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E7E5E4] bg-white px-4 py-3 text-xs"
            >
                <p class="font-medium text-[#57534E] tabular-nums">
                    Menampilkan {{ transactions.from ?? 0 }}–{{ transactions.to ?? 0 }} dari {{ transactions.total }} data
                </p>
                <div class="flex items-center gap-2">
                    <Link
                        v-if="transactions.prev_page_url"
                        :href="transactions.prev_page_url"
                        preserve-scroll
                        class="rounded-xl border border-[#E7E5E4] px-3.5 py-2 font-semibold text-[#1C1917] hover:bg-[#F5F5F4]"
                    >
                        Sebelumnya
                    </Link>
                    <span class="px-2 font-bold text-[#065F46] tabular-nums">
                        {{ transactions.current_page }} / {{ transactions.last_page }}
                    </span>
                    <Link
                        v-if="transactions.next_page_url"
                        :href="transactions.next_page_url"
                        preserve-scroll
                        class="rounded-xl border border-[#E7E5E4] px-3.5 py-2 font-semibold text-[#1C1917] hover:bg-[#F5F5F4]"
                    >
                        Berikutnya
                    </Link>
                </div>
            </div>
        </div>

        <!-- Modal Verifikasi -->
        <div v-if="verifyTarget" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="verifyTarget = null" />
            <div class="relative z-10 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-start justify-between">
                    <div>
                        <p class="text-xs font-bold text-[#065F46] uppercase">Konfirmasi Verifikasi</p>
                        <h3 class="text-lg font-extrabold text-[#1C1917]">{{ verifyTarget.muzakki_name }}</h3>
                    </div>
                    <button type="button" class="rounded-lg p-1 hover:bg-[#F5F5F4]" @click="verifyTarget = null">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <form class="space-y-4" @submit.prevent="submitVerify">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#1C1917]" for="v_ledger_ref">
                            No. Buku Besar <span class="font-normal text-[#78716C]">(opsional)</span>
                        </label>
                        <input
                            id="v_ledger_ref"
                            v-model="verifyForm.ledger_ref"
                            type="text"
                            placeholder="Contoh: Hal 3 - No 14"
                            class="min-h-11 w-full rounded-xl border border-[#E7E5E4] px-3.5 text-sm outline-none focus:border-[#065F46]"
                        />
                        <p v-if="verifyForm.errors.ledger_ref" class="mt-1 text-xs text-[#DC2626]">
                            {{ verifyForm.errors.ledger_ref }}
                        </p>
                    </div>
                    <p class="text-xs text-[#57534E]">
                        Setelah diverifikasi, nomor kuitansi resmi (<strong>ZKT-...</strong>) akan langsung terbit dan transaksi masuk ke Papan Rekap Live.
                    </p>
                    <div class="flex gap-2">
                        <button
                            type="button"
                            class="min-h-11 flex-1 rounded-xl border border-[#E7E5E4] text-sm font-semibold text-[#57534E]"
                            @click="verifyTarget = null"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="btn-emerald min-h-11 flex-1 rounded-xl text-sm font-bold disabled:opacity-60"
                            :disabled="verifyForm.processing"
                        >
                            {{ verifyForm.processing ? 'Memproses...' : 'Ya, Verifikasi' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tolak -->
        <div v-if="rejectTarget" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="rejectTarget = null" />
            <div class="relative z-10 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-start justify-between">
                    <div>
                        <p class="text-xs font-bold text-[#B91C1C] uppercase">Tolak Pengajuan</p>
                        <h3 class="text-lg font-extrabold text-[#1C1917]">{{ rejectTarget.muzakki_name }}</h3>
                    </div>
                    <button type="button" class="rounded-lg p-1 hover:bg-[#F5F5F4]" @click="rejectTarget = null">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <form class="space-y-4" @submit.prevent="submitReject">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#1C1917]" for="r_reason">
                            Alasan Penolakan <span class="text-[#DC2626]">*</span>
                        </label>
                        <textarea
                            id="r_reason"
                            v-model="rejectForm.reject_reason"
                            rows="3"
                            required
                            minlength="3"
                            placeholder="Contoh: Pengajuan duplikat atau belum ada konfirmasi pembayaran"
                            class="w-full rounded-xl border border-[#E7E5E4] px-3.5 py-2.5 text-sm outline-none focus:border-[#B91C1C]"
                        />
                        <p v-if="rejectForm.errors.reject_reason" class="mt-1 text-xs text-[#DC2626]">
                            {{ rejectForm.errors.reject_reason }}
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <button
                            type="button"
                            class="min-h-11 flex-1 rounded-xl border border-[#E7E5E4] text-sm font-semibold text-[#57534E]"
                            @click="rejectTarget = null"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="min-h-11 flex-1 rounded-xl bg-[#DC2626] text-sm font-bold text-white hover:bg-[#B91C1C] disabled:opacity-60"
                            :disabled="rejectForm.processing"
                        >
                            {{ rejectForm.processing ? 'Memproses...' : 'Tolak Pengajuan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Arsipkan (Soft Delete) -->
        <div v-if="deleteTarget" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="deleteTarget = null" />
            <div class="relative z-10 w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-extrabold text-[#1C1917]">Arsipkan Transaksi?</h3>
                <p class="mt-2 text-sm text-[#57534E]">
                    Data <strong>{{ deleteTarget.muzakki_name }}</strong> ({{ refCode(deleteTarget) }}) akan dipindahkan ke arsip (<em>soft delete</em>) dan tidak lagi dihitung di papan rekap.
                </p>
                <div class="mt-5 flex gap-2">
                    <button
                        type="button"
                        class="min-h-11 flex-1 rounded-xl border border-[#E7E5E4] text-sm font-semibold text-[#57534E]"
                        @click="deleteTarget = null"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="min-h-11 flex-1 rounded-xl bg-[#DC2626] text-sm font-bold text-white hover:bg-[#B91C1C] disabled:opacity-60"
                        :disabled="isDeleting"
                        @click="confirmDelete"
                    >
                        {{ isDeleting ? 'Mengarsipkan...' : 'Ya, Arsipkan' }}
                    </button>
                </div>
            </div>
        </div>
    </StaffLayout>
</template>