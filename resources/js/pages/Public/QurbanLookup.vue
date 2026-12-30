<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowLeft,
    CheckCircle2,
    Clock,
    Copy,
    MessageCircle,
    Search,
    ShieldCheck,
    XCircle,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import {
    FIELD_DEFAULT_CLASS,
    FIELD_ERROR_CLASS,
    focusFirstFormError,
} from '@/lib/formErrorFocus';
import { formatDateTime, formatRupiah } from '@/lib/format';

interface AllocatedAnimal {
    animal_code: string;
    variant_name: string | null;
    label: string | null;
    status_label: string;
}

interface LookupResult {
    reference_code: string | null;
    receipt_code: string | null;
    status: string;
    status_label: string;
    reject_reason: string | null;
    contact_name_masked: string;
    phone_masked: string;
    period_name: string | null;
    variant_name: string;
    animal_type_label: string;
    registration_mode: string;
    share_count: number;
    payment_plan: string;
    declared_payment_amount: number | null;
    estimated_total_amount: number | null;
    allocated_animal: AllocatedAnimal | null;
    submitted_at: string | null;
    verified_at: string | null;
    wa_committee_url: string | null;
}

const props = defineProps<{
    prefillCode: string;
    lookupResult: LookupResult | null;
    periodActive: boolean;
    periodMode: 'ramadan' | 'idul_adha' | 'off_season' | string;
    activePeriodName: string | null;
    orgProfile: {
        organization_name?: string;
        mosque_name?: string;
        address?: string;
        whatsapp_committee?: string;
    };
}>();

const formRef = ref<HTMLFormElement | null>(null);

const form = useForm({
    code: props.prefillCode || '',
    phone_verify: '',
});

watch(
    () => props.prefillCode,
    (val) => {
        if (val && !form.code) {
            form.code = val;
        }
    },
);

const lookupError = computed(
    () => (form.errors as Record<string, string | undefined>).lookup,
);

const copiedCode = ref(false);
const copyCode = async (code: string) => {
    try {
        await navigator.clipboard.writeText(code);
        copiedCode.value = true;
        setTimeout(() => {
            copiedCode.value = false;
        }, 2000);
    } catch {
        // Abaikan bila clipboard tidak tersedia
    }
};

const paymentPlanLabel = (plan: string): string => {
    if (plan === 'full') return 'Bayar Lunas';
    if (plan === 'dp') return 'DP / Cicilan';
    return 'Bayar di Tempat';
};

const modeLabel = (mode: string): string =>
    mode === 'whole' ? '1 Ekor Utuh' : 'Patungan';

const submitLookup = () => {
    form.transform((data) => ({
        code: String(data.code ?? '').trim().toUpperCase(),
        phone_verify: String(data.phone_verify ?? '').replace(/\D+/g, ''),
    })).post('/cek-qurban', {
        preserveScroll: true,
        onError: (errors) => {
            void focusFirstFormError(formRef.value, errors);
        },
    });
};
</script>

