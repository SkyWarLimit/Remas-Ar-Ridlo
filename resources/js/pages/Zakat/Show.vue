<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Check,
    ExternalLink,
    Eye,
    EyeOff,
    FileImage,
    MessageCircle,
    Pencil,
    Plus,
    Printer,
    Save,
    Trash2,
    Wallet,
    Wheat,
    X,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { formatDateTime, formatKg, formatRupiah } from '@/lib/format';

interface ZakatItemRow {
    id?: number;
    category: string;
    payment_medium: 'beras' | 'uang';
    qty: number | string | null;
    rice_kg: number | string | null;
    cash_amount: number | string | null;
    note: string | null;
}

interface ZakatDetail {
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
    period: { id: number; name: string; settings: Record<string, number> | null } | null;
    items: ZakatItemRow[];
    creator: { id: number; name: string } | null;
    verifier: { id: number; name: string } | null;
}

const props = defineProps<{
    transaction: ZakatDetail;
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

const mediumOptions = [
    { value: 'beras', label: 'Beras' },
    { value: 'uang', label: 'Uang' },
];

const categoryLabel = (val: string) =>
    categoryOptions.find((c) => c.value === val)?.label ?? val;

const refCode = computed(
    () => props.transaction.receipt_code || `REF-${String(props.transaction.id).padStart(4, '0')}`,
);

const totalRice = computed(() =>
    props.transaction.items
        .filter((item) => item.payment_medium === 'beras')
        .reduce((sum, item) => sum + Number(item.rice_kg ?? 0), 0),
);

const totalCash = computed(() =>
    props.transaction.items
        .filter((item) => item.payment_medium === 'uang')
        .reduce((sum, item) => sum + Number(item.cash_amount ?? 0), 0),
);

const proofModalOpen = ref(false);
const rejectModalOpen = ref(false);
const editing = ref(false);

const verifyForm = useForm({
    ledger_ref: props.transaction.ledger_ref ?? '',
});

const rejectForm = useForm({
    reject_reason: '',
});

const makeEditItems = (tx: ZakatDetail) =>
    tx.items.map((item) => ({
        category: item.category,
        payment_medium: item.payment_medium,
        qty: item.qty ?? '',
        rice_kg: item.rice_kg ?? '',
        cash_amount: item.cash_amount ?? '',
        note: item.note ?? '',
    }));

const editForm = useForm({
    ledger_ref: props.transaction.ledger_ref ?? '',
    muzakki_name: props.transaction.muzakki_name ?? '',
    phone: props.transaction.phone ?? '',
    rt_rw: props.transaction.rt_rw ?? '',
    address: props.transaction.address ?? '',
    show_on_board: Boolean(props.transaction.show_on_board),
    hide_address_on_board: Boolean(props.transaction.hide_address_on_board),
    items: makeEditItems(props.transaction),
});

const editErrors = computed(() => editForm.errors as Record<string, string>);

const syncForms = (tx: ZakatDetail) => {
    verifyForm.ledger_ref = tx.ledger_ref ?? '';
    editForm.ledger_ref = tx.ledger_ref ?? '';
    editForm.muzakki_name = tx.muzakki_name ?? '';
    editForm.phone = tx.phone ?? '';
    editForm.rt_rw = tx.rt_rw ?? '';
    editForm.address = tx.address ?? '';
    editForm.show_on_board = Boolean(tx.show_on_board);
    editForm.hide_address_on_board = Boolean(tx.hide_address_on_board);
    editForm.items = makeEditItems(tx);
};

watch(
    () => props.transaction,
    (tx) => {
        if (!editing.value) syncForms(tx);
    },
);

const addEditItem = () => {
    if (editForm.items.length >= 20) return;
    editForm.items.push({
        category: 'zakat_fitrah',
        payment_medium: 'beras',
        qty: 1,
        rice_kg: '',
        cash_amount: '',
        note: '',
    });
};

const removeEditItem = (idx: number) => {
    if (editForm.items.length <= 1) return;
    editForm.items.splice(idx, 1);
};

const startEdit = () => {
    syncForms(props.transaction);
    editForm.clearErrors();
    editing.value = true;
};

const submitEdit = () => {
    editForm
        .transform((d) => ({
            ledger_ref: d.ledger_ref.trim() || null,
            muzakki_name: d.muzakki_name.trim(),
            phone: d.phone.trim(),
            rt_rw: d.rt_rw.trim() || null,
            address: d.address.trim(),
            show_on_board: Boolean(d.show_on_board),
            hide_address_on_board: Boolean(d.hide_address_on_board),
            items: d.items.map((item) => ({
                category: item.category,
                payment_medium: item.payment_medium,
                qty: item.qty === '' ? null : Number(item.qty),
                rice_kg: item.payment_medium === 'beras' && item.rice_kg !== '' ? Number(item.rice_kg) : null,
                cash_amount: item.payment_medium === 'uang' && item.cash_amount !== '' ? Math.round(Number(item.cash_amount)) : null,
                note: item.note.trim() || null,
            })),
        }))
        .put(`/zakat/${props.transaction.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                editing.value = false;
            },
        });
};

const submitVerify = () => {
    verifyForm.post(`/zakat/${props.transaction.id}/verify`, {
        preserveScroll: true,
    });
};

const submitReject = () => {
    rejectForm.post(`/zakat/${props.transaction.id}/reject`, {
        preserveScroll: true,
        onSuccess: () => {
            rejectModalOpen.value = false;
        },
    });
};

const archiveTransaction = () => {
    if (!window.confirm(`Arsipkan (soft delete) transaksi ${refCode.value}?`)) return;
    router.delete(`/zakat/${props.transaction.id}`);
};

const printPage = () => {
    window.print();
};

const handleKeyDown = (event: KeyboardEvent) => {
    if (event.key === 'Escape') {
        proofModalOpen.value = false;
        rejectModalOpen.value = false;
    }
};

onMounted(() => window.addEventListener('keydown', handleKeyDown));
onBeforeUnmount(() => window.removeEventListener('keydown', handleKeyDown));
</script>

<template>
    <StaffLayout :title="`Detail Zakat ${refCode}`">
        <Head :title="`${refCode} — Remas Ar-Ridlo`" />

        <div class="space-y-5">
            <!-- Header Bar -->
            <div class="no-print flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div class="flex flex-wrap items-center gap-3">
                    <Link
                        href="/zakat"
                        class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3 text-xs font-bold text-[#57534E] hover:text-[#1C1917]"
                    >
                        <ArrowLeft class="h-4 w-4" /> Kembali
                    </Link>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-extrabold text-[#1C1917] tabular-nums">{{ refCode }}</h2>
                            <StatusBadge :value="transaction.status" />
                            <span class="rounded-full bg-[#F5F5F4] px-2.5 py-0.5 text-[11px] font-bold text-[#57534E]">
                                {{ transaction.source === 'self_service' ? 'Mandiri' : 'Walk-In' }}
                            </span>
                        </div>
                        <p class="text-xs text-[#57534E]">{{ transaction.period?.name ?? '-' }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a
                        v-if="waShareUrl"
                        :href="waShareUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn-emerald inline-flex min-h-9 items-center gap-1.5 rounded-xl px-3.5 text-xs font-bold"
                    >
                        <MessageCircle class="h-3.5 w-3.5" /> Kirim WA
                    </a>
                    <a
                        v-if="receiptUrl"
                        :href="receiptUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3.5 text-xs font-bold text-[#065F46]"
                    >
                        <ExternalLink class="h-3.5 w-3.5" /> Kuitansi Digital
                    </a>
                    <button
                        type="button"
                        class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3.5 text-xs font-bold text-[#1C1917]"
                        @click="printPage"
                    >
                        <Printer class="h-3.5 w-3.5" /> Cetak
                    </button>
                    <button
                        v-if="canUpdate && !editing"
                        type="button"
                        class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3.5 text-xs font-bold text-[#1C1917]"
                        @click="startEdit"
                    >
                        <Pencil class="h-3.5 w-3.5" /> Edit
                    </button>
                    <button
                        v-if="canDelete"
                        type="button"
                        class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3.5 text-xs font-bold text-[#B91C1C]"
                        @click="archiveTransaction"
                    >
                        <Trash2 class="h-3.5 w-3.5" /> Arsipkan
                    </button>
                </div>
            </div>

            <!-- Totals (Strictly Separated) -->
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="card-rice flex items-center justify-between rounded-2xl p-5">
                    <div>
                        <p class="text-xs font-bold text-[#B45309] uppercase">Total Beras</p>
                        <p class="mt-1 text-2xl font-extrabold text-[#1C1917] tabular-nums">{{ formatKg(totalRice) }}</p>
                    </div>
                    <Wheat class="h-7 w-7 text-[#D97706]" />
                </div>
                <div class="card-cash flex items-center justify-between rounded-2xl p-5">
                    <div>
                        <p class="text-xs font-bold text-[#065F46] uppercase">Total Uang</p>
                        <p class="mt-1 text-2xl font-extrabold text-[#1C1917] tabular-nums">{{ formatRupiah(totalCash) }}</p>
                    </div>
                    <Wallet class="h-7 w-7 text-[#065F46]" />
                </div>
            </div>

            <!-- Rejection Alert -->
            <div
                v-if="transaction.status === 'rejected' && transaction.reject_reason"
                class="rounded-2xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#B91C1C]"
            >
                <p class="font-extrabold">Alasan Penolakan:</p>
                <p class="mt-0.5">{{ transaction.reject_reason }}</p>
            </div>

            <!-- Edit Form Mode -->
            <section v-if="editing && canUpdate" class="no-print rounded-2xl border border-[#E7E5E4] bg-white p-5">
                <div class="mb-4 flex items-center justify-between border-b border-[#E7E5E4] pb-3">
                    <h3 class="text-base font-extrabold text-[#1C1917]">Edit Transaksi Zakat</h3>
                    <button type="button" class="rounded-lg p-1 text-[#57534E] hover:bg-[#F5F5F4]" @click="editing = false">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form class="space-y-4" @submit.prevent="submitEdit">
                    <div v-if="editErrors.form" class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-3 text-xs font-bold text-[#B91C1C]">
                        {{ editErrors.form }}
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">Nama Muzakki *</label>
                            <input v-model="editForm.muzakki_name" type="text" required class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm" />
                            <p v-if="editErrors.muzakki_name" class="mt-1 text-xs text-[#B91C1C]">{{ editErrors.muzakki_name }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">No. WhatsApp / HP *</label>
                            <input v-model="editForm.phone" type="tel" required class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums" />
                            <p v-if="editErrors.phone" class="mt-1 text-xs text-[#B91C1C]">{{ editErrors.phone }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">Ref. Buku Besar Fisik</label>
                            <input v-model="editForm.ledger_ref" type="text" class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">Alamat Lengkap *</label>
                            <textarea v-model="editForm.address" rows="2" required class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm" />
                            <p v-if="editErrors.address" class="mt-1 text-xs text-[#B91C1C]">{{ editErrors.address }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">RT / RW (opsional)</label>
                            <input v-model="editForm.rt_rw" type="text" class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm" />
                        </div>
                    </div>

                    <div class="grid gap-3 md:grid-cols-2">
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-xs">
                            <input v-model="editForm.show_on_board" type="checkbox" class="mt-0.5 h-4 w-4 accent-[#065F46]" />
                            <span><strong>Tampilkan nama</strong> di Papan Rekap Live (kosong = Hamba Allah)</span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-[#FDE68A] bg-[#FFFBEB] p-3 text-xs">
                            <input v-model="editForm.hide_address_on_board" type="checkbox" class="mt-0.5 h-4 w-4 accent-[#D97706]" />
                            <span><strong>Jangan tampilkan alamat</strong> di papan publik (kosong = alamat tampil di papan live)</span>
                        </label>
                    </div>

                    <div class="space-y-2 border-t border-[#E7E5E4] pt-3">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-bold text-[#065F46] uppercase">Rincian Item</p>
                            <button type="button" class="inline-flex items-center gap-1 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-1 text-xs font-bold text-[#065F46]" @click="addEditItem">
                                <Plus class="h-3.5 w-3.5" /> Tambah
                            </button>
                        </div>
                        <div v-for="(item, idx) in editForm.items" :key="idx" class="grid gap-2 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 sm:grid-cols-12">
                            <select v-model="item.category" class="min-h-9 rounded-lg border border-[#E7E5E4] bg-white px-2 text-xs sm:col-span-3">
                                <option v-for="c in categoryOptions" :key="c.value" :value="c.value">{{ c.label }}</option>
                            </select>
                            <select v-model="item.payment_medium" class="min-h-9 rounded-lg border border-[#E7E5E4] bg-white px-2 text-xs sm:col-span-2">
                                <option v-for="m in mediumOptions" :key="m.value" :value="m.value">{{ m.label }}</option>
                            </select>
                            <input v-model="item.qty" type="number" min="1" placeholder="Qty" class="min-h-9 rounded-lg border border-[#E7E5E4] bg-white px-2 text-xs tabular-nums sm:col-span-1" />
                            <input v-if="item.payment_medium === 'beras'" v-model="item.rice_kg" type="number" step="0.01" min="0.01" placeholder="kg" class="min-h-9 rounded-lg border border-[#E7E5E4] bg-white px-2 text-xs tabular-nums sm:col-span-3" />
                            <input v-else v-model="item.cash_amount" type="number" min="1" placeholder="Rp" class="min-h-9 rounded-lg border border-[#E7E5E4] bg-white px-2 text-xs tabular-nums sm:col-span-3" />
                            <div class="flex gap-1.5 sm:col-span-3">
                                <input v-model="item.note" type="text" placeholder="Catatan" class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-white px-2 text-xs" />
                                <button v-if="editForm.items.length > 1" type="button" class="rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-2 text-[#B91C1C]" @click="removeEditItem(idx)">
                                    <Trash2 class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2">
                        <button type="button" class="min-h-10 rounded-xl border border-[#E7E5E4] px-4 text-xs font-bold text-[#57534E]" @click="editing = false">Batal</button>
                        <button type="submit" :disabled="editForm.processing" class="btn-emerald inline-flex min-h-10 items-center gap-1.5 rounded-xl px-5 text-xs font-bold disabled:opacity-60">
                            <Save class="h-3.5 w-3.5" /> {{ editForm.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                    </div>
                </form>
            </section>

            <!-- Main Detail Grid -->
            <div class="grid gap-5 lg:grid-cols-12">
                <!-- Identity Card -->
                <section class="space-y-4 rounded-2xl border border-[#E7E5E4] bg-white p-5 lg:col-span-7">
                    <h3 class="border-b border-[#E7E5E4] pb-2.5 text-sm font-extrabold text-[#1C1917]">Identitas Muzakki</h3>
                    <dl class="grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold text-[#78716C]">Nama Muzakki</dt>
                            <dd class="font-bold text-[#1C1917]">{{ transaction.muzakki_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-[#78716C]">No. WhatsApp / HP</dt>
                            <dd class="font-semibold text-[#1C1917] tabular-nums">{{ transaction.phone || '-' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold text-[#78716C]">Alamat Lengkap</dt>
                            <dd class="font-semibold text-[#1C1917]">
                                {{ transaction.address || '-' }}
                                <span v-if="transaction.rt_rw" class="font-normal text-[#57534E]"> (RT/RW {{ transaction.rt_rw }})</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-[#78716C]">Privasi Nama di Papan</dt>
                            <dd class="mt-0.5 inline-flex items-center gap-1.5 text-xs font-bold" :class="transaction.show_on_board ? 'text-[#065F46]' : 'text-[#57534E]'">
                                <Eye v-if="transaction.show_on_board" class="h-3.5 w-3.5" />
                                <EyeOff v-else class="h-3.5 w-3.5" />
                                {{ transaction.show_on_board ? 'Ditampilkan' : 'Disamarkan (Hamba Allah)' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-[#78716C]">Privasi Alamat di Papan</dt>
                            <dd class="mt-0.5 inline-flex items-center gap-1.5 text-xs font-bold" :class="transaction.hide_address_on_board ? 'text-[#B45309]' : 'text-[#065F46]'">
                                <EyeOff v-if="transaction.hide_address_on_board" class="h-3.5 w-3.5" />
                                <Eye v-else class="h-3.5 w-3.5" />
                                {{ transaction.hide_address_on_board ? 'Disembunyikan di papan live' : 'Ditampilkan di papan live' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-[#78716C]">Ref. Buku Besar Fisik</dt>
                            <dd class="font-semibold text-[#1C1917]">{{ transaction.ledger_ref || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-[#78716C]">Dicatat / Diverifikasi</dt>
                            <dd class="text-xs font-medium text-[#57534E] tabular-nums">
                                Input: {{ transaction.creator?.name || 'Mandiri Warga' }}<br />
                                Verifikasi: {{ transaction.verifier?.name || '-' }}
                                <template v-if="transaction.verified_at"> ({{ formatDateTime(transaction.verified_at) }})</template>
                            </dd>
                        </div>
                    </dl>
                </section>

                <!-- Private Payment Proof Card -->
                <section class="no-print space-y-3 rounded-2xl border border-[#E7E5E4] bg-white p-5 lg:col-span-5">
                    <div class="flex items-center justify-between border-b border-[#E7E5E4] pb-2.5">
                        <h3 class="text-sm font-extrabold text-[#1C1917]">Bukti Pembayaran</h3>
                        <span class="rounded-full bg-[#F5F5F4] px-2 py-0.5 text-[10px] font-bold text-[#57534E]">Privat • Khusus Pengurus</span>
                    </div>

                    <div v-if="transaction.has_payment_proof && transaction.payment_proof_url" class="space-y-3">
                        <button
                            type="button"
                            class="group relative block w-full overflow-hidden rounded-xl border border-[#E7E5E4] bg-[#FAFAF9]"
                            @click="proofModalOpen = true"
                        >
                            <img
                                :src="transaction.payment_proof_url"
                                alt="Bukti pembayaran muzakki"
                                class="max-h-60 w-full object-contain transition group-hover:scale-[1.01]"
                            />
                        </button>
                        <div class="flex flex-wrap gap-2">
                            <button
                                type="button"
                                class="inline-flex min-h-9 flex-1 items-center justify-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] text-xs font-bold text-[#1C1917]"
                                @click="proofModalOpen = true"
                            >
                                <FileImage class="h-3.5 w-3.5" /> Perbesar
                            </button>
                            <a
                                :href="transaction.payment_proof_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-9 flex-1 items-center justify-center gap-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] text-xs font-bold text-[#065F46]"
                            >
                                <ExternalLink class="h-3.5 w-3.5" /> Buka Tab Baru
                            </a>
                        </div>
                    </div>

                    <div v-else class="flex min-h-40 flex-col items-center justify-center rounded-xl border border-dashed border-[#E7E5E4] bg-[#FAFAF9] p-5 text-center">
                        <FileImage class="mb-2 h-7 w-7 text-[#78716C]" />
                        <p class="text-xs font-semibold text-[#57534E]">Tidak ada bukti transfer yang diunggah.</p>
                        <p class="mt-0.5 text-[11px] text-[#78716C]">Umum terjadi untuk setoran beras atau uang tunai di meja panitia.</p>
                    </div>
                </section>
            </div>

            <!-- Items Table -->
            <section class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white">
                <div class="border-b border-[#E7E5E4] px-5 py-3.5">
                    <h3 class="text-sm font-extrabold text-[#1C1917]">Rincian Setoran</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-[#E7E5E4] bg-[#FAFAF9] text-xs font-bold text-[#57534E] uppercase">
                            <tr>
                                <th class="px-5 py-3">Kategori</th>
                                <th class="px-5 py-3">Medium</th>
                                <th class="px-5 py-3">Qty</th>
                                <th class="px-5 py-3 text-right">Jumlah</th>
                                <th class="px-5 py-3">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7E5E4]">
                            <tr v-for="(item, idx) in transaction.items" :key="item.id ?? idx">
                                <td class="px-5 py-3 font-bold text-[#1C1917]">{{ categoryLabel(item.category) }}</td>
                                <td class="px-5 py-3"><StatusBadge :value="item.payment_medium" /></td>
                                <td class="px-5 py-3 tabular-nums">
                                    {{ item.qty ? `${item.qty} ${item.category === 'fidyah' ? 'hari' : 'jiwa'}` : '-' }}
                                </td>
                                <td class="px-5 py-3 text-right font-bold tabular-nums" :class="item.payment_medium === 'beras' ? 'text-[#B45309]' : 'text-[#065F46]'">
                                    {{ item.payment_medium === 'beras' ? formatKg(item.rice_kg) : formatRupiah(item.cash_amount) }}
                                </td>
                                <td class="px-5 py-3 text-xs text-[#57534E]">{{ item.note || '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Action Panel When Pending -->
            <section
                v-if="transaction.status === 'pending' && (canVerify || canReject)"
                class="no-print rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] p-5"
            >
                <h3 class="text-sm font-extrabold text-[#B45309]">Tindakan Verifikasi Pengajuan Mandiri</h3>
                <p class="mt-0.5 text-xs text-[#57534E]">Cek bukti pembayaran dan kecocokan nominal sebelum menekan Verifikasi.</p>
                <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div v-if="canVerify" class="flex-1">
                        <label class="mb-1 block text-xs font-bold text-[#1C1917]">Ref. Buku Besar Fisik (opsional)</label>
                        <input
                            v-model="verifyForm.ledger_ref"
                            type="text"
                            placeholder="Contoh: Hal 4 - No 02"
                            class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm"
                        />
                    </div>
                    <button
                        v-if="canVerify"
                        type="button"
                        :disabled="verifyForm.processing"
                        class="btn-emerald inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl px-5 text-xs font-bold disabled:opacity-60"
                        @click="submitVerify"
                    >
                        <Check class="h-4 w-4" /> {{ verifyForm.processing ? 'Memproses...' : 'Verifikasi & Terbitkan Kuitansi' }}
                    </button>
                    <button
                        v-if="canReject"
                        type="button"
                        class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-5 text-xs font-bold text-[#B91C1C]"
                        @click="rejectModalOpen = true"
                    >
                        <X class="h-4 w-4" /> Tolak Pengajuan
                    </button>
                </div>
            </section>
        </div>

        <!-- Zoom Modal Bukti Bayar -->
        <div v-if="proofModalOpen && transaction.payment_proof_url" class="no-print fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/75" @click="proofModalOpen = false" />
            <div class="relative z-10 w-full max-w-3xl rounded-2xl border border-[#E7E5E4] bg-white p-4 shadow-xl">
                <div class="mb-3 flex items-center justify-between">
                    <p class="text-sm font-extrabold text-[#1C1917]">Bukti Pembayaran — {{ refCode }}</p>
                    <button type="button" class="rounded-lg p-1.5 text-[#57534E] hover:bg-[#F5F5F4]" @click="proofModalOpen = false">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <img :src="transaction.payment_proof_url" alt="Bukti pembayaran" class="max-h-[78vh] w-full rounded-xl bg-[#FAFAF9] object-contain" />
            </div>
        </div>

        <!-- Modal Tolak -->
        <div v-if="rejectModalOpen" class="no-print fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/45" @click="rejectModalOpen = false" />
            <div class="relative z-10 w-full max-w-md rounded-2xl border border-[#E7E5E4] bg-white p-5 shadow-xl">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-base font-extrabold text-[#B91C1C]">Tolak Pengajuan</h3>
                    <button type="button" class="rounded-lg p-1 text-[#57534E]" @click="rejectModalOpen = false"><X class="h-5 w-5" /></button>
                </div>
                <form class="space-y-4" @submit.prevent="submitReject">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#1C1917]">Alasan Penolakan *</label>
                        <textarea v-model="rejectForm.reject_reason" rows="3" required class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm" />
                        <p v-if="rejectForm.errors.reject_reason" class="mt-1 text-xs text-[#B91C1C]">{{ rejectForm.errors.reject_reason }}</p>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" class="min-h-10 flex-1 rounded-xl border border-[#E7E5E4] text-xs font-bold text-[#57534E]" @click="rejectModalOpen = false">Batal</button>
                        <button type="submit" :disabled="rejectForm.processing" class="min-h-10 flex-1 rounded-xl border border-[#FECACA] bg-[#FEF2F2] text-xs font-bold text-[#B91C1C]">
                            Tolak
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </StaffLayout>
</template>