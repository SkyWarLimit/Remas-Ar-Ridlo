<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CheckCircle2,
    HeartHandshake,
    Info,
    MessageCircle,
    Minus,
    Plus,
    ShieldCheck,
    Trash2,
    Wallet,
    Wheat,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { formatKg, formatRupiah } from '@/lib/format';

interface FormItemRow {
    category: string;
    payment_medium: 'beras' | 'uang';
    qty: number | string;
    rice_kg: number | string;
    cash_amount: number | string;
    note: string;
}

const props = defineProps<{
    period: {
        id: number;
        name: string;
        settings: {
            beras_per_jiwa_kg?: number;
            uang_per_jiwa?: number;
            fidyah_per_hari?: number;
        } | null;
    } | null;
    enabled: boolean;
    orgProfile: {
        organization_name?: string;
        mosque_name?: string;
        whatsapp_committee?: string;
    };
    categories: Array<{ value: string; label: string }>;
    mediums: Array<{ value: string; label: string }>;
}>();

const page = usePage();
const hideSubmitted = ref(false);

const submittedRef = computed(() => {
    if (hideSubmitted.value) return null;
    const refData = (page.props.flash as Record<string, any> | undefined)?.submitted_reference;
    return refData ?? null;
});

const defaultItem = (): FormItemRow => ({
    category: 'zakat_fitrah',
    payment_medium: 'beras',
    qty: 1,
    rice_kg: props.period?.settings?.beras_per_jiwa_kg ?? 2.5,
    cash_amount: '',
    note: '',
});

const form = useForm({
    period_id: props.period?.id ?? 0,
    muzakki_name: '',
    phone: '',
    rt_rw: '',
    show_on_board: false,
    items: [defaultItem()] as FormItemRow[],
});

const errorsMap = computed(() => form.errors as Record<string, string>);

const itemError = (index: number, field: string): string | undefined => {
    return errorsMap.value[`items.${index}.${field}`];
};

const addItemRow = () => {
    form.items.push({
        category: 'infaq',
        payment_medium: 'uang',
        qty: '',
        rice_kg: '',
        cash_amount: '',
        note: '',
    });
};

const removeItemRow = (index: number) => {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
};

const switchMedium = (item: FormItemRow, medium: 'beras' | 'uang') => {
    item.payment_medium = medium;
    if (medium === 'beras') {
        item.cash_amount = '';
        if (!item.rice_kg && item.category === 'zakat_fitrah' && Number(item.qty) > 0) {
            item.rice_kg = Number((Number(item.qty) * (props.period?.settings?.beras_per_jiwa_kg ?? 2.5)).toFixed(2));
        }
    } else {
        item.rice_kg = '';
        if (!item.cash_amount && item.category === 'zakat_fitrah' && Number(item.qty) > 0) {
            item.cash_amount = Number(item.qty) * (props.period?.settings?.uang_per_jiwa ?? 45000);
        } else if (!item.cash_amount && item.category === 'fidyah' && Number(item.qty) > 0) {
            item.cash_amount = Number(item.qty) * (props.period?.settings?.fidyah_per_hari ?? 30000);
        }
    }
};

const stepQty = (item: FormItemRow, delta: number) => {
    const next = Math.max(1, (Number(item.qty) || 0) + delta);
    item.qty = next;
    applyStandardCalc(item);
};

const hasStandardCalc = (item: FormItemRow): boolean => {
    return (
        item.category === 'zakat_fitrah' ||
        (item.category === 'fidyah' && item.payment_medium === 'uang')
    );
};

const applyStandardCalc = (item: FormItemRow) => {
    const count = Number(item.qty) || 0;
    if (count <= 0) return;
    if (item.category === 'zakat_fitrah') {
        if (item.payment_medium === 'beras') {
            item.rice_kg = Number((count * (props.period?.settings?.beras_per_jiwa_kg ?? 2.5)).toFixed(2));
        } else {
            item.cash_amount = count * (props.period?.settings?.uang_per_jiwa ?? 45000);
        }
    } else if (item.category === 'fidyah' && item.payment_medium === 'uang') {
        item.cash_amount = count * (props.period?.settings?.fidyah_per_hari ?? 30000);
    }
};

const totalRiceKg = computed(() =>
    form.items.reduce(
        (sum, item) => (item.payment_medium === 'beras' ? sum + (Number(item.rice_kg) || 0) : sum),
        0,
    ),
);

const totalCashAmount = computed(() =>
    form.items.reduce(
        (sum, item) => (item.payment_medium === 'uang' ? sum + (Number(item.cash_amount) || 0) : sum),
        0,
    ),
);