<template>
    <PublicLayout>
        <Head :title="`Cek Status Qurban — ${orgProfile.mosque_name || 'Masjid Ar-Ridlo'}`" />

        <div class="mx-auto max-w-2xl space-y-6 px-4 py-8 sm:px-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <Link
                    href="/info-qurban"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#57534E] hover:text-[#065F46]"
                >
                    <ArrowLeft class="h-4 w-4" />
                    Kembali ke Info Qurban
                </Link>
                <Link
                    v-if="periodActive"
                    href="/ajukan-qurban"
                    class="btn-emerald inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-bold"
                >
                    Daftar Qurban
                </Link>
            </div>

            <div class="space-y-1.5">
                <h1 class="text-2xl font-extrabold tracking-tight text-[#1C1917] sm:text-3xl">
                    Cek Status Pendaftaran Qurban
                </h1>
                <p class="text-sm text-[#57534E]">
                    Masukkan kode referensi/kuitansi dan verifikasi nomor WhatsApp penanggung jawab untuk melihat status verifikasi dan alokasi hewan.
                </p>
            </div>

            <!-- Form Pencarian -->
            <form
                ref="formRef"
                class="space-y-4 rounded-2xl border border-[#E7E5E4] bg-white p-5 sm:p-6"
                novalidate
                @submit.prevent="submitLookup"
            >
                <div
                    v-if="lookupError"
                    data-error-key="lookup"
                    data-field-error
                    class="flex items-start gap-2.5 rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-3 text-xs font-semibold text-[#B91C1C]"
                >
                    <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
                    <p>{{ lookupError }}</p>
                </div>

                <div data-error-wrapper>
                    <label for="qurban_lookup_code" class="mb-1 block text-xs font-semibold text-[#57534E]">
                        Kode Referensi atau Kode Kuitansi *
                    </label>
                    <input
                        id="qurban_lookup_code"
                        v-model="form.code"
                        data-error-key="code"
                        :aria-invalid="Boolean(form.errors.code)"
                        type="text"
                        required
                        autocomplete="off"
                        placeholder="Contoh: QRB-REF-0001 atau QRB-2026-0001"
                        :class="[
                            'min-h-11 w-full rounded-xl border bg-[#FAFAF9] px-3 text-sm font-semibold uppercase tabular-nums outline-none',
                            form.errors.code ? FIELD_ERROR_CLASS : FIELD_DEFAULT_CLASS,
                        ]"
                    />
                    <p v-if="form.errors.code" data-field-error class="mt-1 text-xs font-medium text-[#B91C1C]">
                        {{ form.errors.code }}
                    </p>
                </div>

                <div data-error-wrapper>
                    <label for="qurban_phone_verify" class="mb-1 block text-xs font-semibold text-[#57534E]">
                        Verifikasi Nomor WhatsApp (4 digit terakhir atau nomor lengkap) *
                    </label>
                    <input
                        id="qurban_phone_verify"
                        v-model="form.phone_verify"
                        data-error-key="phone_verify"
                        :aria-invalid="Boolean(form.errors.phone_verify)"
                        type="tel"
                        inputmode="tel"
                        required
                        autocomplete="off"
                        placeholder="Contoh: 7890 atau 081234567890"
                        :class="[
                            'min-h-11 w-full rounded-xl border bg-[#FAFAF9] px-3 text-sm tabular-nums outline-none',
                            form.errors.phone_verify ? FIELD_ERROR_CLASS : FIELD_DEFAULT_CLASS,
                        ]"
                    />
                    <p v-if="form.errors.phone_verify" data-field-error class="mt-1 text-xs font-medium text-[#B91C1C]">
                        {{ form.errors.phone_verify }}
                    </p>
                </div>

                <div class="flex items-start gap-2 text-[11px] text-[#78716C]">
                    <ShieldCheck class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#065F46]" />
                    <p>Nama dan nomor WhatsApp pada hasil pencarian disamarkan demi menjaga privasi shohibul qurban.</p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="btn-emerald inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl px-5 text-sm font-extrabold disabled:opacity-60"
                >
                    <Search class="h-4 w-4" />
                    {{ form.processing ? 'Mencari Data...' : 'Cari Status Pendaftaran' }}
                </button>
            </form>

            <!-- Hasil Pencarian -->
            <section
                v-if="lookupResult"
                class="space-y-4 rounded-2xl border border-[#E7E5E4] bg-white p-5 sm:p-6"
            >
                <!-- Banner Status -->
                <div
                    class="flex items-start gap-3 rounded-xl border p-4"
                    :class="
                        lookupResult.status === 'verified'
                            ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]'
                            : lookupResult.status === 'rejected'
                              ? 'border-[#FECACA] bg-[#FEF2F2] text-[#B91C1C]'
                              : 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]'
                    "
                >
                    <CheckCircle2 v-if="lookupResult.status === 'verified'" class="mt-0.5 h-5 w-5 shrink-0" />
                    <XCircle v-else-if="lookupResult.status === 'rejected'" class="mt-0.5 h-5 w-5 shrink-0" />
                    <Clock v-else class="mt-0.5 h-5 w-5 shrink-0" />
                    <div class="space-y-0.5">
                        <p class="text-sm font-extrabold">
                            Status: {{ lookupResult.status_label }}
                        </p>
                        <p v-if="lookupResult.status === 'pending'" class="text-xs opacity-90">
                            Pengajuan Anda sedang dalam antrean pemeriksaan panitia.
                        </p>
                        <p v-else-if="lookupResult.status === 'verified'" class="text-xs opacity-90">
                            Pendaftaran telah disahkan dan peserta sudah dialokasikan ke hewan qurban.
                        </p>
                        <p v-else-if="lookupResult.status === 'rejected' && lookupResult.reject_reason" class="text-xs opacity-90">
                            Alasan penolakan: <strong>{{ lookupResult.reject_reason }}</strong>
                        </p>
                    </div>
                </div>

                <!-- Kode & Ringkasan -->
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E7E5E4] pb-3">
                    <div>
                        <p class="text-[11px] font-semibold text-[#78716C] uppercase">
                            {{ lookupResult.receipt_code ? 'Kode Kuitansi' : 'Kode Referensi' }}
                        </p>
                        <p class="text-lg font-extrabold text-[#1C1917] tabular-nums">
                            {{ lookupResult.receipt_code || lookupResult.reference_code }}
                        </p>
                        <p v-if="lookupResult.receipt_code && lookupResult.reference_code" class="text-[11px] text-[#78716C] tabular-nums">
                            Ref awal: {{ lookupResult.reference_code }}
                        </p>
                    </div>
                    <button
                        v-if="lookupResult.receipt_code || lookupResult.reference_code"
                        type="button"
                        class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-xs font-bold text-[#1C1917]"
                        @click="copyCode((lookupResult.receipt_code || lookupResult.reference_code)!)"
                    >
                        <Copy class="h-3.5 w-3.5" />
                        {{ copiedCode ? 'Disalin' : 'Salin Kode' }}
                    </button>
                </div>

                <!-- Detail Grid -->
                <dl class="grid gap-3 text-xs sm:grid-cols-2">
                    <div class="rounded-xl bg-[#FAFAF9] p-3">
                        <dt class="text-[#78716C]">Periode</dt>
                        <dd class="mt-0.5 font-bold text-[#1C1917]">{{ lookupResult.period_name || '-' }}</dd>
                    </div>
                    <div class="rounded-xl bg-[#FAFAF9] p-3">
                        <dt class="text-[#78716C]">Penanggung Jawab</dt>
                        <dd class="mt-0.5 font-bold text-[#1C1917]">
                            {{ lookupResult.contact_name_masked }} ({{ lookupResult.phone_masked }})
                        </dd>
                    </div>
                    <div class="rounded-xl bg-[#FAFAF9] p-3">
                        <dt class="text-[#78716C]">Hewan &amp; Varian</dt>
                        <dd class="mt-0.5 font-bold text-[#1C1917]">
                            {{ lookupResult.variant_name }} ({{ lookupResult.animal_type_label }})
                        </dd>
                    </div>
                    <div class="rounded-xl bg-[#FAFAF9] p-3">
                        <dt class="text-[#78716C]">Skema &amp; Bagian</dt>
                        <dd class="mt-0.5 font-bold text-[#1C1917] tabular-nums">
                            {{ modeLabel(lookupResult.registration_mode) }} • {{ lookupResult.share_count }} bagian
                        </dd>
                    </div>
                    <div class="rounded-xl bg-[#FAFAF9] p-3">
                        <dt class="text-[#78716C]">Rencana Pembayaran</dt>
                        <dd class="mt-0.5 font-bold text-[#1C1917]">
                            {{ paymentPlanLabel(lookupResult.payment_plan) }}
                        </dd>
                    </div>
                    <div class="rounded-xl bg-[#FAFAF9] p-3">
                        <dt class="text-[#78716C]">Nominal Tercatat / Estimasi</dt>
                        <dd class="mt-0.5 font-bold text-[#1C1917] tabular-nums">
                            <template v-if="lookupResult.declared_payment_amount !== null">
                                {{ formatRupiah(lookupResult.declared_payment_amount) }}
                            </template>
                            <template v-else>—</template>
                            <span v-if="lookupResult.estimated_total_amount !== null" class="font-normal text-[#78716C]">
                                / {{ formatRupiah(lookupResult.estimated_total_amount) }}
                            </span>
                        </dd>
                    </div>
                    <div class="rounded-xl bg-[#FAFAF9] p-3">
                        <dt class="text-[#78716C]">Waktu Pengajuan</dt>
                        <dd class="mt-0.5 font-semibold text-[#1C1917] tabular-nums">
                            {{ formatDateTime(lookupResult.submitted_at) }}
                        </dd>
                    </div>
                    <div class="rounded-xl bg-[#FAFAF9] p-3">
                        <dt class="text-[#78716C]">Waktu Verifikasi</dt>
                        <dd class="mt-0.5 font-semibold text-[#1C1917] tabular-nums">
                            {{ lookupResult.verified_at ? formatDateTime(lookupResult.verified_at) : 'Belum diverifikasi' }}
                        </dd>
                    </div>
                </dl>

                <!-- Alokasi Hewan (jika verified) -->
                <div
                    v-if="lookupResult.allocated_animal"
                    class="rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] p-4"
                >
                    <p class="text-[11px] font-bold tracking-wide text-[#065F46] uppercase">
                        Alokasi Hewan Qurban
                    </p>
                    <div class="mt-1 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-base font-extrabold text-[#065F46] tabular-nums">
                                {{ lookupResult.allocated_animal.animal_code }}
                                <span v-if="lookupResult.allocated_animal.variant_name">
                                    — {{ lookupResult.allocated_animal.variant_name }}
                                </span>
                            </p>
                            <p v-if="lookupResult.allocated_animal.label" class="text-xs text-[#065F46]/90">
                                {{ lookupResult.allocated_animal.label }}
                            </p>
                        </div>
                        <span class="rounded-full border border-[#A7F3D0] bg-white px-3 py-1 text-xs font-bold text-[#065F46]">
                            {{ lookupResult.allocated_animal.status_label }}
                        </span>
                    </div>
                </div>

                <!-- Kontak Panitia -->
                <div v-if="lookupResult.wa_committee_url" class="pt-1">
                    <a
                        :href="lookupResult.wa_committee_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-4 text-xs font-bold text-[#065F46] hover:bg-[#D1FAE5]"
                    >
                        <MessageCircle class="h-4 w-4" />
                        Tanyakan Status ke Panitia via WhatsApp
                    </a>
                </div>
            </section>

            <p v-if="!periodActive" class="text-center text-xs text-[#78716C]">
                Saat ini di luar periode aktif Idul Adha — pengecekan status riwayat pengajuan tetap dapat dilakukan.
            </p>
        </div>
    </PublicLayout>
</template>