<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarClock,
    CalendarRange,
    Check,
    Clock,
    Copy,
    ExternalLink,
    Info,
    MessageCircle,
    Search,
    ShieldCheck,
    Sparkles,
    Wallet,
    Wheat,
    XCircle,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import {
    FIELD_DEFAULT_CLASS,
    FIELD_ERROR_CLASS,
    focusFirstFormError,
} from '@/lib/formErrorFocus';
import { formatDateTime, formatKg, formatRupiah } from '@/lib/format';

interface LookupItem {
    category: string;
    category_label: string;
    payment_medium: 'beras' | 'uang';
    qty: number | null;
    rice_kg: number | null;
    cash_amount: number | null;
}

interface LookupResult {
    reference_code: string;
    receipt_code: string | null;
    status: 'pending' | 'verified' | 'rejected' | string;
    status_label: string;
    reject_reason: string | null;
    muzakki_name_masked: string;
    phone_masked: string;
    period_name: string | null;
    submitted_at: string | null;
    verified_at: string | null;
    total_rice_kg: number;
    total_cash_amount: number;
    items: LookupItem[];
    receipt_url: string | null;
    wa_committee_url: string | null;
}

const props = defineProps<{
    prefillCode?: string;
    lookupResult: LookupResult | null;
    periodMode?: 'ramadan' | 'idul_adha' | 'off_season';
    periodActive?: boolean;
    activePeriodName?: string | null;
    orgProfile: {
        organization_name?: string;
        mosque_name?: string;
        whatsapp_committee?: string;
    };
}>();

const page = usePage();
const copiedCode = ref(false);
const formRef = ref<HTMLFormElement | null>(null);

const effectivePeriodMode = computed<'ramadan' | 'idul_adha' | 'off_season'>(() => {
    if (props.periodMode) return props.periodMode;
    const globalMode = page.props.periodMode as 'ramadan' | 'idul_adha' | 'off_season' | undefined;
    if (globalMode === 'ramadan' || globalMode === 'idul_adha' || globalMode === 'off_season') {
        return globalMode;
    }
    const active = page.props.activePeriod as { type?: string | null } | null | undefined;
    if (active?.type === 'ramadan' || active?.type === 'idul_adha') return active.type;
    return 'off_season';
});

const isRamadanActive = computed(() => {
    if (typeof props.periodActive === 'boolean') return props.periodActive;
    return effectivePeriodMode.value === 'ramadan';
});

const displayActivePeriodName = computed(
    () =>
        props.activePeriodName ??
        (page.props.activePeriod as { name?: string } | null | undefined)?.name ??
        null,
);

const form = useForm({
    code: props.prefillCode ?? '',
    phone_verify: '',
});

const errorsMap = computed(() => form.errors as Record<string, string>);

const displayCode = computed(() => {
    if (!props.lookupResult) return '';
    return props.lookupResult.receipt_code || props.lookupResult.reference_code;
});

const submit = () => {
    copiedCode.value = false;
    form.post('/cek-zakat', {
        preserveScroll: true,
        preserveState: true,
        onError: (errors) => {
            void focusFirstFormError(formRef.value, errors);
        },
    });
};

const copyText = async (value: string) => {
    if (!value) return;
    try {
        await navigator.clipboard.writeText(value);
    } catch {
        const el = document.createElement('textarea');
        el.value = value;
        el.setAttribute('readonly', '');
        el.style.position = 'fixed';
        el.style.opacity = '0';
        document.body.appendChild(el);
        el.select();
        document.execCommand('copy');
        document.body.removeChild(el);
    }
    copiedCode.value = true;
    setTimeout(() => {
        copiedCode.value = false;
    }, 2000);
};
</script>

