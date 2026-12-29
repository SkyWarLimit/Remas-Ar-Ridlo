<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    Archive,
    Check,
    CheckCircle2,
    ClipboardList,
    ExternalLink,
    Eye,
    EyeOff,
    FileImage,
    ImagePlus,
    Plus,
    RotateCcw,
    Search,
    Trash2,
    Users,
    Wallet,
    Wheat,
    X,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { formatDateTime, formatKg, formatRupiah } from '@/lib/format';

interface OptionItem {
    value: string;
    label: string;
}

interface PeriodItem {
    id: number;
    name: string;
    is_active: boolean;
    settings: Record<string, number> | null;
}

interface ZakatItemRow {
    id: number;
    category: string;
    payment_medium: 'beras' | 'uang';
    qty: number | null;
    rice_kg: number | string | null;
    cash_amount: number | null;
    note: string | null;
}

interface ZakatTransactionRow {
    id: number;
    period_id: number;
    receipt_code: string | null;
    ledger_ref: string | null;
    muzakki_name: string;
    phone: string | null;
    rt_rw: string | null;
    address: string | null;
    hide_address_on_board: boolean;
    show_on_board: boolean;
    status: 'pending' | 'verified' | 'rejected';
    source: 'walk_in' | 'self_service';
    reject_reason: string | null;
    has_payment_proof: boolean;
    payment_proof_url: string | null;
    created_at: string;
    verified_at: string | null;
    deleted_at: string | null;
    items: ZakatItemRow[];
    creator: { id: number; name: string } | null;
    verifier: { id: number; name: string } | null;
}

interface Paginator<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: { url: string | null; label: string; active: boolean }[];
}

interface WalkInItemInput {
    category: string;
    payment_medium: 'beras' | 'uang';
    qty: string | number;
    rice_kg: string | number;
    cash_amount: string | number;
    note: string;
}

const props = defineProps<{
    transactions: Paginator<ZakatTransactionRow>;
    pendingCount: number;
    periods: PeriodItem[];
    activePeriod: PeriodItem | null;
    summary: {
        total_transactions: number;
        total_fitrah_jiwa: number;
        total_rice_kg: number;
        total_cash_amount: number;
    } | null;
    filters: {
        period_id: number | null;
        status: string;
        search: string;
        trashed: string;
    };
    categories: OptionItem[];
    mediums: OptionItem[];
    canCreate: boolean;
}>();

const page = usePage();
const user = computed(() => (page.props.auth as Record<string, any> | undefined)?.user ?? null);
const isAdmin = computed(() => user.value?.role === 'system_admin');
const isOperatorOrAdmin = computed(() => ['system_admin', 'operator'].includes(user.value?.role ?? ''));

type TabKey = 'verify' | 'walkin' | 'ledger';

const resolveInitialTab = (): TabKey => {
    if (props.filters.status === 'pending') return 'verify';
    if (
        props.filters.search ||
        props.filters.trashed ||
        props.filters.status === 'verified' ||
        props.filters.status === 'rejected'
    ) {
        return 'ledger';
    }
    return props.pendingCount > 0 ? 'verify' : 'ledger';
};

const activeTab = ref<TabKey>(resolveInitialTab());

const filterState = ref({
    period_id: props.filters.period_id ?? props.activePeriod?.id ?? '',
    status: props.filters.status ?? '',
    search: props.filters.search ?? '',
    trashed: props.filters.trashed ?? '',
});

