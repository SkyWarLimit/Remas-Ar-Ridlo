<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarClock,
    Check,
    CheckCircle2,
    Copy,
    HeartHandshake,
    Info,
    Layers,
    MessageCircle,
    Minus,
    Plus,
    QrCode,
    Search,
    ShieldCheck,
    Sparkles,
    Trash2,
    UploadCloud,
    Wallet,
    Wheat,
    X,
    ZoomIn,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import {
    FIELD_DEFAULT_CLASS,
    FIELD_ERROR_CLASS,
    focusFirstFormError,
} from '@/lib/formErrorFocus';
import { formatKg, formatRupiah } from '@/lib/format';

interface FormItemRow {
    category: string;
    payment_medium: 'beras' | 'uang';
    qty: number | string;
    rice_kg: number | string;
    cash_amount: number | string;
    note: string;
}

const props = withDefaults(
    defineProps<{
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
        periodMode?: 'ramadan' | 'idul_adha' | 'off_season';
        periodActive?: boolean;
        activePeriodName?: string | null;
        riceEnabled?: boolean;
        paymentQris?: {
            qris_image_url: string | null;
            qris_label: string | null;
            bank_account_info: string | null;
        };
        orgProfile: {
            organization_name?: string;
            mosque_name?: string;
            whatsapp_committee?: string;
        };
        categories: Array<{ value: string; label: string }>;
        mediums: Array<{ value: string; label: string }>;
    }>(),
    {
        riceEnabled: true,
        paymentQris: () => ({
            qris_image_url: null,
            qris_label: null,
            bank_account_info: null,
        }),
    },
);

const page = usePage();
const hideSubmitted = ref(false);
const qrisZoomOpen = ref(false);
const copiedRef = ref(false);
const copiedBank = ref(false);

const formRef = ref<HTMLFormElement | null>(null);
const proofInputRef = ref<HTMLInputElement | null>(null);
const proofPreviewUrl = ref<string | null>(null);

const isRiceEnabled = computed(() => props.riceEnabled !== false);

const effectivePeriodMode = computed<'ramadan' | 'idul_adha' | 'off_season'>(() => {
    if (props.periodMode) return props.periodMode;
    const globalMode = page.props.periodMode as 'ramadan' | 'idul_adha' | 'off_season' | undefined;
    if (globalMode === 'ramadan' || globalMode === 'idul_adha' || globalMode === 'off_season') {
        return globalMode;
    }
    return props.period ? 'ramadan' : 'off_season';
});

const isRamadanPeriod = computed(() => {
    if (props.periodActive === false) return false;
    return effectivePeriodMode.value === 'ramadan' && Boolean(props.period);
});

const displayActivePeriodName = computed(
    () => props.activePeriodName ?? (page.props.activePeriod as { name?: string } | null | undefined)?.name ?? null,
);

const submittedRef = computed(() => {
    if (hideSubmitted.value) return null;
    const refData = (page.props.flash as Record<string, any> | undefined)?.submitted_reference;
    return refData ?? null;
});

const defaultItem = (): FormItemRow => {
    if (isRiceEnabled.value) {
        return {
            category: 'zakat_fitrah',
            payment_medium: 'beras',
            qty: 1,
            rice_kg: props.period?.settings?.beras_per_jiwa_kg ?? 2.5,
            cash_amount: '',
            note: '',
        };
    }

    return {
        category: 'zakat_fitrah',
        payment_medium: 'uang',
        qty: 1,
        rice_kg: '',
        cash_amount: props.period?.settings?.uang_per_jiwa ?? 45000,
        note: '',
    };
};

const form = useForm<{
    period_id: number;
    muzakki_name: string;
    phone: string;
    rt_rw: string;
    address: string;
    show_on_board: boolean;
    hide_address_on_board: boolean;
    payment_proof: File | null;
    items: FormItemRow[];
}>({
    period_id: props.period?.id ?? 0,
    muzakki_name: '',
    phone: '',
    rt_rw: '',
    address: '',
    show_on_board: false,
    hide_address_on_board: false,
    payment_proof: null,
    items: [defaultItem()],
});

const errorsMap = computed(() => form.errors as Record<string, string>);
const firstErrorMessage = computed(() => Object.values(errorsMap.value)[0] ?? null);

const itemError = (index: number, field: string): string | undefined => {
    return errorsMap.value[`items.${index}.${field}`];
};

