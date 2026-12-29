<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowLeft,
    Check,
    CheckCircle2,
    Copy,
    ExternalLink,
    FileEdit,
    Info,
    MessageCircle,
    Plus,
    Trash2,
    Wallet,
    Wheat,
    X,
    XCircle,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';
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
    note: string | null;
}

const props = defineProps<{
    transaction: {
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
        period?: { id: number; name: string; settings: Record<string, any> | null } | null;
        items: ZakatItem[];
        creator?: { id: number; name: string } | null;
        verifier?: { id: number; name: string } | null;
    };
    receiptUrl: string | null;
    waShareUrl: string | null;
    canUpdate: boolean;
    canVerify: boolean;
    canReject: boolean;
    canDelete: boolean;
}>();

const categoryOptions = [
    { value: 'zakat_fitrah', label: 'Zakat Fitrah' },
    { value: 'zakat_mal', label: 'Zakat Mal' },
    { value: 'fidyah', label: 'Fidyah' },
    { value: 'infaq', label: 'Infaq' },
    { value: 'sedekah', label: 'Sedekah' },
];

const categoryLabel = (key: string): string => {
    return categoryOptions.find((c) => c.value === key)?.label ?? key;
};

const displayCode = computed(
    () => props.transaction.receipt_code ?? `REF-${String(props.transaction.id).padStart(4, '0')}`,
);

const totalRiceKg = computed(() =>
    props.transaction.items
        .filter((i) => i.payment_medium === 'beras')
        .reduce((sum, i) => sum + Number(i.rice_kg ?? 0), 0),
);

const totalCashAmount = computed(() =>
    props.transaction.items
        .filter((i) => i.payment_medium === 'uang')
        .reduce((sum, i) => sum + Number(i.cash_amount ?? 0), 0),
);

const copied = ref(false);
const copyReceiptLink = async () => {
    if (!props.receiptUrl) return;
    try {
        await navigator.clipboard.writeText(props.receiptUrl);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2500);
    } catch {
        copied.value = false;
    }
};

// Modals
const verifyModalOpen = ref(false);
const rejectModalOpen = ref(false);
const editModalOpen = ref(false);
const deleteModalOpen = ref(false);
const isDeleting = ref(false);

const verifyForm = useForm({
    ledger_ref: props.transaction.ledger_ref ?? '',
});

const openVerifyModal = () => {
    verifyForm.clearErrors();
    verifyForm.ledger_ref = props.transaction.ledger_ref ?? '';
    verifyModalOpen.value = true;
};

const submitVerify = () => {
    verifyForm
        .transform((d) => ({ ledger_ref: d.ledger_ref.trim() || null }))
        .post(`/zakat/${props.transaction.id}/verify`, {
            preserveScroll: true,
            onSuccess: () => {
                verifyModalOpen.value = false;
            },
        });
};

const rejectForm = useForm({
    reject_reason: '',
});

const openRejectModal = () => {
    rejectForm.clearErrors();
    rejectForm.reject_reason = '';
    rejectModalOpen.value = true;
};

const submitReject = () => {
    rejectForm.post(`/zakat/${props.transaction.id}/reject`, {
        preserveScroll: true,
        onSuccess: () => {
            rejectModalOpen.value = false;
        },
    });
};

const editForm = useForm({
    ledger_ref: '',
    muzakki_name: '',
    phone: '',
    rt_rw: '',
    show_on_board: false,
    items: [] as Array<{
        category: string;
        payment_medium: 'beras' | 'uang';
        qty: number | string;
        rice_kg: number | string;
        cash_amount: number | string;
        note: string;
    }>,
});

const editErrors = computed(() => editForm.errors as Record<string, string>);