const applyFilters = (overrides: Partial<typeof filterState.value> = {}) => {
    filterState.value = { ...filterState.value, ...overrides };
    const query: Record<string, any> = {};
    if (filterState.value.period_id) query.period_id = filterState.value.period_id;
    if (filterState.value.status) query.status = filterState.value.status;
    if (filterState.value.search.trim()) query.search = filterState.value.search.trim();
    if (isAdmin.value && filterState.value.trashed) query.trashed = filterState.value.trashed;

    router.get('/zakat', query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const switchTab = (tab: TabKey) => {
    activeTab.value = tab;
    if (tab === 'verify') {
        applyFilters({ status: 'pending', trashed: '', search: '' });
    } else if (tab === 'ledger' && props.filters.status === 'pending') {
        applyFilters({ status: '' });
    }
};

const categoryLabelMap = computed(() => {
    const map: Record<string, string> = {};
    props.categories.forEach((c) => {
        map[c.value] = c.label;
    });
    return map;
});

const refCode = (tx: ZakatTransactionRow) =>
    tx.receipt_code || `REF-${String(tx.id).padStart(4, '0')}`;

const sourceLabel = (source: string) =>
    source === 'self_service' ? 'Mandiri' : 'Walk-In';

const paginationLabel = (label: string) => {
    if (label.toLowerCase().includes('previous')) return '‹ Sebelumnya';
    if (label.toLowerCase().includes('next')) return 'Berikutnya ›';
    return label.replace(/&laquo;|&raquo;/g, '').trim();
};

const itemAmountText = (item: ZakatItemRow) =>
    item.payment_medium === 'beras' ? formatKg(item.rice_kg) : formatRupiah(item.cash_amount);

// --- Walk-in Form ---
const emptyItem = (): WalkInItemInput => ({
    category: props.categories[0]?.value ?? 'zakat_fitrah',
    payment_medium: 'beras',
    qty: 1,
    rice_kg: '',
    cash_amount: '',
    note: '',
});

const walkInForm = useForm({
    period_id: props.activePeriod?.id ?? props.periods[0]?.id ?? 0,
    ledger_ref: '',
    muzakki_name: '',
    phone: '',
    rt_rw: '',
    address: '',
    show_on_board: true,
    hide_address_on_board: false,
    payment_proof: null as File | null,
    items: [emptyItem()] as WalkInItemInput[],
});

const walkInErrors = computed(() => walkInForm.errors as Record<string, string>);
const proofInputRef = ref<HTMLInputElement | null>(null);
const proofPreviewUrl = ref<string | null>(null);

const selectedWalkInPeriod = computed(
    () => props.periods.find((p) => p.id === Number(walkInForm.period_id)) ?? props.activePeriod,
);

const clearProofFile = () => {
    if (proofPreviewUrl.value) {
        URL.revokeObjectURL(proofPreviewUrl.value);
        proofPreviewUrl.value = null;
    }
    walkInForm.payment_proof = null;
    if (proofInputRef.value) proofInputRef.value.value = '';
};

const onProofChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;

    if (proofPreviewUrl.value) {
        URL.revokeObjectURL(proofPreviewUrl.value);
        proofPreviewUrl.value = null;
    }

    walkInForm.clearErrors('payment_proof');
    walkInForm.payment_proof = file;

    if (file) {
        proofPreviewUrl.value = URL.createObjectURL(file);
    }
};

const addItemRow = () => {
    if (walkInForm.items.length >= 20) return;
    walkInForm.items.push(emptyItem());
};

const removeItemRow = (idx: number) => {
    if (walkInForm.items.length <= 1) return;
    walkInForm.items.splice(idx, 1);
};

const onMediumChange = (item: WalkInItemInput) => {
    if (item.payment_medium === 'beras') {
        item.cash_amount = '';
    } else {
        item.rice_kg = '';
    }
};

const applyStandardRate = (item: WalkInItemInput) => {
    const settings = selectedWalkInPeriod.value?.settings ?? {};
    const qty = Number(item.qty || 1);
    if (!Number.isFinite(qty) || qty <= 0) return;

    if (item.category === 'zakat_fitrah' && item.payment_medium === 'beras' && settings.beras_per_jiwa) {
        item.rice_kg = Number((qty * Number(settings.beras_per_jiwa)).toFixed(2));
    } else if (item.category === 'zakat_fitrah' && item.payment_medium === 'uang' && settings.uang_per_jiwa) {
        item.cash_amount = Math.round(qty * Number(settings.uang_per_jiwa));
    } else if (item.category === 'fidyah' && item.payment_medium === 'uang' && settings.fidyah_per_hari) {
        item.cash_amount = Math.round(qty * Number(settings.fidyah_per_hari));
    }
};

const submitWalkIn = () => {
    walkInForm
        .transform((d) => ({
            period_id: Number(d.period_id),
            ledger_ref: d.ledger_ref.trim() || null,
            muzakki_name: d.muzakki_name.trim(),
            phone: d.phone.trim(),
            rt_rw: d.rt_rw.trim() || null,
            address: d.address.trim(),
            show_on_board: d.show_on_board ? 1 : 0,
            hide_address_on_board: d.hide_address_on_board ? 1 : 0,
            payment_proof: d.payment_proof,
            items: d.items.map((item) => ({
                category: item.category,
                payment_medium: item.payment_medium,
                qty: item.qty === '' ? null : Number(item.qty),
                rice_kg: item.payment_medium === 'beras' && item.rice_kg !== '' ? Number(item.rice_kg) : null,
                cash_amount: item.payment_medium === 'uang' && item.cash_amount !== '' ? Math.round(Number(item.cash_amount)) : null,
                note: item.note.trim() || null,
            })),
        }))
        .post('/zakat', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => clearProofFile(),
        });
};

// --- Verify & Reject Modals ---
const verifyTarget = ref<ZakatTransactionRow | null>(null);
const verifyForm = useForm({ ledger_ref: '' });

const openVerifyModal = (tx: ZakatTransactionRow) => {
    verifyTarget.value = tx;
    verifyForm.clearErrors();
    verifyForm.ledger_ref = tx.ledger_ref ?? '';
};

const submitVerify = () => {
    if (!verifyTarget.value) return;
    verifyForm.post(`/zakat/${verifyTarget.value.id}/verify`, {
        preserveScroll: true,
        onSuccess: () => {
            verifyTarget.value = null;
        },
    });
};

const rejectTarget = ref<ZakatTransactionRow | null>(null);
const rejectForm = useForm({ reject_reason: '' });

const openRejectModal = (tx: ZakatTransactionRow) => {
    rejectTarget.value = tx;
    rejectForm.clearErrors();
    rejectForm.reject_reason = '';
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

// --- Payment Proof Preview Modal ---
const proofModalTx = ref<ZakatTransactionRow | null>(null);

const archiveTx = (tx: ZakatTransactionRow) => {
    if (!window.confirm(`Arsipkan (soft delete) transaksi ${refCode(tx)} atas nama ${tx.muzakki_name}?`)) return;
    router.delete(`/zakat/${tx.id}`, { preserveScroll: true });
};

const restoreTx = (tx: ZakatTransactionRow) => {
    router.post(`/zakat/${tx.id}/restore`, {}, { preserveScroll: true });
};

const handleKeyDown = (event: KeyboardEvent) => {
    if (event.key === 'Escape') {
        proofModalTx.value = null;
        verifyTarget.value = null;
        rejectTarget.value = null;
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleKeyDown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleKeyDown);
    if (proofPreviewUrl.value) URL.revokeObjectURL(proofPreviewUrl.value);
});
</script>