<template>
    <PublicLayout>
        <Head :title="`Cek Status Zakat — ${orgProfile.organization_name || 'Remas Ar-Ridlo'}`" />

        <div class="mx-auto max-w-2xl space-y-6">
            <div>
                <Link
                    href="/"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#57534E] hover:text-[#065F46]"
                >
                    <ArrowLeft class="h-4 w-4" />
                    Kembali ke Beranda
                </Link>
                <div class="mt-3">
                    <h1 class="text-2xl font-extrabold tracking-tight text-[#1C1917]">
                        Cek Status Pengajuan Zakat
                    </h1>
                    <p v-if="isRamadanActive" class="mt-1 text-sm text-[#57534E]">
                        Lacak status pengajuan tanpa login menggunakan kode referensi (<strong>REF-...</strong>) atau nomor kuitansi resmi (<strong>ZKT-...</strong>) beserta verifikasi nomor WhatsApp.
                    </p>
                </div>
            </div>

            <!-- Layanan Ditutup di Luar Periode Ramadan -->
            <section
                v-if="!isRamadanActive"
                class="rounded-2xl border border-[#E7E5E4] bg-white p-8 text-center shadow-sm sm:p-10"
            >
                <CalendarRange v-if="effectivePeriodMode === 'idul_adha'" class="mx-auto mb-3 h-9 w-9 text-[#065F46]" />
                <CalendarClock v-else class="mx-auto mb-3 h-9 w-9 text-[#065F46]" />

                <h2 class="text-base font-bold text-[#1C1917]">
                    Layanan Cek Status Zakat Sedang Tidak Aktif
                </h2>
                <p
                    v-if="effectivePeriodMode === 'idul_adha'"
                    class="mx-auto mt-1.5 max-w-md text-sm text-[#57534E]"
                >
                    Saat ini periode aktif adalah <strong>{{ displayActivePeriodName || 'Idul Adha' }}</strong>.
                    Layanan zakat dibuka kembali pada periode Ramadan — silakan pantau informasi Qurban atau kegiatan masjid.
                </p>
                <p v-else class="mx-auto mt-1.5 max-w-md text-sm text-[#57534E]">
                    Saat ini belum ada periode Ramadan yang aktif. Silakan cek <strong>Jadwal Rutin</strong> dan <strong>Event</strong>
                    {{ orgProfile.mosque_name || 'Masjid Ar-Ridlo' }} untuk informasi kegiatan terbaru.
                </p>

                <div class="mt-5 flex flex-wrap justify-center gap-2.5">
                    <Link
                        v-if="effectivePeriodMode === 'idul_adha'"
                        href="/info-qurban"
                        class="btn-emerald inline-flex min-h-10 items-center gap-2 rounded-xl px-4 text-xs font-bold"
                    >
                        <CalendarRange class="h-4 w-4" />
                        Info &amp; Rekap Qurban
                    </Link>
                    <Link
                        href="/agenda-rutin"
                        class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-4 text-xs font-semibold text-[#065F46] hover:bg-[#D1FAE5]"
                    >
                        <CalendarClock class="h-4 w-4" />
                        Jadwal Rutin
                    </Link>
                    <Link
                        href="/kegiatan"
                        class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-[#E7E5E4] bg-white px-4 text-xs font-semibold text-[#1C1917] hover:bg-[#F5F5F4]"
                    >
                        <Sparkles class="h-4 w-4 text-[#D97706]" />
                        Event Masjid
                    </Link>
                </div>

                <p class="mx-auto mt-5 flex max-w-md items-start justify-center gap-1.5 text-left text-xs text-[#78716C] sm:text-center">
                    <Info class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                    <span>
                        Jika Anda sudah menerima tautan kuitansi digital resmi dari panitia sebelumnya, tautan tersebut tetap dapat dibuka kapan saja lintas periode.
                    </span>
                </p>
            </section>

            <template v-else>
                <!-- Form Pencarian -->
                <form
                    ref="formRef"
                    class="space-y-4 rounded-2xl border border-[#E7E5E4] bg-white p-5 shadow-sm sm:p-6"
                    novalidate
                    @submit.prevent="submit"
                >
                    <div
                        v-if="errorsMap.lookup"
                        data-error-key="lookup"
                        data-field-error
                        class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm font-medium text-[#B91C1C]"
                    >
                        {{ errorsMap.lookup }}
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div data-error-wrapper>
                            <label class="mb-1.5 block text-sm font-semibold text-[#1C1917]" for="lookup_code">
                                Kode Referensi / Kuitansi <span class="text-[#DC2626]">*</span>
                            </label>
                            <input
                                id="lookup_code"
                                v-model="form.code"
                                data-error-key="code"
                                :aria-invalid="Boolean(form.errors.code)"
                                type="text"
                                required
                                autocomplete="off"
                                placeholder="REF-0001 atau ZKT-2027-0001"
                                :class="[
                                    'min-h-11 w-full rounded-xl border bg-white px-3.5 text-sm font-semibold uppercase tracking-wide tabular-nums outline-none',
                                    form.errors.code ? FIELD_ERROR_CLASS : FIELD_DEFAULT_CLASS,
                                ]"
                            />
                            <p v-if="form.errors.code" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                                {{ form.errors.code }}
                            </p>
                        </div>

                        <div data-error-wrapper>
                            <label class="mb-1.5 block text-sm font-semibold text-[#1C1917]" for="phone_verify">
                                Verifikasi No. WhatsApp <span class="text-[#DC2626]">*</span>
                            </label>
                            <input
                                id="phone_verify"
                                v-model="form.phone_verify"
                                data-error-key="phone_verify"
                                :aria-invalid="Boolean(form.errors.phone_verify)"
                                type="tel"
                                inputmode="tel"
                                required
                                autocomplete="off"
                                placeholder="4 digit akhir atau no. lengkap"
                                :class="[
                                    'min-h-11 w-full rounded-xl border bg-white px-3.5 text-sm tabular-nums outline-none',
                                    form.errors.phone_verify ? FIELD_ERROR_CLASS : FIELD_DEFAULT_CLASS,
                                ]"
                            />
                            <p v-if="form.errors.phone_verify" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                                {{ form.errors.phone_verify }}
                            </p>
                            <p v-else class="mt-1 text-xs text-[#78716C]">
                                Contoh: <strong>7890</strong> atau <strong>081234567890</strong>.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 border-t border-[#E7E5E4] pt-4 sm:flex-row sm:items-center sm:justify-between">
                        <p class="flex items-center gap-2 text-xs text-[#57534E]">
                            <ShieldCheck class="h-4 w-4 shrink-0 text-[#065F46]" />
                            <span>Nomor HP lengkap, alamat, dan bukti bayar tidak ditampilkan di sini.</span>
                        </p>
                        <button
                            type="submit"
                            class="btn-emerald inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl px-5 text-sm font-bold shadow-sm transition disabled:opacity-60"
                            :disabled="form.processing"
                        >
                            <Search class="h-4 w-4" />
                            {{ form.processing ? 'Mencari...' : 'Cek Status' }}
                        </button>
                    </div>
                </form>

                <!-- Hasil Pencarian -->
                <article
                    v-if="lookupResult"
                    class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white shadow-sm"
                >
                    <div class="bg-accent-strip h-1.5 w-full" />

                    <div class="space-y-5 p-5 sm:p-6">
                        <!-- Header Status & Kode -->
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="space-y-1.5">
                                <StatusBadge :value="lookupResult.status" :label="lookupResult.status_label" />
                                <div class="flex flex-wrap items-center gap-2 pt-1">
                                    <p class="text-2xl font-extrabold tracking-wide text-[#1C1917] tabular-nums">
                                        {{ displayCode }}
                                    </p>
                                    <button
                                        type="button"
                                        class="inline-flex min-h-8 items-center gap-1 rounded-lg border border-[#E7E5E4] bg-[#FAFAF9] px-2.5 text-xs font-semibold text-[#57534E] transition hover:border-[#065F46]/40 hover:text-[#065F46]"
                                        @click="copyText(displayCode)"
                                    >
                                        <Check v-if="copiedCode" class="h-3.5 w-3.5 text-[#059669]" />
                                        <Copy v-else class="h-3.5 w-3.5" />
                                        {{ copiedCode ? 'Tersalin' : 'Salin' }}
                                    </button>
                                </div>
                                <p v-if="lookupResult.receipt_code" class="text-xs font-medium text-[#78716C] tabular-nums">
                                    Kode referensi awal: {{ lookupResult.reference_code }}
                                </p>
                            </div>

                            <span
                                v-if="lookupResult.period_name"
                                class="rounded-full border border-[#E7E5E4] bg-[#FAFAF9] px-3 py-1 text-xs font-semibold text-[#57534E]"
                            >
                                {{ lookupResult.period_name }}
                            </span>
                        </div>

                        <!-- Pesan Kontekstual Berdasarkan Status -->
                        <div
                            v-if="lookupResult.status === 'pending'"
                            class="flex items-start gap-3 rounded-xl border border-[#FDE68A] bg-[#FFFBEB] p-4 text-sm text-[#B45309]"
                        >
                            <Clock class="mt-0.5 h-5 w-5 shrink-0" />
                            <div class="space-y-1">
                                <p class="font-bold">Menunggu Verifikasi Panitia</p>
                                <p class="text-xs leading-relaxed">
                                    Pengajuan Anda sudah tercatat. Nomor kuitansi resmi (<strong>ZKT-...</strong>) akan terbit setelah panitia memverifikasi penerimaan zakat/donasi Anda.
                                </p>
                            </div>
                        </div>

                        <div
                            v-else-if="lookupResult.status === 'verified'"
                            class="flex items-start gap-3 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] p-4 text-sm text-[#065F46]"
                        >
                            <Check class="mt-0.5 h-5 w-5 shrink-0" />
                            <div class="space-y-1">
                                <p class="font-bold">Transaksi Telah Diverifikasi</p>
                                <p class="text-xs leading-relaxed">
                                    Zakat/donasi Anda sudah diterima panitia dan dihitung ke dalam papan rekap resmi {{ orgProfile.mosque_name || 'Masjid Ar-Ridlo' }}.
                                </p>
                            </div>
                        </div>

                        <div
                            v-else-if="lookupResult.status === 'rejected'"
                            class="flex items-start gap-3 rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#B91C1C]"
                        >
                            <XCircle class="mt-0.5 h-5 w-5 shrink-0" />
                            <div class="space-y-1">
                                <p class="font-bold">Pengajuan Ditolak</p>
                                <p class="text-xs leading-relaxed">
                                    {{ lookupResult.reject_reason || 'Tidak ada catatan alasan dari panitia.' }}
                                </p>
                            </div>
                        </div>

                        <!-- Ringkasan Identitas (Tersamar) -->
                        <dl class="grid gap-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-medium text-[#78716C]">Nama Muzakki</dt>
                                <dd class="font-bold text-[#1C1917]">{{ lookupResult.muzakki_name_masked }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-[#78716C]">No. WhatsApp Terdaftar</dt>
                                <dd class="font-bold text-[#1C1917] tabular-nums">{{ lookupResult.phone_masked }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-[#78716C]">Waktu Pengajuan</dt>
                                <dd class="font-semibold text-[#1C1917] tabular-nums">
                                    {{ formatDateTime(lookupResult.submitted_at) }}
                                </dd>
                            </div>
                            <div v-if="lookupResult.verified_at">
                                <dt class="text-xs font-medium text-[#78716C]">Waktu Verifikasi / Tindakan</dt>
                                <dd class="font-semibold text-[#1C1917] tabular-nums">
                                    {{ formatDateTime(lookupResult.verified_at) }}
                                </dd>
                            </div>
                        </dl>

                        <!-- Rincian Setoran -->
                        <div class="space-y-2.5">
                            <p class="text-xs font-bold tracking-wide text-[#57534E] uppercase">Rincian Setoran</p>
                            <div class="divide-y divide-[#E7E5E4] rounded-xl border border-[#E7E5E4] bg-[#FAFAF9]">
                                <div
                                    v-for="(item, idx) in lookupResult.items"
                                    :key="idx"
                                    class="flex items-center justify-between gap-3 px-4 py-3 text-sm"
                                >
                                    <div>
                                        <p class="font-bold text-[#1C1917]">{{ item.category_label }}</p>
                                        <p v-if="item.qty" class="text-xs text-[#78716C] tabular-nums">
                                            {{ item.qty }} {{ item.category === 'fidyah' ? 'hari' : 'jiwa' }}
                                        </p>
                                    </div>
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-bold tabular-nums"
                                        :class="
                                            item.payment_medium === 'beras'
                                                ? 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]'
                                                : 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]'
                                        "
                                    >
                                        <Wheat v-if="item.payment_medium === 'beras'" class="h-3 w-3" />
                                        <Wallet v-else class="h-3 w-3" />
                                        {{ item.payment_medium === 'beras' ? formatKg(item.rice_kg) : formatRupiah(item.cash_amount) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Total Beras & Uang Terpisah -->
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="card-rice rounded-xl px-4 py-3">
                                <p class="text-[11px] font-bold text-[#B45309] uppercase">Total Beras</p>
                                <p class="text-lg font-extrabold text-[#1C1917] tabular-nums">
                                    {{ formatKg(lookupResult.total_rice_kg) }}
                                </p>
                            </div>
                            <div class="card-cash rounded-xl px-4 py-3">
                                <p class="text-[11px] font-bold text-[#065F46] uppercase">Total Uang</p>
                                <p class="text-lg font-extrabold text-[#1C1917] tabular-nums">
                                    {{ formatRupiah(lookupResult.total_cash_amount) }}
                                </p>
                            </div>
                        </div>

                        <!-- Aksi Lanjutan -->
                        <div class="flex flex-wrap gap-3 border-t border-[#E7E5E4] pt-4">
                            <a
                                v-if="lookupResult.receipt_url"
                                :href="lookupResult.receipt_url"
                                class="btn-emerald inline-flex min-h-11 items-center gap-2 rounded-xl px-5 py-2.5 text-sm font-bold shadow-sm transition"
                            >
                                <ExternalLink class="h-4 w-4" />
                                Buka Kuitansi Digital
                            </a>
                            <a
                                v-if="lookupResult.wa_committee_url"
                                :href="lookupResult.wa_committee_url"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-5 py-2.5 text-sm font-semibold text-[#065F46] transition hover:bg-[#D1FAE5]"
                            >
                                <MessageCircle class="h-4 w-4" />
                                Hubungi WA Panitia
                            </a>
                        </div>
                    </div>
                </article>

                <!-- Info Keamanan -->
                <p class="flex items-start gap-2 px-1 text-xs text-[#78716C]">
                    <Info class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                    <span>
                        Jika kode referensi atau nomor WhatsApp hilang, silakan hubungi panitia {{ orgProfile.mosque_name || 'Masjid Ar-Ridlo' }} untuk pengecekan manual.
                    </span>
                </p>
            </template>
        </div>
    </PublicLayout>
</template>