const hasCashItem = computed(() => form.items.some((item) => item.payment_medium === 'uang'));

const clearProof = () => {
    if (proofPreviewUrl.value) {
        URL.revokeObjectURL(proofPreviewUrl.value);
        proofPreviewUrl.value = null;
    }
    if (proofInputRef.value) {
        proofInputRef.value.value = '';
    }
    form.payment_proof = null;
    form.clearErrors('payment_proof');
};

watch(hasCashItem, (needsProof) => {
    if (!needsProof && form.payment_proof) {
        clearProof();
    }
});

const onProofChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;

    if (proofPreviewUrl.value) {
        URL.revokeObjectURL(proofPreviewUrl.value);
        proofPreviewUrl.value = null;
    }

    form.clearErrors('payment_proof');
    form.payment_proof = file;

    if (file) {
        proofPreviewUrl.value = URL.createObjectURL(file);
    }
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
    if (medium === 'beras' && !isRiceEnabled.value) return;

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
    const text = `Assalamu'alaikum Panitia ${props.orgProfile.mosque_name || 'Masjid Ar-Ridlo'}.\nSaya telah mengirim pengajuan zakat/donasi mandiri dengan kode referensi ${submittedRef.value.code}. Mohon informasi untuk konfirmasi penyerahan/verifikasi.`;
    return `https://wa.me/${digits}?text=${encodeURIComponent(text)}`;
});

const copyText = async (text: string, target: 'ref' | 'bank') => {
    try {
        await navigator.clipboard.writeText(text);
        if (target === 'ref') {
            copiedRef.value = true;
            setTimeout(() => (copiedRef.value = false), 2200);
        } else {
            copiedBank.value = true;
            setTimeout(() => (copiedBank.value = false), 2200);
        }
    } catch {
        // Fallback diam bila clipboard diblokir browser
    }
};

const submit = () => {
    hideSubmitted.value = false;

    if (hasCashItem.value && !form.payment_proof) {
        form.setError('payment_proof', 'Bukti pembayaran wajib diunggah jika terdapat setoran berupa uang.');
        void focusFirstFormError(formRef.value, form.errors);
        return;
    }

    form.transform((data) => {
        const payload: Record<string, any> = {
            period_id: data.period_id,
            muzakki_name: data.muzakki_name.trim(),
            phone: data.phone.trim(),
            rt_rw: data.rt_rw.trim() || null,
            address: data.address.trim(),
            show_on_board: data.show_on_board ? 1 : 0,
            hide_address_on_board: data.hide_address_on_board ? 1 : 0,
            items: data.items.map((item) => ({
                category: item.category,
                payment_medium: item.payment_medium,
                qty: item.qty === '' ? null : Number(item.qty),
                rice_kg: item.payment_medium === 'beras' && item.rice_kg !== '' ? Number(item.rice_kg) : null,
                cash_amount: item.payment_medium === 'uang' && item.cash_amount !== '' ? Number(item.cash_amount) : null,
                note: item.note.trim() || null,
            })),
        };

        if (hasCashItem.value && data.payment_proof instanceof File) {
            payload.payment_proof = data.payment_proof;
        }

        return payload;
    }).post('/ajukan-zakat', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            clearProof();
            form.reset();
            form.period_id = props.period?.id ?? 0;
            form.items = [defaultItem()];
        },
        onError: (errors) => {
            void focusFirstFormError(formRef.value, errors);
        },
    });
};

const startNewSubmission = () => {
    hideSubmitted.value = true;
};

const onKeyDown = (event: KeyboardEvent) => {
    if (event.key === 'Escape' && qrisZoomOpen.value) {
        qrisZoomOpen.value = false;
    }
};