const waCommitteeUrl = computed(() => {
    const raw = props.orgProfile.whatsapp_committee ?? '';
    let digits = raw.replace(/\D+/g, '');
    if (!digits || !submittedRef.value) return null;
    if (digits.startsWith('0')) digits = '62' + digits.slice(1);
    else if (digits.startsWith('8')) digits = '62' + digits;
    const text = `Assalamu'alaikum Panitia ${props.orgProfile.mosque_name || 'Masjid Ar-Ridlo'}.\nSaya telah mengirim pengajuan zakat/donasi mandiri dengan kode referensi ${submittedRef.value.code}. Mohon informasi untuk konfirmasi penyerahan.`;
    return `https://wa.me/${digits}?text=${encodeURIComponent(text)}`;
});

const submit = () => {
    hideSubmitted.value = false;
    form.transform((data) => ({
        period_id: data.period_id,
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
    })).post('/ajukan-zakat', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            form.period_id = props.period?.id ?? 0;
            form.items = [defaultItem()];
        },
    });
};

const startNewSubmission = () => {
    hideSubmitted.value = true;
};
</script>

<template>
    <PublicLayout>
        <Head title="Ajukan Zakat / Donasi — Remas Ar-Ridlo" />

        <div class="mx-auto max-w-3xl space-y-6">
            <div>
                <Link
                    href="/"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#57534E] hover:text-[#065F46]"
                >
                    <ArrowLeft class="h-4 w-4" />
                    Kembali ke Beranda
                </Link>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h1 class="text-2xl font-extrabold tracking-tight text-[#1C1917]">
                            Pengajuan Zakat &amp; Donasi Mandiri
                        </h1>
                        <p class="mt-1 text-sm text-[#57534E]">
                            Data yang dikirim akan masuk antrean verifikasi panitia sebelum tampil di papan rekap.
                        </p>
                    </div>
                    <span
                        v-if="period"
                        class="rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-1 text-xs font-bold text-[#065F46]"
                    >
                        {{ period.name }}
                    </span>
                </div>
            </div>

            <!-- Confirmation Card After Submit -->
            <div v-if="submittedRef" class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white shadow-sm">
                <div class="bg-accent-strip h-2 w-full" />
                <div class="space-y-5 p-6 text-center sm:p-8">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#FFFBEB] text-[#D97706]">
                        <CheckCircle2 class="h-8 w-8" />
                    </div>
                    <div class="space-y-2">
                        <StatusBadge :value="submittedRef.status" :label="submittedRef.status_label" />
                        <h2 class="text-xl font-extrabold text-[#1C1917]">Pengajuan Berhasil Dikirim</h2>
                        <p class="text-sm text-[#57534E]">Kode Referensi Sementara Anda:</p>
                        <div class="mx-auto w-fit rounded-xl border border-dashed border-[#FDE68A] bg-[#FFFBEB] px-6 py-3 text-2xl font-extrabold tracking-wide text-[#B45309] tabular-nums">
                            {{ submittedRef.code }}
                        </div>
                        <p class="mx-auto max-w-md pt-1 text-xs leading-relaxed text-[#57534E]">
                            Ini belum merupakan kuitansi resmi. Nomor kuitansi sah (<strong>ZKT-...</strong>) baru akan diterbitkan setelah panitia menerima pembayaran dan memverifikasi pengajuan Anda.
                        </p>
                    </div>

                    <div class="flex flex-wrap justify-center gap-3 pt-2">
                        <a
                            v-if="waCommitteeUrl"
                            :href="waCommitteeUrl"
                            target="_blank"
                            rel="noopener"
                            class="btn-emerald inline-flex min-h-11 items-center gap-2 rounded-xl px-5 py-2.5 text-sm font-bold"
                        >
                            <MessageCircle class="h-4 w-4" />
                            Konfirmasi ke WA Panitia
                        </a>
                        <Link
                            href="/"
                            class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-[#E7E5E4] bg-white px-5 py-2.5 text-sm font-semibold text-[#1C1917] hover:bg-[#FAFAF9]"
                        >
                            Kembali ke Beranda
                        </Link>
                        <button
                            type="button"
                            class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-5 py-2.5 text-sm font-semibold text-[#065F46] hover:bg-[#D1FAE5]"
                            @click="startNewSubmission"
                        >
                            Ajukan Lagi
                        </button>
                    </div>
                </div>
            </div>

            <!-- Closed / No Active Period -->
            <div v-else-if="!period || !enabled" class="rounded-2xl border border-[#E7E5E4] bg-white p-8 text-center">
                <HeartHandshake class="mx-auto mb-3 h-9 w-9 text-[#D97706]" />
                <h2 class="text-base font-bold text-[#1C1917]">Form Pengajuan Mandiri Sedang Ditutup</h2>
                <p class="mt-1 text-sm text-[#57534E]">
                    Silakan datang langsung ke meja panitia zakat {{ orgProfile.mosque_name || 'Masjid Ar-Ridlo' }}.
                </p>
            </div>

            <!-- Form -->
            <form v-else class="space-y-6" @submit.prevent="submit">
                <div
                    v-if="errorsMap.form"
                    class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm font-medium text-[#B91C1C]"
                >
                    {{ errorsMap.form }}
                </div>

                <!-- Identitas Muzakki -->
                <div class="space-y-4 rounded-2xl border border-[#E7E5E4] bg-white p-5 sm:p-6">
                    <h2 class="text-base font-bold text-[#1C1917]">Identitas Muzakki</h2>

                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#1C1917]" for="muzakki_name">
                            Nama Lengkap <span class="text-[#DC2626]">*</span>
                        </label>
                        <input
                            id="muzakki_name"
                            v-model="form.muzakki_name"
                            type="text"
                            required
                            placeholder="Contoh: Budi Santoso"
                            class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-white px-3.5 text-sm outline-none focus:border-[#065F46] focus:ring-2 focus:ring-[#065F46]/15"
                        />
                        <p v-if="form.errors.muzakki_name" class="mt-1 text-xs font-medium text-[#DC2626]">
                            {{ form.errors.muzakki_name }}
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-[#1C1917]" for="phone">
                                No. WhatsApp <span class="text-xs font-normal text-[#78716C]">(opsional)</span>
                            </label>
                            <input
                                id="phone"
                                v-model="form.phone"
                                type="tel"
                                placeholder="081234567890"
                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-white px-3.5 text-sm tabular-nums outline-none focus:border-[#065F46] focus:ring-2 focus:ring-[#065F46]/15"
                            />
                            <p class="mt-1 text-xs text-[#78716C]">Hanya untuk kirim kuitansi, tidak tampil di papan publik.</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-[#1C1917]" for="rt_rw">
                                RT/RW <span class="text-xs font-normal text-[#78716C]">(opsional)</span>
                            </label>
                            <input
                                id="rt_rw"
                                v-model="form.rt_rw"
                                type="text"
                                placeholder="Contoh: 02/05"
                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-white px-3.5 text-sm outline-none focus:border-[#065F46] focus:ring-2 focus:ring-[#065F46]/15"
                            />
                        </div>
                    </div>

                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5">
                        <input
                            v-model="form.show_on_board"
                            type="checkbox"
                            class="mt-0.5 h-4 w-4 rounded border-[#D6D3D1] accent-[#065F46]"
                        />
                        <div class="text-sm">
                            <p class="font-semibold text-[#1C1917]">Tampilkan nama saya di Papan Rekap Live</p>
                            <p class="text-xs text-[#57534E]">
                                Jika tidak dicentang, nama Anda otomatis disamarkan menjadi <strong>Hamba Allah</strong>.
                            </p>
                        </div>
                    </label>
                </div>

                <!-- Rincian Setoran Multi-Item -->
                <div class="space-y-4 rounded-2xl border border-[#E7E5E4] bg-white p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-[#1C1917]">Rincian Setoran</h2>
                            <p class="text-xs text-[#57534E]">
                                Standar periode: {{ period.settings?.beras_per_jiwa_kg ?? 2.5 }} kg/jiwa atau
                                {{ formatRupiah(period.settings?.uang_per_jiwa ?? 45000) }}/jiwa •
                                Fidyah {{ formatRupiah(period.settings?.fidyah_per_hari ?? 30000) }}/hari
                            </p>
                        </div>
                    </div>

                    <div
                        v-for="(item, index) in form.items"
                        :key="index"
                        class="space-y-4 rounded-2xl border border-[#E7E5E4] bg-[#FAFAF9] p-4"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold tracking-wide text-[#065F46] uppercase">
                                Baris #{{ index + 1 }}
                            </span>
                            <button
                                v-if="form.items.length > 1"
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
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">Jenis Setoran</label>
                                <select
                                    v-model="item.category"
                                    class="min-h-11 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm font-medium outline-none focus:border-[#065F46]"
                                    @change="hasStandardCalc(item) && applyStandardCalc(item)"
                                >
                                    <option v-for="cat in categories" :key="cat.value" :value="cat.value">
                                        {{ cat.label }}
                                    </option>
                                </select>
                                <p v-if="itemError(index, 'category')" class="mt-1 text-xs text-[#DC2626]">
                                    {{ itemError(index, 'category') }}
                                </p>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">Medium Pembayaran</label>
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
                                        {{ med.value === 'beras' ? 'Beras' : 'Uang' }}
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
                                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-[#E7E5E4] bg-white text-[#1C1917] hover:bg-[#F5F5F4]"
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
                                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-[#E7E5E4] bg-white text-[#1C1917] hover:bg-[#F5F5F4]"
                                        @click="stepQty(item, 1)"
                                    >
                                        <Plus class="h-4 w-4" />
                                    </button>
                                </div>
                                <p v-if="itemError(index, 'qty')" class="mt-1 text-xs text-[#DC2626]">
                                    {{ itemError(index, 'qty') }}
                                </p>
                            </div>

                            <div v-if="item.payment_medium === 'beras'" :class="item.category !== 'zakat_fitrah' && item.category !== 'fidyah' ? 'sm:col-span-2' : ''">
                                <label class="mb-1 block text-xs font-semibold text-[#B45309]">Berat Beras (kg) *</label>
                                <input
                                    v-model="item.rice_kg"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    required
                                    placeholder="Contoh: 2.50"
                                    class="min-h-11 w-full rounded-xl border border-[#FDE68A] bg-white px-3.5 text-sm font-bold text-[#1C1917] tabular-nums outline-none focus:border-[#D97706] focus:ring-2 focus:ring-[#D97706]/15"
                                />
                                <p v-if="itemError(index, 'rice_kg')" class="mt-1 text-xs text-[#DC2626]">
                                    {{ itemError(index, 'rice_kg') }}
                                </p>
                            </div>

                            <div v-else :class="item.category !== 'zakat_fitrah' && item.category !== 'fidyah' ? 'sm:col-span-2' : ''">
                                <label class="mb-1 block text-xs font-semibold text-[#065F46]">Nominal Uang (Rp) *</label>
                                <input
                                    v-model="item.cash_amount"
                                    type="number"
                                    step="500"
                                    min="1"
                                    required
                                    placeholder="Contoh: 45000"
                                    class="min-h-11 w-full rounded-xl border border-[#A7F3D0] bg-white px-3.5 text-sm font-bold text-[#1C1917] tabular-nums outline-none focus:border-[#065F46] focus:ring-2 focus:ring-[#065F46]/15"
                                />
                                <p v-if="itemError(index, 'cash_amount')" class="mt-1 text-xs text-[#DC2626]">
                                    {{ itemError(index, 'cash_amount') }}
                                </p>
                            </div>
                        </div>

                        <div>
                            <input
                                v-model="item.note"
                                type="text"
                                placeholder="Catatan singkat (opsional, mis. nama keluarga yang dizakati)"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-xs outline-none focus:border-[#065F46]"
                            />
                        </div>
                    </div>

                    <button
                        type="button"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-dashed border-[#065F46]/45 bg-[#ECFDF5]/60 px-4 py-2 text-xs font-bold text-[#065F46] hover:bg-[#ECFDF5]"
                        @click="addItemRow"
                    >
                        <Plus class="h-4 w-4" />
                        Tambah Jenis Setoran Lain
                    </button>

                    <!-- Separated Live Subtotal -->
                    <div class="grid gap-3 border-t border-[#E7E5E4] pt-4 sm:grid-cols-2">
                        <div class="card-rice rounded-xl px-4 py-3">
                            <p class="text-[11px] font-bold text-[#B45309] uppercase">Estimasi Total Beras</p>
                            <p class="text-lg font-extrabold text-[#1C1917] tabular-nums">{{ formatKg(totalRiceKg) }}</p>
                        </div>
                        <div class="card-cash rounded-xl px-4 py-3">
                            <p class="text-[11px] font-bold text-[#065F46] uppercase">Estimasi Total Uang</p>
                            <p class="text-lg font-extrabold text-[#1C1917] tabular-nums">{{ formatRupiah(totalCashAmount) }}</p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col gap-3 rounded-2xl border border-[#E7E5E4] bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="flex items-center gap-2 text-xs text-[#57534E]">
                        <ShieldCheck class="h-4 w-4 shrink-0 text-[#065F46]" />
                        <span>Nomor HP &amp; RT/RW dijaga kerahasiaannya dan hanya dipakai panitia.</span>
                    </p>
                    <button
                        type="submit"
                        class="btn-emerald inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-xl px-6 text-sm font-bold shadow-sm transition disabled:opacity-60"
                        :disabled="form.processing"
                    >
                        <HeartHandshake class="h-4 w-4" />
                        {{ form.processing ? 'Mengirim...' : 'Kirim Pengajuan' }}
                    </button>
                </div>

                <p class="flex items-start gap-2 px-1 text-xs text-[#78716C]">
                    <Info class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                    Pengajuan ini belum berupa pembayaran otomatis. Silakan serahkan zakat/donasi ke meja panitia agar status berubah menjadi Terverifikasi dan kuitansi resmi terbit.
                </p>
            </form>
        </div>
    </PublicLayout>
</template>