<template>
    <StaffLayout title="Meja Zakat & Donasi">
        <Head title="Meja Zakat & Donasi — Remas Ar-Ridlo" />

        <div class="space-y-5">
            <!-- Header & KPI Strip -->
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                <div>
                    <h2 class="text-xl font-extrabold tracking-tight text-[#1C1917]">Meja Zakat &amp; Donasi</h2>
                    <p class="mt-0.5 text-sm text-[#57534E]">
                        {{ activePeriod?.name ?? 'Pilih periode aktif' }} • Pisahkan beras dan uang, cek bukti transfer sebelum verifikasi.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-if="canCreate"
                        type="button"
                        class="btn-emerald inline-flex min-h-10 items-center gap-1.5 rounded-xl px-4 text-xs font-bold shadow-sm transition"
                        @click="activeTab = 'walkin'"
                    >
                        <Plus class="h-4 w-4" />
                        Input Walk-In
                    </button>
                </div>
            </div>

            <div v-if="summary" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="card-rice flex items-center justify-between rounded-2xl p-4">
                    <div>
                        <p class="text-[11px] font-bold text-[#B45309] uppercase">Total Beras</p>
                        <p class="mt-0.5 text-xl font-extrabold text-[#1C1917] tabular-nums">{{ formatKg(summary.total_rice_kg) }}</p>
                    </div>
                    <Wheat class="h-6 w-6 text-[#D97706]" />
                </div>
                <div class="card-cash flex items-center justify-between rounded-2xl p-4">
                    <div>
                        <p class="text-[11px] font-bold text-[#065F46] uppercase">Total Uang</p>
                        <p class="mt-0.5 text-xl font-extrabold text-[#1C1917] tabular-nums">{{ formatRupiah(summary.total_cash_amount) }}</p>
                    </div>
                    <Wallet class="h-6 w-6 text-[#065F46]" />
                </div>
                <div class="flex items-center justify-between rounded-2xl border border-[#E7E5E4] bg-white p-4">
                    <div>
                        <p class="text-[11px] font-bold text-[#57534E] uppercase">Fitrah / Sah</p>
                        <p class="mt-0.5 text-xl font-extrabold text-[#1C1917] tabular-nums">
                            {{ summary.total_fitrah_jiwa }} <span class="text-xs font-semibold text-[#57534E]">jiwa ({{ summary.total_transactions }})</span>
                        </p>
                    </div>
                    <Users class="h-6 w-6 text-[#065F46]" />
                </div>
                <button
                    type="button"
                    class="flex items-center justify-between rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] p-4 text-left transition hover:opacity-90"
                    @click="switchTab('verify')"
                >
                    <div>
                        <p class="text-[11px] font-bold text-[#B45309] uppercase">Menunggu Cek</p>
                        <p class="mt-0.5 text-xl font-extrabold text-[#1C1917] tabular-nums">{{ pendingCount }} pengajuan</p>
                    </div>
                    <ClipboardList class="h-6 w-6 text-[#B45309]" />
                </button>
            </div>

            <!-- Tabs -->
            <div class="flex flex-wrap gap-2 border-b border-[#E7E5E4] pb-2">
                <button
                    type="button"
                    class="inline-flex min-h-10 items-center gap-2 rounded-xl px-4 text-sm font-bold transition"
                    :class="
                        activeTab === 'verify'
                            ? 'bg-[#ECFDF5] text-[#065F46] ring-1 ring-[#A7F3D0]'
                            : 'text-[#57534E] hover:bg-[#F5F5F4] hover:text-[#1C1917]'
                    "
                    @click="switchTab('verify')"
                >
                    Antrean Verifikasi
                    <span
                        v-if="pendingCount > 0"
                        class="rounded-full bg-[#FFFBEB] px-2 py-0.5 text-[11px] font-extrabold text-[#B45309] ring-1 ring-[#FDE68A] tabular-nums"
                    >
                        {{ pendingCount }}
                    </span>
                </button>

                <button
                    v-if="canCreate"
                    type="button"
                    class="inline-flex min-h-10 items-center gap-2 rounded-xl px-4 text-sm font-bold transition"
                    :class="
                        activeTab === 'walkin'
                            ? 'bg-[#ECFDF5] text-[#065F46] ring-1 ring-[#A7F3D0]'
                            : 'text-[#57534E] hover:bg-[#F5F5F4] hover:text-[#1C1917]'
                    "
                    @click="activeTab = 'walkin'"
                >
                    Input Baru Walk-In
                </button>

                <button
                    type="button"
                    class="inline-flex min-h-10 items-center gap-2 rounded-xl px-4 text-sm font-bold transition"
                    :class="
                        activeTab === 'ledger'
                            ? 'bg-[#ECFDF5] text-[#065F46] ring-1 ring-[#A7F3D0]'
                            : 'text-[#57534E] hover:bg-[#F5F5F4] hover:text-[#1C1917]'
                    "
                    @click="switchTab('ledger')"
                >
                    Buku Besar (Riwayat)
                </button>
            </div>

            <!-- TAB: Input Walk-In -->
            <section v-if="activeTab === 'walkin' && canCreate" class="rounded-2xl border border-[#E7E5E4] bg-white p-5 sm:p-6">
                <div class="mb-5 border-b border-[#E7E5E4] pb-3">
                    <h3 class="text-base font-extrabold text-[#1C1917]">Input Transaksi Meja Panitia (Walk-In)</h3>
                    <p class="mt-0.5 text-xs text-[#57534E]">
                        Transaksi walk-in langsung berstatus <strong>Terverifikasi</strong> dan otomatis menerbitkan kode kuitansi resmi.
                    </p>
                </div>

                <form class="space-y-6" @submit.prevent="submitWalkIn">
                    <div
                        v-if="walkInErrors.form"
                        class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-xs font-semibold text-[#B91C1C]"
                    >
                        {{ walkInErrors.form }}
                    </div>

                    <!-- Identitas Muzakki -->
                    <div class="space-y-4">
                        <h4 class="text-xs font-bold tracking-wide text-[#065F46] uppercase">1. Identitas Muzakki</h4>
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-xs font-bold text-[#1C1917]">Periode *</label>
                                <select
                                    v-model="walkInForm.period_id"
                                    required
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                >
                                    <option v-for="p in periods" :key="p.id" :value="p.id">
                                        {{ p.name }}{{ p.is_active ? ' (Aktif)' : '' }}
                                    </option>
                                </select>
                                <p v-if="walkInErrors.period_id" class="mt-1 text-xs text-[#B91C1C]">{{ walkInErrors.period_id }}</p>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-bold text-[#1C1917]">Nama Muzakki *</label>
                                <input
                                    v-model="walkInForm.muzakki_name"
                                    type="text"
                                    required
                                    placeholder="Contoh: Bpk. Ahmad Fauzi"
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                />
                                <p v-if="walkInErrors.muzakki_name" class="mt-1 text-xs text-[#B91C1C]">{{ walkInErrors.muzakki_name }}</p>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-bold text-[#1C1917]">No. WhatsApp / HP *</label>
                                <input
                                    v-model="walkInForm.phone"
                                    type="tel"
                                    required
                                    placeholder="081234567890"
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums"
                                />
                                <p v-if="walkInErrors.phone" class="mt-1 text-xs text-[#B91C1C]">{{ walkInErrors.phone }}</p>
                            </div>

                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-xs font-bold text-[#1C1917]">Alamat Lengkap *</label>
                                <textarea
                                    v-model="walkInForm.address"
                                    rows="2"
                                    required
                                    placeholder="Jl. / Gang / No. Rumah / Dusun"
                                    class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm"
                                />
                                <p v-if="walkInErrors.address" class="mt-1 text-xs text-[#B91C1C]">{{ walkInErrors.address }}</p>
                            </div>

                            <div class="space-y-3">
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-[#1C1917]">
                                        RT / RW <span class="font-normal text-[#78716C]">(opsional)</span>
                                    </label>
                                    <input
                                        v-model="walkInForm.rt_rw"
                                        type="text"
                                        placeholder="002/005"
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                    />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-[#1C1917]">
                                        Ref. Buku Besar Fisik <span class="font-normal text-[#78716C]">(opsional)</span>
                                    </label>
                                    <input
                                        v-model="walkInForm.ledger_ref"
                                        type="text"
                                        placeholder="Contoh: Hal 3 - No 14"
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Checkbox Privasi (Arah Berkebalikan — Dibuat Jelas) -->
                        <div class="grid gap-3 md:grid-cols-2">
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5">
                                <input
                                    v-model="walkInForm.show_on_board"
                                    type="checkbox"
                                    class="mt-0.5 h-4 w-4 rounded accent-[#065F46]"
                                />
                                <div class="text-xs leading-relaxed">
                                    <p class="font-bold text-[#1C1917]">Tampilkan nama di Papan Rekap Live</p>
                                    <p class="text-[#57534E]">Jika tidak dicentang, nama disamarkan menjadi <strong>Hamba Allah</strong> di papan publik.</p>
                                </div>
                            </label>

                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-[#FDE68A] bg-[#FFFBEB] p-3.5">
                                <input
                                    v-model="walkInForm.hide_address_on_board"
                                    type="checkbox"
                                    class="mt-0.5 h-4 w-4 rounded accent-[#D97706]"
                                />
                                <div class="text-xs leading-relaxed">
                                    <p class="font-bold text-[#B45309]">Jangan tampilkan alamat di papan publik</p>
                                    <p class="text-[#57534E]">
                                        <strong>Perhatian:</strong> Jika tidak dicentang, alamat akan tampil di Papan Rekap Live. Alamat asli tetap tercantum di kuitansi resmi.
                                    </p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Rincian Setoran -->
                    <div class="space-y-3 border-t border-[#E7E5E4] pt-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h4 class="text-xs font-bold tracking-wide text-[#065F46] uppercase">2. Rincian Setoran</h4>
                            <button
                                type="button"
                                class="inline-flex min-h-9 items-center gap-1 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3 text-xs font-bold text-[#065F46] hover:opacity-90"
                                @click="addItemRow"
                            >
                                <Plus class="h-3.5 w-3.5" />
                                Tambah Baris
                            </button>
                        </div>

                        <div
                            v-for="(item, idx) in walkInForm.items"
                            :key="idx"
                            class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4"
                        >
                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12">
                                <div class="lg:col-span-3">
                                    <label class="mb-1 block text-[11px] font-bold text-[#57534E]">Kategori *</label>
                                    <select
                                        v-model="item.category"
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-2.5 text-sm"
                                    >
                                        <option v-for="c in categories" :key="c.value" :value="c.value">{{ c.label }}</option>
                                    </select>
                                </div>

                                <div class="lg:col-span-2">
                                    <label class="mb-1 block text-[11px] font-bold text-[#57534E]">Medium *</label>
                                    <select
                                        v-model="item.payment_medium"
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-2.5 text-sm"
                                        @change="onMediumChange(item)"
                                    >
                                        <option v-for="m in mediums" :key="m.value" :value="m.value">{{ m.label }}</option>
                                    </select>
                                </div>

                                <div class="lg:col-span-2">
                                    <label class="mb-1 block text-[11px] font-bold text-[#57534E]">
                                        {{ item.category === 'fidyah' ? 'Jml Hari' : 'Jml Jiwa' }}
                                    </label>
                                    <input
                                        v-model="item.qty"
                                        type="number"
                                        min="1"
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-2.5 text-sm tabular-nums"
                                    />
                                </div>

                                <div class="lg:col-span-3">
                                    <div class="mb-1 flex items-center justify-between">
                                        <label class="text-[11px] font-bold text-[#57534E]">
                                            {{ item.payment_medium === 'beras' ? 'Berat Beras (kg) *' : 'Nominal Uang (Rp) *' }}
                                        </label>
                                        <button
                                            v-if="item.category === 'zakat_fitrah' || item.category === 'fidyah'"
                                            type="button"
                                            class="text-[10px] font-bold text-[#065F46] hover:underline"
                                            @click="applyStandardRate(item)"
                                        >
                                            Hitung standar
                                        </button>
                                    </div>
                                    <input
                                        v-if="item.payment_medium === 'beras'"
                                        v-model="item.rice_kg"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        placeholder="2.50"
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-2.5 text-sm tabular-nums"
                                    />
                                    <input
                                        v-else
                                        v-model="item.cash_amount"
                                        type="number"
                                        min="1"
                                        placeholder="45000"
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-2.5 text-sm tabular-nums"
                                    />
                                    <p v-if="walkInErrors[`items.${idx}.rice_kg`]" class="mt-1 text-[11px] text-[#B91C1C]">
                                        {{ walkInErrors[`items.${idx}.rice_kg`] }}
                                    </p>
                                    <p v-if="walkInErrors[`items.${idx}.cash_amount`]" class="mt-1 text-[11px] text-[#B91C1C]">
                                        {{ walkInErrors[`items.${idx}.cash_amount`] }}
                                    </p>
                                </div>

                                <div class="flex items-end gap-2 lg:col-span-2">
                                    <input
                                        v-model="item.note"
                                        type="text"
                                        placeholder="Catatan (opsional)"
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-2.5 text-xs"
                                    />
                                    <button
                                        v-if="walkInForm.items.length > 1"
                                        type="button"
                                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-[#FECACA] bg-[#FEF2F2] text-[#B91C1C]"
                                        aria-label="Hapus baris"
                                        @click="removeItemRow(idx)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </div>
                            </div>
                        </div>
                        <p v-if="walkInErrors.items" class="text-xs text-[#B91C1C]">{{ walkInErrors.items }}</p>
                    </div>

                    <!-- Bukti Pembayaran Opsional -->
                    <div class="space-y-3 border-t border-[#E7E5E4] pt-5">
                        <h4 class="text-xs font-bold tracking-wide text-[#065F46] uppercase">
                            3. Bukti Pembayaran <span class="font-normal text-[#78716C] normal-case">(opsional untuk walk-in tunai)</span>
                        </h4>
                        <div class="flex flex-wrap items-start gap-4 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4">
                            <div
                                v-if="proofPreviewUrl"
                                class="h-24 w-24 shrink-0 overflow-hidden rounded-xl border border-[#A7F3D0] bg-white"
                            >
                                <img :src="proofPreviewUrl" alt="Pratinjau bukti transfer" class="h-full w-full object-cover" />
                            </div>
                            <div class="space-y-2">
                                <input
                                    ref="proofInputRef"
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    class="hidden"
                                    @change="onProofChange"
                                />
                                <p class="text-xs text-[#57534E]">
                                    Unggah foto/screenshot jika muzakki membayar via transfer/QRIS di tempat. File disimpan privat khusus pengurus (PNG/JPG/WebP, maks 2 MB).
                                </p>
                                <div class="flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3 text-xs font-semibold text-[#1C1917] hover:bg-[#F5F5F4]"
                                        @click="proofInputRef?.click()"
                                    >
                                        <ImagePlus class="h-3.5 w-3.5" />
                                        {{ walkInForm.payment_proof ? 'Ganti File' : 'Pilih Bukti Transfer' }}
                                    </button>
                                    <button
                                        v-if="walkInForm.payment_proof"
                                        type="button"
                                        class="inline-flex min-h-9 items-center rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3 text-xs font-semibold text-[#B91C1C]"
                                        @click="clearProofFile"
                                    >
                                        Hapus Pilihan
                                    </button>
                                </div>
                                <p v-if="walkInErrors.payment_proof" class="text-xs font-medium text-[#B91C1C]">
                                    {{ walkInErrors.payment_proof }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-[#E7E5E4] pt-4">
                        <button
                            type="submit"
                            :disabled="walkInForm.processing"
                            class="btn-emerald inline-flex min-h-11 items-center gap-2 rounded-xl px-6 text-sm font-bold disabled:opacity-60"
                        >
                            <CheckCircle2 class="h-4 w-4" />
                            {{ walkInForm.processing ? 'Menyimpan...' : 'Simpan & Terbitkan Kuitansi' }}
                        </button>
                    </div>
                </form>
            </section>

            <!-- TAB: Antrean Verifikasi & Buku Besar -->
            <section v-else class="space-y-4">
                <!-- Filter Bar -->
                <div class="grid gap-3 rounded-2xl border border-[#E7E5E4] bg-white p-4 sm:grid-cols-2 lg:grid-cols-12">
                    <div class="lg:col-span-4">
                        <label class="mb-1 block text-[11px] font-bold text-[#57534E]">Cari Nama / Kuitansi / Ref Buku</label>
                        <div class="relative">
                            <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-[#78716C]" />
                            <input
                                v-model="filterState.search"
                                type="text"
                                placeholder="Tekan Enter untuk mencari..."
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] pr-3 pl-9 text-sm"
                                @keyup.enter="applyFilters()"
                            />
                        </div>
                    </div>

                    <div class="lg:col-span-3">
                        <label class="mb-1 block text-[11px] font-bold text-[#57534E]">Periode</label>
                        <select
                            v-model="filterState.period_id"
                            class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                            @change="applyFilters()"
                        >
                            <option v-for="p in periods" :key="p.id" :value="p.id">
                                {{ p.name }}{{ p.is_active ? ' (Aktif)' : '' }}
                            </option>
                        </select>
                    </div>

                    <div v-if="activeTab === 'ledger'" class="lg:col-span-2">
                        <label class="mb-1 block text-[11px] font-bold text-[#57534E]">Status</label>
                        <select
                            v-model="filterState.status"
                            class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                            @change="applyFilters()"
                        >
                            <option value="">Semua Status</option>
                            <option value="verified">Terverifikasi</option>
                            <option value="pending">Menunggu</option>
                            <option value="rejected">Ditolak</option>
                        </select>
                    </div>

                    <div v-if="isAdmin && activeTab === 'ledger'" class="lg:col-span-2">
                        <label class="mb-1 block text-[11px] font-bold text-[#57534E]">Arsip</label>
                        <select
                            v-model="filterState.trashed"
                            class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                            @change="applyFilters()"
                        >
                            <option value="">Data Aktif</option>
                            <option value="with">Termasuk Arsip</option>
                            <option value="only">Hanya Arsip</option>
                        </select>
                    </div>

                    <div class="flex items-end" :class="activeTab === 'ledger' ? (isAdmin ? 'lg:col-span-1' : 'lg:col-span-3') : 'lg:col-span-5'">
                        <button
                            type="button"
                            class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-xs font-bold text-[#1C1917] hover:bg-[#F5F5F4]"
                            @click="applyFilters()"
                        >
                            Terapkan
                        </button>
                    </div>
                </div>

                <!-- List -->
                <div class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white">
                    <div v-if="transactions.data.length === 0" class="px-5 py-12 text-center">
                        <ClipboardList class="mx-auto mb-2 h-8 w-8 text-[#78716C]" />
                        <p class="text-sm font-semibold text-[#57534E]">
                            {{ activeTab === 'verify' ? 'Tidak ada pengajuan yang menunggu verifikasi.' : 'Belum ada data transaksi sesuai filter.' }}
                        </p>
                    </div>

                    <!-- Desktop Table -->
                    <div v-else class="hidden overflow-x-auto md:block">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-[#E7E5E4] bg-[#FAFAF9] text-xs font-bold text-[#57534E] uppercase">
                                <tr>
                                    <th class="px-4 py-3">Kode / Ref</th>
                                    <th class="px-4 py-3">Muzakki &amp; Alamat</th>
                                    <th class="px-4 py-3">Rincian Setoran</th>
                                    <th class="px-4 py-3">Bukti</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E7E5E4]">
                                <tr
                                    v-for="tx in transactions.data"
                                    :key="tx.id"
                                    :class="tx.deleted_at ? 'opacity-60' : 'hover:bg-[#FAFAF9]'"
                                >
                                    <td class="px-4 py-3.5 align-top">
                                        <p class="font-bold text-[#1C1917] tabular-nums">{{ refCode(tx) }}</p>
                                        <p v-if="tx.ledger_ref" class="text-[11px] font-medium text-[#57534E]">
                                            Buku: {{ tx.ledger_ref }}
                                        </p>
                                        <span class="mt-1 inline-block rounded-full bg-[#F5F5F4] px-2 py-0.5 text-[10px] font-bold text-[#57534E]">
                                            {{ sourceLabel(tx.source) }}
                                        </span>
                                    </td>
                                    <td class="max-w-[240px] px-4 py-3.5 align-top">
                                        <p class="font-bold text-[#1C1917]">{{ tx.muzakki_name }}</p>
                                        <p v-if="tx.phone" class="text-xs text-[#57534E] tabular-nums">{{ tx.phone }}</p>
                                        <p v-if="tx.address" class="mt-0.5 text-xs leading-snug text-[#57534E]">
                                            {{ tx.address }}<span v-if="tx.rt_rw"> (RT/RW {{ tx.rt_rw }})</span>
                                        </p>
                                        <div class="mt-1 flex flex-wrap gap-1">
                                            <span
                                                v-if="!tx.show_on_board"
                                                class="inline-flex items-center gap-1 rounded-full bg-[#F5F5F4] px-2 py-0.5 text-[10px] font-semibold text-[#57534E]"
                                            >
                                                <EyeOff class="h-2.5 w-2.5" /> Hamba Allah
                                            </span>
                                            <span
                                                v-if="tx.hide_address_on_board"
                                                class="inline-flex items-center gap-1 rounded-full border border-[#FDE68A] bg-[#FFFBEB] px-2 py-0.5 text-[10px] font-semibold text-[#B45309]"
                                            >
                                                <EyeOff class="h-2.5 w-2.5" /> Alamat disembunyikan
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <div class="flex flex-wrap gap-1.5">
                                            <span
                                                v-for="item in tx.items"
                                                :key="item.id"
                                                class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] font-semibold tabular-nums"
                                                :class="
                                                    item.payment_medium === 'beras'
                                                        ? 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]'
                                                        : 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]'
                                                "
                                            >
                                                {{ categoryLabelMap[item.category] ?? item.category }}
                                                <span v-if="item.qty">({{ item.qty }})</span>
                                                • {{ itemAmountText(item) }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <button
                                            v-if="tx.has_payment_proof && tx.payment_proof_url"
                                            type="button"
                                            class="inline-flex items-center gap-1 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-1 text-xs font-bold text-[#065F46] hover:opacity-90"
                                            @click="proofModalTx = tx"
                                        >
                                            <FileImage class="h-3.5 w-3.5" />
                                            Lihat
                                        </button>
                                        <span v-else class="text-xs text-[#78716C]">-</span>
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <StatusBadge :value="tx.status" />
                                        <p class="mt-1 text-[10px] text-[#78716C] tabular-nums">
                                            {{ formatDateTime(tx.verified_at || tx.created_at) }}
                                        </p>
                                        <p v-if="tx.deleted_at" class="mt-0.5 inline-flex items-center gap-1 text-[10px] font-bold text-[#B91C1C]">
                                            <Archive class="h-3 w-3" /> Diarsipkan
                                        </p>
                                    </td>
                                    <td class="px-4 py-3.5 text-right align-top">
                                        <div class="flex flex-wrap justify-end gap-1.5">
                                            <template v-if="tx.deleted_at && isAdmin">
                                                <button
                                                    type="button"
                                                    class="inline-flex items-center gap-1 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-1 text-xs font-bold text-[#065F46]"
                                                    @click="restoreTx(tx)"
                                                >
                                                    <RotateCcw class="h-3.5 w-3.5" /> Pulihkan
                                                </button>
                                            </template>
                                            <template v-else>
                                                <button
                                                    v-if="isOperatorOrAdmin && tx.status === 'pending'"
                                                    type="button"
                                                    class="btn-emerald inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-bold"
                                                    @click="openVerifyModal(tx)"
                                                >
                                                    <Check class="h-3.5 w-3.5" /> Verifikasi
                                                </button>
                                                <button
                                                    v-if="isOperatorOrAdmin && tx.status === 'pending'"
                                                    type="button"
                                                    class="inline-flex items-center gap-1 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-2.5 py-1 text-xs font-bold text-[#B91C1C]"
                                                    @click="openRejectModal(tx)"
                                                >
                                                    <X class="h-3.5 w-3.5" /> Tolak
                                                </button>
                                                <Link
                                                    :href="`/zakat/${tx.id}`"
                                                    class="inline-flex items-center gap-1 rounded-lg border border-[#E7E5E4] bg-white px-2.5 py-1 text-xs font-semibold text-[#1C1917] hover:bg-[#F5F5F4]"
                                                >
                                                    <Eye class="h-3.5 w-3.5" /> Detail
                                                </Link>
                                                <button
                                                    v-if="isOperatorOrAdmin"
                                                    type="button"
                                                    class="inline-flex items-center rounded-lg border border-[#FECACA] bg-[#FEF2F2] p-1.5 text-[#B91C1C]"
                                                    title="Arsipkan"
                                                    @click="archiveTx(tx)"
                                                >
                                                    <Trash2 class="h-3.5 w-3.5" />
                                                </button>
                                            </template>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Stacked Cards -->
                    <div v-if="transactions.data.length > 0" class="divide-y divide-[#E7E5E4] md:hidden">
                        <div v-for="tx in transactions.data" :key="tx.id" class="space-y-2.5 p-4" :class="tx.deleted_at ? 'opacity-60' : ''">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold text-[#065F46] tabular-nums">{{ refCode(tx) }} • {{ sourceLabel(tx.source) }}</p>
                                    <p class="text-sm font-extrabold text-[#1C1917]">{{ tx.muzakki_name }}</p>
                                </div>
                                <StatusBadge :value="tx.status" />
                            </div>
                            <p v-if="tx.phone" class="text-xs text-[#57534E] tabular-nums">{{ tx.phone }}</p>
                            <p v-if="tx.address" class="text-xs text-[#57534E]">
                                {{ tx.address }}<span v-if="tx.rt_rw"> (RT/RW {{ tx.rt_rw }})</span>
                            </p>
                            <div class="flex flex-wrap gap-1.5">
                                <span
                                    v-for="item in tx.items"
                                    :key="item.id"
                                    class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] font-semibold tabular-nums"
                                    :class="
                                        item.payment_medium === 'beras'
                                            ? 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]'
                                            : 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]'
                                    "
                                >
                                    {{ categoryLabelMap[item.category] ?? item.category }} • {{ itemAmountText(item) }}
                                </span>
                            </div>
                            <div class="flex flex-wrap gap-2 pt-1">
                                <button
                                    v-if="tx.has_payment_proof && tx.payment_proof_url"
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-1.5 text-xs font-bold text-[#065F46]"
                                    @click="proofModalTx = tx"
                                >
                                    <FileImage class="h-3.5 w-3.5" /> Bukti Bayar
                                </button>
                                <button
                                    v-if="!tx.deleted_at && isOperatorOrAdmin && tx.status === 'pending'"
                                    type="button"
                                    class="btn-emerald inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-bold"
                                    @click="openVerifyModal(tx)"
                                >
                                    <Check class="h-3.5 w-3.5" /> Verifikasi
                                </button>
                                <button
                                    v-if="!tx.deleted_at && isOperatorOrAdmin && tx.status === 'pending'"
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-2.5 py-1.5 text-xs font-bold text-[#B91C1C]"
                                    @click="openRejectModal(tx)"
                                >
                                    <X class="h-3.5 w-3.5" /> Tolak
                                </button>
                                <Link
                                    v-if="!tx.deleted_at"
                                    :href="`/zakat/${tx.id}`"
                                    class="inline-flex items-center gap-1 rounded-lg border border-[#E7E5E4] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#1C1917]"
                                >
                                    <Eye class="h-3.5 w-3.5" /> Detail
                                </Link>
                                <button
                                    v-if="tx.deleted_at && isAdmin"
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-1.5 text-xs font-bold text-[#065F46]"
                                    @click="restoreTx(tx)"
                                >
                                    <RotateCcw class="h-3.5 w-3.5" /> Pulihkan
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div
                        v-if="transactions.last_page > 1"
                        class="flex flex-wrap items-center justify-between gap-3 border-t border-[#E7E5E4] px-4 py-3 text-xs text-[#57534E]"
                    >
                        <p class="tabular-nums">Menampilkan {{ transactions.from ?? 0 }}–{{ transactions.to ?? 0 }} dari {{ transactions.total }} data</p>
                        <div class="flex flex-wrap gap-1">
                            <template v-for="(link, idx) in transactions.links" :key="idx">
                                <Link
                                    v-if="link.url"
                                    :href="link.url"
                                    preserve-scroll
                                    class="rounded-lg border px-2.5 py-1 font-semibold transition"
                                    :class="
                                        link.active
                                            ? 'border-[#065F46] bg-[#ECFDF5] text-[#065F46]'
                                            : 'border-[#E7E5E4] bg-white text-[#57534E] hover:bg-[#F5F5F4]'
                                    "
                                >
                                    {{ paginationLabel(link.label) }}
                                </Link>
                                <span v-else class="rounded-lg border border-[#E7E5E4] px-2.5 py-1 opacity-50">
                                    {{ paginationLabel(link.label) }}
                                </span>
                            </template>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Modal Verifikasi -->
        <div v-if="verifyTarget" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/45" @click="verifyTarget = null" />
            <div class="relative z-10 w-full max-w-md rounded-2xl border border-[#E7E5E4] bg-white p-5 shadow-xl">
                <div class="mb-3 flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold text-[#065F46] uppercase">Konfirmasi Verifikasi</p>
                        <h3 class="text-base font-extrabold text-[#1C1917]">{{ verifyTarget.muzakki_name }}</h3>
                    </div>
                    <button type="button" class="rounded-lg p-1 text-[#57534E] hover:bg-[#F5F5F4]" @click="verifyTarget = null">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <p class="mb-3 text-xs text-[#57534E]">
                    Pastikan beras atau uang sudah benar-benar diterima. Nomor kuitansi resmi <code>ZKT-...</code> akan otomatis diterbitkan.
                </p>
                <div v-if="verifyTarget.has_payment_proof && verifyTarget.payment_proof_url" class="mb-3 overflow-hidden rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-2">
                    <img :src="verifyTarget.payment_proof_url" alt="Bukti pembayaran" class="max-h-48 w-full rounded-lg object-contain" />
                </div>
                <form class="space-y-4" @submit.prevent="submitVerify">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#1C1917]">Ref. Buku Besar Fisik <span class="font-normal text-[#78716C]">(opsional)</span></label>
                        <input
                            v-model="verifyForm.ledger_ref"
                            type="text"
                            placeholder="Contoh: Hal 4 - No 02"
                            class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                        />
                    </div>
                    <div class="flex gap-2">
                        <button type="button" class="min-h-10 flex-1 rounded-xl border border-[#E7E5E4] text-xs font-bold text-[#57534E]" @click="verifyTarget = null">Batal</button>
                        <button type="submit" :disabled="verifyForm.processing" class="btn-emerald min-h-10 flex-1 rounded-xl text-xs font-bold disabled:opacity-60">
                            {{ verifyForm.processing ? 'Memproses...' : 'Sah & Terbitkan Kuitansi' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tolak -->
        <div v-if="rejectTarget" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/45" @click="rejectTarget = null" />
            <div class="relative z-10 w-full max-w-md rounded-2xl border border-[#E7E5E4] bg-white p-5 shadow-xl">
                <div class="mb-3 flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold text-[#B91C1C] uppercase">Tolak Pengajuan</p>
                        <h3 class="text-base font-extrabold text-[#1C1917]">{{ rejectTarget.muzakki_name }}</h3>
                    </div>
                    <button type="button" class="rounded-lg p-1 text-[#57534E] hover:bg-[#F5F5F4]" @click="rejectTarget = null">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <form class="space-y-4" @submit.prevent="submitReject">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#1C1917]">Alasan Penolakan *</label>
                        <textarea
                            v-model="rejectForm.reject_reason"
                            rows="3"
                            required
                            placeholder="Contoh: Dana belum masuk / bukti transfer tidak terbaca"
                            class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm"
                        />
                        <p v-if="rejectForm.errors.reject_reason" class="mt-1 text-xs text-[#B91C1C]">{{ rejectForm.errors.reject_reason }}</p>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" class="min-h-10 flex-1 rounded-xl border border-[#E7E5E4] text-xs font-bold text-[#57534E]" @click="rejectTarget = null">Batal</button>
                        <button type="submit" :disabled="rejectForm.processing" class="min-h-10 flex-1 rounded-xl border border-[#FECACA] bg-[#FEF2F2] text-xs font-bold text-[#B91C1C] disabled:opacity-60">
                            {{ rejectForm.processing ? 'Menolak...' : 'Tolak Pengajuan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Pratinjau Bukti Pembayaran Privat -->
        <div v-if="proofModalTx" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/70" @click="proofModalTx = null" />
            <div class="relative z-10 w-full max-w-2xl rounded-2xl border border-[#E7E5E4] bg-white p-4 shadow-xl sm:p-5">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold text-[#065F46] uppercase">Bukti Pembayaran Privat</p>
                        <p class="text-sm font-extrabold text-[#1C1917]">{{ refCode(proofModalTx) }} — {{ proofModalTx.muzakki_name }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a
                            v-if="proofModalTx.payment_proof_url"
                            :href="proofModalTx.payment_proof_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 rounded-lg border border-[#E7E5E4] px-2.5 py-1.5 text-xs font-semibold text-[#1C1917]"
                        >
                            <ExternalLink class="h-3.5 w-3.5" /> Tab Baru
                        </a>
                        <button type="button" class="rounded-lg p-1.5 text-[#57534E] hover:bg-[#F5F5F4]" @click="proofModalTx = null">
                            <X class="h-5 w-5" />
                        </button>
                    </div>
                </div>
                <img
                    v-if="proofModalTx.payment_proof_url"
                    :src="proofModalTx.payment_proof_url"
                    alt="Bukti pembayaran"
                    class="max-h-[75vh] w-full rounded-xl bg-[#FAFAF9] object-contain"
                />
            </div>
        </div>
    </StaffLayout>
</template>