onMounted(() => window.addEventListener('keydown', onKeyDown));
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeyDown);
    if (proofPreviewUrl.value) URL.revokeObjectURL(proofPreviewUrl.value);
});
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
                        <p class="text-sm text-[#57534E]">Simpan Kode Referensi Sementara Anda:</p>
                        <div class="flex items-center justify-center gap-2">
                            <div class="rounded-xl border border-dashed border-[#FDE68A] bg-[#FFFBEB] px-6 py-3 text-2xl font-extrabold tracking-wide text-[#B45309] tabular-nums">
                                {{ submittedRef.code }}
                            </div>
                            <button
                                type="button"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3 text-xs font-bold text-[#1C1917] hover:bg-[#F5F5F4]"
                                @click="copyText(submittedRef.code, 'ref')"
                            >
                                <Check v-if="copiedRef" class="h-4 w-4 text-[#059669]" />
                                <Copy v-else class="h-4 w-4" />
                                {{ copiedRef ? 'Tersalin' : 'Salin' }}
                            </button>
                        </div>
                        <p class="mx-auto max-w-md pt-1 text-xs leading-relaxed text-[#57534E]">
                            Ini belum merupakan kuitansi resmi. Nomor kuitansi sah (<strong>ZKT-...</strong>) baru akan diterbitkan setelah panitia memeriksa pembayaran dan memverifikasi pengajuan Anda.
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
                            :href="`/cek-zakat?kode=${encodeURIComponent(submittedRef.code)}`"
                            class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-5 py-2.5 text-sm font-semibold text-[#065F46] hover:bg-[#D1FAE5]"
                        >
                            <Search class="h-4 w-4" />
                            Cek Status Pengajuan
                        </Link>
                        <button
                            type="button"
                            class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-[#E7E5E4] bg-white px-5 py-2.5 text-sm font-semibold text-[#1C1917] hover:bg-[#FAFAF9]"
                            @click="startNewSubmission"
                        >
                            Ajukan Lagi
                        </button>
                        <Link
                            href="/"
                            class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-[#E7E5E4] bg-white px-5 py-2.5 text-sm font-semibold text-[#1C1917] hover:bg-[#FAFAF9]"
                        >
                            Kembali ke Beranda
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Inactive / Wrong Period -->
            <div v-else-if="!isRamadanPeriod" class="rounded-2xl border border-[#E7E5E4] bg-white p-8 text-center">
                <Layers v-if="effectivePeriodMode === 'idul_adha'" class="mx-auto mb-3 h-9 w-9 text-[#D97706]" />
                <CalendarClock v-else class="mx-auto mb-3 h-9 w-9 text-[#065F46]" />
                <h2 class="text-base font-bold text-[#1C1917]">Layanan Zakat Sedang Tidak Aktif</h2>
                <p v-if="effectivePeriodMode === 'idul_adha'" class="mx-auto mt-1.5 max-w-md text-sm text-[#57534E]">
                    Saat ini periode aktif adalah <strong>{{ displayActivePeriodName || 'Idul Adha' }}</strong>.
                    Pengajuan zakat &amp; donasi Ramadan sedang tidak dibuka — silakan lihat informasi Qurban atau agenda masjid.
                </p>
                <p v-else class="mx-auto mt-1.5 max-w-md text-sm text-[#57534E]">
                    Saat ini belum ada periode Ramadan yang aktif. Silakan cek <strong>Jadwal Rutin</strong> dan <strong>Event</strong>
                    {{ orgProfile.mosque_name || 'Masjid Ar-Ridlo' }} untuk kegiatan terbaru.
                </p>
                <div class="mt-5 flex flex-wrap justify-center gap-2.5">
                    <Link
                        v-if="effectivePeriodMode === 'idul_adha'"
                        href="/info-qurban"
                        class="btn-emerald inline-flex min-h-10 items-center gap-2 rounded-xl px-4 text-xs font-bold"
                    >
                        <Layers class="h-4 w-4" />
                        Lihat Info Qurban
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
            </div>

            <!-- Closed Toggle While Ramadan Active -->
            <div v-else-if="!period || !enabled" class="rounded-2xl border border-[#E7E5E4] bg-white p-8 text-center">
                <HeartHandshake class="mx-auto mb-3 h-9 w-9 text-[#D97706]" />
                <h2 class="text-base font-bold text-[#1C1917]">Form Pengajuan Mandiri Sedang Ditutup</h2>
                <p class="mt-1 text-sm text-[#57534E]">
                    Silakan datang langsung ke meja panitia zakat {{ orgProfile.mosque_name || 'Masjid Ar-Ridlo' }}.
                </p>
            </div>

            <!-- Form -->
            <form ref="formRef" v-else class="space-y-6" novalidate @submit.prevent="submit">
                <div
                    v-if="form.hasErrors && firstErrorMessage && firstErrorMessage !== errorsMap.form"
                    data-field-error
                    class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm font-medium text-[#B91C1C]"
                >
                    Periksa kembali input Anda: {{ firstErrorMessage }}
                </div>

                <div
                    v-if="errorsMap.form"
                    data-error-key="form"
                    data-field-error
                    class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm font-medium text-[#B91C1C]"
                >
                    {{ errorsMap.form }}
                </div>

                <!-- Identitas Muzakki -->
                <div class="space-y-4 rounded-2xl border border-[#E7E5E4] bg-white p-5 sm:p-6">
                    <h2 class="text-base font-bold text-[#1C1917]">Identitas Muzakki</h2>

                    <div data-error-wrapper>
                        <label class="mb-1.5 block text-sm font-semibold text-[#1C1917]" for="muzakki_name">
                            Nama Lengkap <span class="text-[#DC2626]">*</span>
                        </label>
                        <input
                            id="muzakki_name"
                            v-model="form.muzakki_name"
                            data-error-key="muzakki_name"
                            :aria-invalid="Boolean(form.errors.muzakki_name)"
                            type="text"
                            required
                            placeholder="Contoh: Budi Santoso"
                            :class="[
                                'min-h-11 w-full rounded-xl border bg-white px-3.5 text-sm outline-none',
                                form.errors.muzakki_name ? FIELD_ERROR_CLASS : FIELD_DEFAULT_CLASS,
                            ]"
                        />
                        <p v-if="form.errors.muzakki_name" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                            {{ form.errors.muzakki_name }}
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div data-error-wrapper>
                            <label class="mb-1.5 block text-sm font-semibold text-[#1C1917]" for="phone">
                                No. WhatsApp <span class="text-[#DC2626]">*</span>
                            </label>
                            <input
                                id="phone"
                                v-model="form.phone"
                                data-error-key="phone"
                                :aria-invalid="Boolean(form.errors.phone)"
                                type="tel"
                                required
                                placeholder="081234567890"
                                :class="[
                                    'min-h-11 w-full rounded-xl border bg-white px-3.5 text-sm tabular-nums outline-none',
                                    form.errors.phone ? FIELD_ERROR_CLASS : FIELD_DEFAULT_CLASS,
                                ]"
                            />
                            <p v-if="form.errors.phone" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                                {{ form.errors.phone }}
                            </p>
                            <p class="mt-1 text-xs text-[#78716C]">Hanya untuk verifikasi &amp; kirim kuitansi, tidak tampil publik.</p>
                        </div>

                        <div data-error-wrapper>
                            <label class="mb-1.5 block text-sm font-semibold text-[#1C1917]" for="rt_rw">
                                RT/RW <span class="text-xs font-normal text-[#78716C]">(opsional)</span>
                            </label>
                            <input
                                id="rt_rw"
                                v-model="form.rt_rw"
                                data-error-key="rt_rw"
                                :aria-invalid="Boolean(form.errors.rt_rw)"
                                type="text"
                                placeholder="Contoh: 02/05"
                                :class="[
                                    'min-h-11 w-full rounded-xl border bg-white px-3.5 text-sm outline-none',
                                    form.errors.rt_rw ? FIELD_ERROR_CLASS : FIELD_DEFAULT_CLASS,
                                ]"
                            />
                            <p v-if="form.errors.rt_rw" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                                {{ form.errors.rt_rw }}
                            </p>
                        </div>
                    </div>

                    <div data-error-wrapper>
                        <label class="mb-1.5 block text-sm font-semibold text-[#1C1917]" for="address">
                            Alamat Lengkap <span class="text-[#DC2626]">*</span>
                        </label>
                        <textarea
                            id="address"
                            v-model="form.address"
                            data-error-key="address"
                            :aria-invalid="Boolean(form.errors.address)"
                            rows="2"
                            required
                            placeholder="Contoh: Jl. Melati No. 12, Blok B"
                            :class="[
                                'w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm outline-none',
                                form.errors.address ? FIELD_ERROR_CLASS : FIELD_DEFAULT_CLASS,
                            ]"
                        />
                        <p v-if="form.errors.address" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                            {{ form.errors.address }}
                        </p>
                    </div>

                    <div class="space-y-2.5">
                        <div>
                            <label
                                data-error-wrapper
                                class="flex cursor-pointer items-start gap-3 rounded-xl border bg-[#FAFAF9] p-3.5"
                                :class="
                                    form.errors.show_on_board
                                        ? 'border-[#DC2626] ring-2 ring-[#DC2626]/20'
                                        : 'border-[#E7E5E4]'
                                "
                            >
                                <input
                                    v-model="form.show_on_board"
                                    data-error-key="show_on_board"
                                    :aria-invalid="Boolean(form.errors.show_on_board)"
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
                            <p v-if="form.errors.show_on_board" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                                {{ form.errors.show_on_board }}
                            </p>
                        </div>

                        <div>
                            <label
                                data-error-wrapper
                                class="flex cursor-pointer items-start gap-3 rounded-xl border bg-[#FFFBEB]/60 p-3.5"
                                :class="
                                    form.errors.hide_address_on_board
                                        ? 'border-[#DC2626] ring-2 ring-[#DC2626]/20'
                                        : 'border-[#FDE68A]'
                                "
                            >
                                <input
                                    v-model="form.hide_address_on_board"
                                    data-error-key="hide_address_on_board"
                                    :aria-invalid="Boolean(form.errors.hide_address_on_board)"
                                    type="checkbox"
                                    class="mt-0.5 h-4 w-4 rounded border-[#D6D3D1] accent-[#D97706]"
                                />
                                <div class="text-sm">
                                    <p class="font-semibold text-[#1C1917]">Sembunyikan alamat saya di Papan Rekap Live</p>
                                    <p class="text-xs text-[#92400E]">
                                        <strong>Catatan privasi:</strong> jika tidak dicentang, alamat Anda dapat tampil pada Papan Rekap Live publik. Di kuitansi digital resmi, alamat asli tetap dicantumkan.
                                    </p>
                                </div>
                            </label>
                            <p v-if="form.errors.hide_address_on_board" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                                {{ form.errors.hide_address_on_board }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- QRIS Pembayaran Statis (Tepat di Atas Rincian Setoran) -->
                <div class="space-y-4 rounded-2xl border border-[#A7F3D0] bg-white p-5 sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <QrCode class="h-5 w-5 text-[#065F46]" />
                                <h2 class="text-base font-bold text-[#1C1917]">Pembayaran Non-Tunai (QRIS / Rekening)</h2>
                            </div>
                            <p class="mt-1 text-xs text-[#57534E]">
                                Khusus setoran berupa uang, silakan lakukan transfer/scan QRIS resmi berikut sebelum mengunggah bukti pembayaran di bawah.
                            </p>
                        </div>
                        <div
                            v-if="totalCashAmount > 0"
                            class="hidden shrink-0 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-1.5 text-right sm:block"
                        >
                            <p class="text-[10px] font-bold text-[#065F46] uppercase">Total Uang</p>
                            <p class="text-sm font-extrabold text-[#1C1917] tabular-nums">{{ formatRupiah(totalCashAmount) }}</p>
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-12 md:items-center">
                        <div class="md:col-span-5">
                            <button
                                v-if="paymentQris?.qris_image_url"
                                type="button"
                                class="group relative mx-auto flex w-full max-w-[240px] flex-col items-center overflow-hidden rounded-2xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 transition hover:border-[#065F46]"
                                @click="qrisZoomOpen = true"
                            >
                                <img
                                    :src="paymentQris.qris_image_url"
                                    :alt="paymentQris.qris_label || 'QRIS Masjid'"
                                    class="aspect-square w-full rounded-xl bg-white object-contain"
                                />
                                <span class="mt-2 inline-flex items-center gap-1 text-[11px] font-bold text-[#065F46]">
                                    <ZoomIn class="h-3.5 w-3.5" />
                                    Ketuk untuk perbesar QRIS
                                </span>
                            </button>
                            <div
                                v-else
                                class="flex min-h-[160px] flex-col items-center justify-center rounded-2xl border border-dashed border-[#D6D3D1] bg-[#FAFAF9] p-5 text-center"
                            >
                                <QrCode class="mb-2 h-8 w-8 text-[#A8A29E]" />
                                <p class="text-xs font-semibold text-[#57534E]">Foto QRIS belum tersedia</p>
                                <p class="mt-0.5 text-[11px] text-[#78716C]">Gunakan info rekening di samping atau konfirmasi ke panitia.</p>
                            </div>
                        </div>

                        <div class="space-y-3 md:col-span-7">
                            <div v-if="paymentQris?.qris_label" class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-4 py-2.5">
                                <p class="text-[11px] font-bold text-[#78716C] uppercase">Nama Merchant / QRIS</p>
                                <p class="mt-0.5 text-sm font-bold text-[#1C1917]">{{ paymentQris.qris_label }}</p>
                            </div>

                            <div v-if="paymentQris?.bank_account_info" class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-[11px] font-bold text-[#78716C] uppercase">Rekening Cadangan</p>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 rounded-lg border border-[#E7E5E4] bg-white px-2.5 py-1 text-[11px] font-bold text-[#065F46] hover:bg-[#ECFDF5]"
                                        @click="copyText(paymentQris.bank_account_info, 'bank')"
                                    >
                                        <Check v-if="copiedBank" class="h-3 w-3" />
                                        <Copy v-else class="h-3 w-3" />
                                        {{ copiedBank ? 'Tersalin' : 'Salin' }}
                                    </button>
                                </div>
                                <p class="mt-1.5 text-sm font-semibold whitespace-pre-line text-[#1C1917] tabular-nums">
                                    {{ paymentQris.bank_account_info }}
                                </p>
                            </div>

                            <p
                                v-if="!paymentQris?.qris_label && !paymentQris?.bank_account_info"
                                class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5 text-xs text-[#57534E]"
                            >
                                Informasi rekening belum diatur oleh admin. Anda tetap dapat memilih setoran beras (bila dibuka) atau menghubungi panitia sebelum mengirim transfer.
                            </p>
                        </div>
                    </div>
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
                        v-if="!isRiceEnabled"
                        class="flex items-start gap-2 rounded-xl border border-[#FDE68A] bg-[#FFFBEB] px-3.5 py-2.5 text-xs text-[#92400E]"
                    >
                        <Info class="mt-0.5 h-4 w-4 shrink-0 text-[#D97706]" />
                        <span>Pengajuan zakat berupa <strong>beras</strong> secara mandiri sedang ditutup. Pilih medium <strong>Uang</strong> atau serahkan beras langsung ke meja panitia.</span>
                    </div>

                    <p
                        v-if="errorsMap.items"
                        data-error-key="items"
                        data-field-error
                        class="text-xs font-medium text-[#DC2626]"
                    >
                        {{ errorsMap.items }}
                    </p>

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
                            <div data-error-wrapper>
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">Jenis Setoran</label>
                                <select
                                    v-model="item.category"
                                    :data-error-key="`items.${index}.category`"
                                    :aria-invalid="Boolean(itemError(index, 'category'))"
                                    :class="[
                                        'min-h-11 w-full rounded-xl border bg-white px-3 text-sm font-medium outline-none',
                                        itemError(index, 'category') ? FIELD_ERROR_CLASS : FIELD_DEFAULT_CLASS,
                                    ]"
                                    @change="hasStandardCalc(item) && applyStandardCalc(item)"
                                >
                                    <option v-for="cat in categories" :key="cat.value" :value="cat.value">
                                        {{ cat.label }}
                                    </option>
                                </select>
                                <p v-if="itemError(index, 'category')" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                                    {{ itemError(index, 'category') }}
                                </p>
                            </div>

                            <div data-error-wrapper>
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">Medium Pembayaran</label>
                                <div
                                    :data-error-key="`items.${index}.payment_medium`"
                                    :aria-invalid="Boolean(itemError(index, 'payment_medium'))"
                                    class="grid grid-cols-2 gap-1.5 rounded-xl border bg-white p-1"
                                    :class="
                                        itemError(index, 'payment_medium')
                                            ? 'border-[#DC2626] ring-2 ring-[#DC2626]/20'
                                            : 'border-[#E7E5E4]'
                                    "
                                >
                                    <button
                                        v-for="med in mediums"
                                        :key="med.value"
                                        type="button"
                                        :disabled="med.value === 'beras' && !isRiceEnabled"
                                        class="flex min-h-9 items-center justify-center gap-1.5 rounded-lg text-xs font-bold transition disabled:cursor-not-allowed disabled:opacity-40"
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
                                <p v-if="itemError(index, 'payment_medium')" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                                    {{ itemError(index, 'payment_medium') }}
                                </p>
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div v-if="item.category === 'zakat_fitrah' || item.category === 'fidyah'" data-error-wrapper>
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
                                        :data-error-key="`items.${index}.qty`"
                                        :aria-invalid="Boolean(itemError(index, 'qty'))"
                                        type="number"
                                        min="1"
                                        step="1"
                                        :class="[
                                            'min-h-11 w-full rounded-xl border bg-white px-3 text-center text-sm font-bold tabular-nums outline-none',
                                            itemError(index, 'qty') ? FIELD_ERROR_CLASS : FIELD_DEFAULT_CLASS,
                                        ]"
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
                                <p v-if="itemError(index, 'qty')" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                                    {{ itemError(index, 'qty') }}
                                </p>
                            </div>

                            <div
                                v-if="item.payment_medium === 'beras'"
                                data-error-wrapper
                                :class="item.category !== 'zakat_fitrah' && item.category !== 'fidyah' ? 'sm:col-span-2' : ''"
                            >
                                <label class="mb-1 block text-xs font-semibold text-[#B45309]">Berat Beras (kg) *</label>
                                <input
                                    v-model="item.rice_kg"
                                    :data-error-key="`items.${index}.rice_kg`"
                                    :aria-invalid="Boolean(itemError(index, 'rice_kg'))"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    required
                                    placeholder="Contoh: 2.50"
                                    :class="[
                                        'min-h-11 w-full rounded-xl border bg-white px-3.5 text-sm font-bold text-[#1C1917] tabular-nums outline-none',
                                        itemError(index, 'rice_kg')
                                            ? FIELD_ERROR_CLASS
                                            : 'border-[#FDE68A] focus:border-[#D97706] focus:ring-2 focus:ring-[#D97706]/15',
                                    ]"
                                />
                                <p v-if="itemError(index, 'rice_kg')" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                                    {{ itemError(index, 'rice_kg') }}
                                </p>
                            </div>

                            <div
                                v-else
                                data-error-wrapper
                                :class="item.category !== 'zakat_fitrah' && item.category !== 'fidyah' ? 'sm:col-span-2' : ''"
                            >
                                <label class="mb-1 block text-xs font-semibold text-[#065F46]">Nominal Uang (Rp) *</label>
                                <input
                                    v-model="item.cash_amount"
                                    :data-error-key="`items.${index}.cash_amount`"
                                    :aria-invalid="Boolean(itemError(index, 'cash_amount'))"
                                    type="number"
                                    step="1"
                                    min="1"
                                    required
                                    placeholder="Contoh: 45000"
                                    :class="[
                                        'min-h-11 w-full rounded-xl border bg-white px-3.5 text-sm font-bold text-[#1C1917] tabular-nums outline-none',
                                        itemError(index, 'cash_amount')
                                            ? FIELD_ERROR_CLASS
                                            : 'border-[#A7F3D0] focus:border-[#065F46] focus:ring-2 focus:ring-[#065F46]/15',
                                    ]"
                                />
                                <p v-if="itemError(index, 'cash_amount')" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                                    {{ itemError(index, 'cash_amount') }}
                                </p>
                            </div>
                        </div>

                        <div data-error-wrapper>
                            <input
                                v-model="item.note"
                                :data-error-key="`items.${index}.note`"
                                :aria-invalid="Boolean(itemError(index, 'note'))"
                                type="text"
                                placeholder="Catatan singkat (opsional, mis. nama keluarga yang dizakati)"
                                :class="[
                                    'min-h-10 w-full rounded-xl border bg-white px-3 text-xs outline-none',
                                    itemError(index, 'note') ? FIELD_ERROR_CLASS : FIELD_DEFAULT_CLASS,
                                ]"
                            />
                            <p v-if="itemError(index, 'note')" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                                {{ itemError(index, 'note') }}
                            </p>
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

                <!-- Upload Bukti Pembayaran (Wajib jika ada item uang) -->
                <div v-if="hasCashItem" class="space-y-3 rounded-2xl border border-[#E7E5E4] bg-white p-5 sm:p-6">
                    <div>
                        <h2 class="text-base font-bold text-[#1C1917]">
                            Upload Bukti Pembayaran <span class="text-[#DC2626]">*</span>
                        </h2>
                        <p class="mt-0.5 text-xs text-[#57534E]">
                            Wajib karena terdapat setoran berupa uang. Format PNG, JPG, atau WebP (maks. 2 MB). Disimpan secara privat dan hanya dapat dilihat oleh panitia.
                        </p>
                    </div>

                    <input
                        ref="proofInputRef"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        class="hidden"
                        @change="onProofChange"
                    />

                    <div
                        v-if="!proofPreviewUrl"
                        data-error-key="payment_proof"
                        data-error-wrapper
                        :aria-invalid="Boolean(form.errors.payment_proof)"
                        role="button"
                        tabindex="0"
                        class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed px-4 py-8 text-center transition outline-none"
                        :class="
                            form.errors.payment_proof
                                ? 'border-[#DC2626] bg-[#FEF2F2]/40 ring-2 ring-[#DC2626]/20'
                                : 'border-[#A7F3D0] bg-[#ECFDF5]/40 hover:bg-[#ECFDF5]/70'
                        "
                        @click="proofInputRef?.click()"
                        @keydown.enter.prevent="proofInputRef?.click()"
                        @keydown.space.prevent="proofInputRef?.click()"
                    >
                        <UploadCloud class="h-8 w-8 text-[#065F46]" />
                        <p class="text-sm font-bold text-[#1C1917]">Pilih Screenshot / Foto Bukti Transfer</p>
                        <p class="text-xs text-[#57534E]">Klik untuk memilih file dari galeri atau kamera</p>
                    </div>

                    <div
                        v-else
                        data-error-key="payment_proof"
                        data-error-wrapper
                        :aria-invalid="Boolean(form.errors.payment_proof)"
                        class="flex flex-col gap-4 rounded-2xl border bg-[#FAFAF9] p-4 sm:flex-row sm:items-center"
                        :class="
                            form.errors.payment_proof
                                ? 'border-[#DC2626] ring-2 ring-[#DC2626]/20'
                                : 'border-[#E7E5E4]'
                        "
                    >
                        <img
                            :src="proofPreviewUrl"
                            alt="Pratinjau bukti pembayaran"
                            class="h-28 w-28 shrink-0 rounded-xl border border-[#E7E5E4] bg-white object-cover"
                        />
                        <div class="min-w-0 flex-1 space-y-2">
                            <p class="truncate text-sm font-bold text-[#1C1917]">{{ form.payment_proof?.name }}</p>
                            <p class="text-xs text-[#57534E]">Siap dikirim bersama pengajuan Anda.</p>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    class="rounded-xl border border-[#E7E5E4] bg-white px-3 py-1.5 text-xs font-bold text-[#1C1917] hover:bg-[#F5F5F4]"
                                    @click="proofInputRef?.click()"
                                >
                                    Ganti Foto
                                </button>
                                <button
                                    type="button"
                                    class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3 py-1.5 text-xs font-bold text-[#B91C1C] hover:bg-[#FEE2E2]"
                                    @click="clearProof"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </div>

                    <p v-if="form.errors.payment_proof" data-field-error class="mt-1 text-xs font-medium text-[#DC2626]">
                        {{ form.errors.payment_proof }}
                    </p>
                </div>

                <div class="flex flex-col gap-3 rounded-2xl border border-[#E7E5E4] bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="flex items-center gap-2 text-xs text-[#57534E]">
                        <ShieldCheck class="h-4 w-4 shrink-0 text-[#065F46]" />
                        <span>Nomor HP, RT/RW &amp; bukti pembayaran disimpan privat hanya untuk panitia.</span>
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
                    Pengajuan tidak langsung disahkan secara otomatis. Panitia akan memeriksa bukti pembayaran atau penerimaan beras terlebih dahulu sebelum menerbitkan kuitansi resmi.
                </p>
            </form>
        </div>

        <!-- QRIS Zoom Modal -->
        <div v-if="qrisZoomOpen && paymentQris?.qris_image_url" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/70 backdrop-blur-[1px]" @click="qrisZoomOpen = false" />
            <div class="relative z-10 w-full max-w-md rounded-2xl bg-white p-4 shadow-2xl sm:p-5">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <p class="truncate text-sm font-bold text-[#1C1917]">
                        {{ paymentQris.qris_label || 'Scan QRIS Pembayaran' }}
                    </p>
                    <button
                        type="button"
                        class="rounded-xl p-1.5 text-[#57534E] hover:bg-[#F5F5F4]"
                        aria-label="Tutup pratinjau QRIS"
                        @click="qrisZoomOpen = false"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <img
                    :src="paymentQris.qris_image_url"
                    :alt="paymentQris.qris_label || 'QRIS Masjid'"
                    class="max-h-[75vh] w-full rounded-xl border border-[#E7E5E4] bg-white object-contain"
                />
                <p v-if="totalCashAmount > 0" class="mt-3 text-center text-xs font-semibold text-[#065F46] tabular-nums">
                    Nominal setoran uang: {{ formatRupiah(totalCashAmount) }}
                </p>
            </div>
        </div>
    </PublicLayout>
</template>