const openEditModal = () => {
    editForm.clearErrors();
    editForm.ledger_ref = props.transaction.ledger_ref ?? '';
    editForm.muzakki_name = props.transaction.muzakki_name;
    editForm.phone = props.transaction.phone ?? '';
    editForm.rt_rw = props.transaction.rt_rw ?? '';
    editForm.show_on_board = Boolean(props.transaction.show_on_board);
    editForm.items = props.transaction.items.map((i) => ({
        category: i.category,
        payment_medium: i.payment_medium,
        qty: i.qty ?? '',
        rice_kg: i.rice_kg ?? '',
        cash_amount: i.cash_amount ?? '',
        note: i.note ?? '',
    }));
    editModalOpen.value = true;
};

const addEditItem = () => {
    editForm.items.push({
        category: 'infaq',
        payment_medium: 'uang',
        qty: '',
        rice_kg: '',
        cash_amount: '',
        note: '',
    });
};

const removeEditItem = (index: number) => {
    if (editForm.items.length > 1) editForm.items.splice(index, 1);
};

const submitEdit = () => {
    editForm
        .transform((d) => ({
            ledger_ref: d.ledger_ref.trim() || null,
            muzakki_name: d.muzakki_name,
            phone: d.phone.trim() || null,
            rt_rw: d.rt_rw.trim() || null,
            show_on_board: d.show_on_board,
            items: d.items.map((item) => ({
                category: item.category,
                payment_medium: item.payment_medium,
                qty: item.qty === '' ? null : Number(item.qty),
                rice_kg: item.payment_medium === 'beras' && item.rice_kg !== '' ? Number(item.rice_kg) : null,
                cash_amount: item.payment_medium === 'uang' && item.cash_amount !== '' ? Number(item.cash_amount) : null,
                note: item.note.trim() || null,
            })),
        }))
        .put(`/zakat/${props.transaction.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                editModalOpen.value = false;
            },
        });
};

const confirmDelete = () => {
    isDeleting.value = true;
    router.delete(`/zakat/${props.transaction.id}`, {
        onFinish: () => {
            isDeleting.value = false;
            deleteModalOpen.value = false;
        },
    });
};

const onKeyDown = (e: KeyboardEvent) => {
    if (e.key === 'Escape') {
        verifyModalOpen.value = false;
        rejectModalOpen.value = false;
        editModalOpen.value = false;
        deleteModalOpen.value = false;
    }
};

onMounted(() => window.addEventListener('keydown', onKeyDown));
onUnmounted(() => window.removeEventListener('keydown', onKeyDown));
</script>

<template>
    <StaffLayout :title="`Detail Zakat — ${displayCode}`">
        <Head :title="`${displayCode} — Remas Ar-Ridlo`" />

        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <Link
                    href="/zakat"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#57534E] hover:text-[#065F46]"
                >
                    <ArrowLeft class="h-4 w-4" />
                    Kembali ke Meja Zakat
                </Link>

                <div class="flex flex-wrap gap-2">
                    <button
                        v-if="canUpdate"
                        type="button"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3.5 text-xs font-bold text-[#1C1917] hover:bg-[#F5F5F4]"
                        @click="openEditModal"
                    >
                        <FileEdit class="h-4 w-4" />
                        Edit
                    </button>
                    <button
                        v-if="canReject"
                        type="button"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3.5 text-xs font-bold text-[#B91C1C] hover:bg-[#FEE2E2]"
                        @click="openRejectModal"
                    >
                        <XCircle class="h-4 w-4" />
                        Tolak
                    </button>
                    <button
                        v-if="canVerify"
                        type="button"
                        class="btn-emerald inline-flex min-h-10 items-center gap-1.5 rounded-xl px-4 text-xs font-bold"
                        @click="openVerifyModal"
                    >
                        <CheckCircle2 class="h-4 w-4" />
                        Verifikasi &amp; Terbitkan Kuitansi
                    </button>
                    <button
                        v-if="canDelete"
                        type="button"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-[#FECACA] bg-white px-3.5 text-xs font-bold text-[#B91C1C] hover:bg-[#FEF2F2]"
                        @click="deleteModalOpen = true"
                    >
                        <Trash2 class="h-4 w-4" />
                        Arsipkan
                    </button>
                </div>
            </div>

            <div
                v-if="transaction.deleted_at"
                class="flex items-center gap-2 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm font-semibold text-[#B91C1C]"
            >
                <AlertCircle class="h-4 w-4 shrink-0" />
                Transaksi ini sedang berada di arsip (soft deleted) sejak {{ formatDateTime(transaction.deleted_at) }}.
            </div>

            <div
                v-if="transaction.status === 'rejected' && transaction.reject_reason"
                class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm text-[#B91C1C]"
            >
                <p class="font-bold">Alasan Penolakan:</p>
                <p class="mt-0.5">{{ transaction.reject_reason }}</p>
            </div>

            <div class="grid items-start gap-6 lg:grid-cols-12">
                <!-- Left: Ticket Card -->
                <article class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white shadow-sm lg:col-span-7">
                    <div class="bg-accent-strip h-2 w-full" />
                    <div class="space-y-5 p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-bold tracking-wide text-[#065F46] uppercase">
                                    {{ transaction.receipt_code ? 'Nomor Kuitansi Resmi' : 'Kode Referensi Sementara' }}
                                </p>
                                <h2 class="mt-1 text-2xl font-extrabold tracking-wide text-[#1C1917] tabular-nums sm:text-3xl">
                                    {{ displayCode }}
                                </h2>
                                <p v-if="transaction.ledger_ref" class="mt-1 text-xs font-medium text-[#57534E]">
                                    No. Buku Besar: <strong>{{ transaction.ledger_ref }}</strong>
                                </p>
                            </div>
                            <StatusBadge :value="transaction.status" />
                        </div>

                        <div class="border-t border-dashed border-[#D6D3D1] pt-5">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="card-rice rounded-xl p-4">
                                    <div class="flex items-center gap-1.5 text-[11px] font-bold text-[#B45309] uppercase">
                                        <Wheat class="h-3.5 w-3.5" />
                                        Total Beras
                                    </div>
                                    <p class="mt-1 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                                        {{ formatKg(totalRiceKg) }}
                                    </p>
                                </div>
                                <div class="card-cash rounded-xl p-4">
                                    <div class="flex items-center gap-1.5 text-[11px] font-bold text-[#065F46] uppercase">
                                        <Wallet class="h-3.5 w-3.5" />
                                        Total Uang
                                    </div>
                                    <p class="mt-1 text-2xl font-extrabold text-[#1C1917] tabular-nums">
                                        {{ formatRupiah(totalCashAmount) }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-2.5 pt-1">
                            <p class="text-xs font-bold tracking-wide text-[#57534E] uppercase">Rincian Setoran</p>
                            <div class="divide-y divide-[#E7E5E4] rounded-xl border border-[#E7E5E4] bg-[#FAFAF9]">
                                <div
                                    v-for="(item, idx) in transaction.items"
                                    :key="idx"
                                    class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm"
                                >
                                    <div>
                                        <p class="font-bold text-[#1C1917]">{{ categoryLabel(item.category) }}</p>
                                        <p class="text-xs text-[#78716C]">
                                            <span v-if="item.qty" class="tabular-nums">
                                                {{ item.qty }} {{ item.category === 'fidyah' ? 'hari' : 'jiwa' }}
                                            </span>
                                            <span v-if="item.qty && item.note"> • </span>
                                            <span v-if="item.note">{{ item.note }}</span>
                                        </p>
                                    </div>
                                    <span
                                        class="rounded-full border px-2.5 py-0.5 text-xs font-bold tabular-nums"
                                        :class="
                                            item.payment_medium === 'beras'
                                                ? 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]'
                                                : 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]'
                                        "
                                    >
                                        {{ item.payment_medium === 'beras' ? formatKg(item.rice_kg) : formatRupiah(item.cash_amount) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </article>

                <!-- Right: Metadata & Digital Receipt Sharing -->
                <aside class="space-y-4 lg:col-span-5">
                    <div class="rounded-2xl border border-[#E7E5E4] bg-white p-5">
                        <h3 class="mb-3 text-sm font-bold text-[#1C1917]">Informasi Transaksi</h3>
                        <dl class="space-y-2.5 text-sm">
                            <div class="flex justify-between gap-3">
                                <dt class="text-[#57534E]">Muzakki</dt>
                                <dd class="text-right font-bold text-[#1C1917]">{{ transaction.muzakki_name }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-[#57534E]">No. WhatsApp</dt>
                                <dd class="text-right font-semibold text-[#1C1917] tabular-nums">
                                    {{ transaction.phone || '-' }}
                                </dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-[#57534E]">RT/RW</dt>
                                <dd class="text-right font-semibold text-[#1C1917]">{{ transaction.rt_rw || '-' }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-[#57534E]">Periode</dt>
                                <dd class="text-right font-semibold text-[#1C1917]">{{ transaction.period?.name || '-' }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-[#57534E]">Sumber</dt>
                                <dd class="text-right font-semibold text-[#1C1917]">
                                    {{ transaction.source === 'walk_in' ? 'Input Meja (Walk-In)' : 'Pengajuan Mandiri' }}
                                </dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-[#57534E]">Papan Publik</dt>
                                <dd class="text-right font-semibold text-[#1C1917]">
                                    {{ transaction.show_on_board ? 'Tampilkan Nama Asli' : 'Hamba Allah' }}
                                </dd>
                            </div>
                            <div class="flex justify-between gap-3 border-t border-[#E7E5E4] pt-2.5 text-xs">
                                <dt class="text-[#78716C]">Dicatat</dt>
                                <dd class="text-right font-medium text-[#57534E] tabular-nums">
                                    {{ formatDateTime(transaction.created_at) }}
                                    <span v-if="transaction.creator">({{ transaction.creator.name }})</span>
                                </dd>
                            </div>
                            <div v-if="transaction.verified_at" class="flex justify-between gap-3 text-xs">
                                <dt class="text-[#78716C]">Diverifikasi</dt>
                                <dd class="text-right font-medium text-[#57534E] tabular-nums">
                                    {{ formatDateTime(transaction.verified_at) }}
                                    <span v-if="transaction.verifier">({{ transaction.verifier.name }})</span>
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div v-if="receiptUrl" class="space-y-3 rounded-2xl border border-[#A7F3D0] bg-[#ECFDF5]/60 p-5">
                        <h3 class="text-sm font-bold text-[#065F46]">Kuitansi Digital Siap Dibagikan</h3>
                        <a
                            v-if="waShareUrl"
                            :href="waShareUrl"
                            target="_blank"
                            rel="noopener"
                            class="btn-emerald flex min-h-11 w-full items-center justify-center gap-2 rounded-xl px-4 text-sm font-bold shadow-sm"
                        >
                            <MessageCircle class="h-4 w-4" />
                            Kirim ke WhatsApp Muzakki
                        </a>
                        <p v-else class="flex items-start gap-1.5 text-xs text-[#57534E]">
                            <Info class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#065F46]" />
                            Nomor WhatsApp muzakki belum diisi — salin tautan kuitansi di bawah untuk dibagikan manual.
                        </p>

                        <div class="grid grid-cols-2 gap-2">
                            <a
                                :href="receiptUrl"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3 text-xs font-bold text-[#1C1917] hover:bg-[#F5F5F4]"
                            >
                                <ExternalLink class="h-3.5 w-3.5" />
                                Buka Kuitansi
                            </a>
                            <button
                                type="button"
                                class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3 text-xs font-bold text-[#1C1917] hover:bg-[#F5F5F4]"
                                @click="copyReceiptLink"
                            >
                                <Check v-if="copied" class="h-3.5 w-3.5 text-[#059669]" />
                                <Copy v-else class="h-3.5 w-3.5" />
                                {{ copied ? 'Tersalin!' : 'Salin Link' }}
                            </button>
                        </div>
                    </div>
                    <div v-else class="rounded-2xl border border-[#E7E5E4] bg-white p-4 text-xs text-[#57534E]">
                        <p class="flex items-start gap-2">
                            <Info class="mt-0.5 h-4 w-4 shrink-0 text-[#D97706]" />
                            Tautan kuitansi resmi baru tersedia setelah status transaksi menjadi <strong>Terverifikasi</strong>.
                        </p>
                    </div>
                </aside>
            </div>
        </div>

        <!-- Modal Verifikasi -->
        <div v-if="verifyModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="verifyModalOpen = false" />
            <div class="relative z-10 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-extrabold text-[#1C1917]">Verifikasi Transaksi</h3>
                    <button type="button" class="rounded-lg p-1 hover:bg-[#F5F5F4]" @click="verifyModalOpen = false">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <form class="space-y-4" @submit.prevent="submitVerify">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#1C1917]" for="show_v_ledger">
                            No. Buku Besar <span class="font-normal text-[#78716C]">(opsional)</span>
                        </label>
                        <input
                            id="show_v_ledger"
                            v-model="verifyForm.ledger_ref"
                            type="text"
                            placeholder="Contoh: Hal 3 - No 14"
                            class="min-h-11 w-full rounded-xl border border-[#E7E5E4] px-3.5 text-sm outline-none focus:border-[#065F46]"
                        />
                    </div>
                    <div class="flex gap-2">
                        <button
                            type="button"
                            class="min-h-11 flex-1 rounded-xl border border-[#E7E5E4] text-sm font-semibold text-[#57534E]"
                            @click="verifyModalOpen = false"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="btn-emerald min-h-11 flex-1 rounded-xl text-sm font-bold disabled:opacity-60"
                            :disabled="verifyForm.processing"
                        >
                            {{ verifyForm.processing ? 'Memproses...' : 'Terbitkan Kuitansi' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tolak -->
        <div v-if="rejectModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="rejectModalOpen = false" />
            <div class="relative z-10 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-extrabold text-[#1C1917]">Tolak Pengajuan</h3>
                    <button type="button" class="rounded-lg p-1 hover:bg-[#F5F5F4]" @click="rejectModalOpen = false">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <form class="space-y-4" @submit.prevent="submitReject">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#1C1917]" for="show_r_reason">
                            Alasan Penolakan *
                        </label>
                        <textarea
                            id="show_r_reason"
                            v-model="rejectForm.reject_reason"
                            rows="3"
                            required
                            minlength="3"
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
                            @click="rejectModalOpen = false"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="min-h-11 flex-1 rounded-xl bg-[#DC2626] text-sm font-bold text-white hover:bg-[#B91C1C] disabled:opacity-60"
                            :disabled="rejectForm.processing"
                        >
                            Tolak
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Transaksi -->
        <div v-if="editModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="editModalOpen = false" />
            <div class="relative z-10 max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-extrabold text-[#1C1917]">Edit Transaksi Zakat</h3>
                    <button type="button" class="rounded-lg p-1 hover:bg-[#F5F5F4]" @click="editModalOpen = false">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form class="space-y-4" @submit.prevent="submitEdit">
                    <div
                        v-if="editErrors.form"
                        class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3.5 py-2.5 text-xs font-medium text-[#B91C1C]"
                    >
                        {{ editErrors.form }}
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-bold">Nama Muzakki *</label>
                            <input
                                v-model="editForm.muzakki_name"
                                type="text"
                                required
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] px-3 text-sm outline-none focus:border-[#065F46]"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold">No. Buku Besar</label>
                            <input
                                v-model="editForm.ledger_ref"
                                type="text"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] px-3 text-sm outline-none focus:border-[#065F46]"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold">RT/RW</label>
                            <input
                                v-model="editForm.rt_rw"
                                type="text"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] px-3 text-sm outline-none focus:border-[#065F46]"
                            />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-bold">No. WhatsApp</label>
                            <input
                                v-model="editForm.phone"
                                type="tel"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] px-3 text-sm tabular-nums outline-none focus:border-[#065F46]"
                            />
                        </div>
                    </div>

                    <label class="flex items-center gap-2.5 text-xs font-semibold text-[#1C1917]">
                        <input v-model="editForm.show_on_board" type="checkbox" class="h-4 w-4 accent-[#065F46]" />
                        Tampilkan nama asli di Papan Rekap Live
                    </label>

                    <div class="space-y-3 border-t border-[#E7E5E4] pt-4">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-bold text-[#1C1917] uppercase">Rincian Setoran</p>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 rounded-lg bg-[#ECFDF5] px-2.5 py-1 text-xs font-bold text-[#065F46]"
                                @click="addEditItem"
                            >
                                <Plus class="h-3.5 w-3.5" /> Tambah Baris
                            </button>
                        </div>

                        <div
                            v-for="(item, idx) in editForm.items"
                            :key="idx"
                            class="grid gap-2 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 sm:grid-cols-12 sm:items-end"
                        >
                            <div class="sm:col-span-4">
                                <label class="mb-1 block text-[10px] font-bold text-[#57534E]">Kategori</label>
                                <select v-model="item.category" class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-white px-2 text-xs">
                                    <option v-for="c in categoryOptions" :key="c.value" :value="c.value">{{ c.label }}</option>
                                </select>
                            </div>
                            <div class="sm:col-span-3">
                                <label class="mb-1 block text-[10px] font-bold text-[#57534E]">Medium</label>
                                <select v-model="item.payment_medium" class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-white px-2 text-xs">
                                    <option value="beras">Beras</option>
                                    <option value="uang">Uang</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-[10px] font-bold text-[#57534E]">Qty</label>
                                <input v-model="item.qty" type="number" min="1" class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-white px-2 text-xs tabular-nums" />
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-[10px] font-bold" :class="item.payment_medium === 'beras' ? 'text-[#B45309]' : 'text-[#065F46]'">
                                    {{ item.payment_medium === 'beras' ? 'Kg' : 'Rp' }}
                                </label>
                                <input
                                    v-if="item.payment_medium === 'beras'"
                                    v-model="item.rice_kg"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    required
                                    class="min-h-9 w-full rounded-lg border border-[#FDE68A] bg-white px-2 text-xs tabular-nums"
                                />
                                <input
                                    v-else
                                    v-model="item.cash_amount"
                                    type="number"
                                    min="1"
                                    required
                                    class="min-h-9 w-full rounded-lg border border-[#A7F3D0] bg-white px-2 text-xs tabular-nums"
                                />
                            </div>
                            <div class="flex justify-end sm:col-span-1">
                                <button
                                    v-if="editForm.items.length > 1"
                                    type="button"
                                    class="rounded-lg p-2 text-[#B91C1C] hover:bg-[#FEF2F2]"
                                    @click="removeEditItem(idx)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex gap-2 pt-2">
                        <button
                            type="button"
                            class="min-h-11 flex-1 rounded-xl border border-[#E7E5E4] text-sm font-semibold text-[#57534E]"
                            @click="editModalOpen = false"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="btn-emerald min-h-11 flex-1 rounded-xl text-sm font-bold disabled:opacity-60"
                            :disabled="editForm.processing"
                        >
                            {{ editForm.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Arsipkan -->
        <div v-if="deleteModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="deleteModalOpen = false" />
            <div class="relative z-10 w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-extrabold text-[#1C1917]">Arsipkan Transaksi?</h3>
                <p class="mt-2 text-sm text-[#57534E]">
                    Transaksi <strong>{{ displayCode }}</strong> akan dipindahkan ke arsip (<em>soft delete</em>).
                </p>
                <div class="mt-5 flex gap-2">
                    <button
                        type="button"
                        class="min-h-11 flex-1 rounded-xl border border-[#E7E5E4] text-sm font-semibold text-[#57534E]"
                        @click="deleteModalOpen = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="min-h-11 flex-1 rounded-xl bg-[#DC2626] text-sm font-bold text-white hover:bg-[#B91C1C] disabled:opacity-60"
                        :disabled="isDeleting"
                        @click="confirmDelete"
                    >
                        Ya, Arsipkan
                    </button>
                </div>
            </div>
        </div>
    </StaffLayout>
</template>