<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowLeft,
    CheckCircle2,
    ClipboardCheck,
    Copy,
    FileText,
    Info,
    Plus,
    QrCode,
    Search,
    Send,
    Trash2,
    Upload,
    Users,
    X,
    ZoomIn,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { formatRupiah } from '@/lib/format';

interface QurbanVariant {
    key: string;
    name: string;
    animal_kind: 'sapi' | 'kambing' | 'domba';
    animal_kind_label: string;
    max_shares: number;
    whole_price: number | null;
    share_price: number | null;
    effective_share_price: number | null;
    is_standard: boolean;
}

interface PublicIncompleteCow {
    id: number;
    animal_code: string;
    variant_key: string | null;
    variant_name: string;
    label: string | null;
    max_shares: number;
    shares_used: number;
    remaining_slots: number;
    slaughter_date: string | null;
}

interface PaymentQrisSettings {
    qris_image_url: string | null;
    qris_label: string | null;
    bank_account_info: string | null;
    min_dp_per_share: number;
    min_dp_per_whole_goat: number;
    allow_on_site_payment: boolean;
}

interface ParticipantFormItem {
    participant_name: string;
    on_behalf_of: string;
    address: string;
    share_count: number;
    show_on_board: boolean;
    hide_address_on_board: boolean;
}

interface SubmittedQurbanRef {
    code: string;
    status: string;
    status_label: string;
    variant_name: string;
    share_count: number;
    payment_plan: string;
}

const props = defineProps<{
    period: {
        id: number;
        name: string;
        start_date: string | null;
        end_date: string | null;
    } | null;
    periodActive: boolean;
    periodMode: 'ramadan' | 'idul_adha' | 'off_season' | string;
    activePeriodName: string | null;
    enabled: boolean;
    variants: QurbanVariant[];
    incompleteCows: PublicIncompleteCow[];
    prefillAnimalId: number | null;
    paymentQris: PaymentQrisSettings;
    orgProfile: {
        organization_name?: string;
        mosque_name?: string;
        address?: string;
        whatsapp_committee?: string;
    };
}>();

const page = usePage();

const flash = computed(() => (page.props.flash as Record<string, any> | undefined) ?? {});
const submittedRef = computed<SubmittedQurbanRef | null>(
    () => (flash.value.submitted_qurban_reference as SubmittedQurbanRef | undefined) ?? null,
);

const prefilledCow = computed<PublicIncompleteCow | null>(() => {
    if (!props.prefillAnimalId) return null;
    return props.incompleteCows.find((c) => c.id === props.prefillAnimalId) ?? null;
});

const initialVariantKey = (() => {
    if (prefilledCow.value?.variant_key) {
        const matched = props.variants.find((v) => v.key === prefilledCow.value?.variant_key);
        if (matched) return matched.key;
    }
    return props.variants[0]?.key ?? '';
})();

const initialMode: 'patungan' | 'whole' = (() => {
    if (prefilledCow.value) return 'patungan';
    const v = props.variants.find((item) => item.key === initialVariantKey);
    return v?.animal_kind === 'sapi' ? 'patungan' : 'whole';
})();

const createBlankItem = (): ParticipantFormItem => ({
    participant_name: '',
    on_behalf_of: '',
    address: '',
    share_count: 1,
    show_on_board: true,
    hide_address_on_board: false,
});

const form = useForm<{
    variant_key: string;
    registration_mode: 'patungan' | 'whole';
    target_animal_id: number | '' ;
    contact_name: string;
    contact_phone: string;
    same_address: boolean;
    primary_address: string;
    items: ParticipantFormItem[];
    payment_plan: 'dp' | 'full' | 'on_site';
    declared_payment_amount: number | '' | null;
    payment_proof: File | null;
    notes: string;
}>({
    variant_key: initialVariantKey,
    registration_mode: initialMode,
    target_animal_id: prefilledCow.value?.id ?? '',
    contact_name: '',
    contact_phone: '',
    same_address: true,
    primary_address: '',
    items: [createBlankItem()],
    payment_plan: 'dp',
    declared_payment_amount: '',
    payment_proof: null,
    notes: '',
});

const selectedVariant = computed<QurbanVariant | null>(
    () => props.variants.find((v) => v.key === form.variant_key) ?? null,
);

const isSapi = computed(() => selectedVariant.value?.animal_kind === 'sapi');
const variantMaxShares = computed(() => selectedVariant.value?.max_shares ?? 1);
const maxAllowedItems = computed(() => (isSapi.value ? Math.min(variantMaxShares.value, 7) : 1));

const sortedIncompleteCows = computed(() => {
    const activeKey = selectedVariant.value?.key;
    return [...props.incompleteCows].sort((a, b) => {
        const aMatch = activeKey && a.variant_key === activeKey ? 0 : 1;
        const bMatch = activeKey && b.variant_key === activeKey ? 0 : 1;
        if (aMatch !== bMatch) return aMatch - bMatch;
        return a.remaining_slots - b.remaining_slots;
    });
});

const selectedTargetCow = computed<PublicIncompleteCow | null>(() => {
    if (!form.target_animal_id) return null;
    return props.incompleteCows.find((c) => c.id === Number(form.target_animal_id)) ?? null;
});

const totalShares = computed(() => {
    if (!isSapi.value) return 1;
    return form.items.reduce((sum, item) => sum + Math.max(1, Number(item.share_count || 1)), 0);
});

const exceedsVariantLimit = computed(() => totalShares.value > variantMaxShares.value);
const exceedsTargetCowLimit = computed(
    () =>
        form.registration_mode === 'patungan' &&
        selectedTargetCow.value !== null &&
        totalShares.value > selectedTargetCow.value.remaining_slots,
);

const estimatedTotal = computed<number | null>(() => {
    const v = selectedVariant.value;
    if (!v) return null;
    if (!isSapi.value || form.registration_mode === 'whole') {
        return v.whole_price;
    }
    if (v.effective_share_price === null) return null;
    return v.effective_share_price * totalShares.value;
});

const minDpAmount = computed(() => {
    const base = isSapi.value
        ? Number(props.paymentQris.min_dp_per_share ?? 0)
        : Number(props.paymentQris.min_dp_per_whole_goat ?? 0);
    return Math.max(0, base) * totalShares.value;
});

const isTransferRequired = computed(() => form.payment_plan === 'dp' || form.payment_plan === 'full');

const committeeWaUrl = computed(() => {
    const raw = String(props.orgProfile.whatsapp_committee ?? '');
    let digits = raw.replace(/\D+/g, '');
    if (!digits) return null;
    if (digits.startsWith('0')) digits = '62' + digits.slice(1);
    else if (digits.startsWith('8')) digits = '62' + digits;
    const mosque = props.orgProfile.mosque_name || 'Masjid Ar-Ridlo';
    const text = `Assalamu'alaikum Panitia Qurban ${mosque}. Saya ingin menanyakan informasi pendaftaran qurban.`;
    return `https://wa.me/${digits}?text=${encodeURIComponent(text)}`;
});

watch(
    () => form.variant_key,
    () => {
        if (!isSapi.value) {
            form.registration_mode = 'whole';
            form.target_animal_id = '';
            form.items = [
                {
                    ...(form.items[0] ?? createBlankItem()),
                    share_count: 1,
                },
            ];
        } else if (form.items.length > maxAllowedItems.value) {
            form.items = form.items.slice(0, maxAllowedItems.value);
        }
    },
);

watch(
    () => form.registration_mode,
    (mode) => {
        if (mode === 'whole') {
            form.target_animal_id = '';
        }
    },
);

watch(
    () => form.payment_plan,
    (plan) => {
        if (plan === 'full' && estimatedTotal.value !== null) {
            form.declared_payment_amount = estimatedTotal.value;
        } else if (plan === 'dp' && minDpAmount.value > 0 && !form.declared_payment_amount) {
            form.declared_payment_amount = minDpAmount.value;
        } else if (plan === 'on_site') {
            form.declared_payment_amount = '';
            clearProof();
        }
    },
);

const addParticipantRow = () => {
    if (!isSapi.value || form.items.length >= maxAllowedItems.value) return;
    form.items.push(createBlankItem());
};

const fillAllWholeSlots = () => {
    if (!isSapi.value || form.registration_mode !== 'whole') return;
    const targetCount = maxAllowedItems.value;
    while (form.items.length < targetCount) {
        form.items.push(createBlankItem());
    }
    form.items.forEach((item) => {
        item.share_count = 1;
    });
};

const removeParticipantRow = (index: number) => {
    if (form.items.length <= 1) return;
    form.items.splice(index, 1);
};

const maxShareForRow = (index: number): number => {
    if (!isSapi.value) return 1;
    const others = form.items.reduce(
        (sum, item, idx) => (idx === index ? sum : sum + Math.max(1, Number(item.share_count || 1))),
        0,
    );
    const maxAllowed = Math.min(variantMaxShares.value, 7);
    return Math.max(1, Math.min(7, maxAllowed - others));
};

// --- Bukti Pembayaran & Pratinjau ---
const proofInputRef = ref<HTMLInputElement | null>(null);
const proofPreviewUrl = ref<string | null>(null);
const proofIsImage = ref(false);
const localProofError = ref('');
const qrisZoomOpen = ref(false);

const clearProof = () => {
    if (proofPreviewUrl.value) {
        URL.revokeObjectURL(proofPreviewUrl.value);
        proofPreviewUrl.value = null;
    }
    proofIsImage.value = false;
    localProofError.value = '';
    form.payment_proof = null;
    if (proofInputRef.value) proofInputRef.value.value = '';
};

const onProofChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;

    clearProof();
    if (!file) return;

    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
    if (!allowedTypes.includes(file.type)) {
        localProofError.value = 'Format file harus JPG, PNG, WebP, atau PDF.';
        return;
    }
    if (file.size > 4 * 1024 * 1024) {
        localProofError.value = 'Ukuran file maksimal 4 MB.';
        return;
    }

    form.payment_proof = file;
    if (file.type.startsWith('image/')) {
        proofIsImage.value = true;
        proofPreviewUrl.value = URL.createObjectURL(file);
    }
};

const formatFileSize = (bytes: number): string => {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
};

const copySuccessKey = ref<string | null>(null);
const copyText = async (text: string, key: string) => {
    try {
        await navigator.clipboard.writeText(text);
        copySuccessKey.value = key;
        setTimeout(() => {
            if (copySuccessKey.value === key) copySuccessKey.value = null;
        }, 2000);
    } catch {
        // Fallback diam bila clipboard tidak didukung
    }
};

const paymentPlanLabel = (plan: string): string => {
    if (plan === 'full') return 'Lunas';
    if (plan === 'dp') return 'DP / Cicilan';
    return 'Bayar di Tempat';
};

const fieldError = (key: string): string | undefined =>
    (form.errors as Record<string, string | undefined>)[key];

const submit = () => {
    localProofError.value = '';

    if (isTransferRequired.value && !form.payment_proof) {
        localProofError.value =
            form.payment_plan === 'dp'
                ? 'Bukti pembayaran DP wajib diunggah.'
                : 'Bukti pembayaran lunas wajib diunggah.';
        return;
    }

    form.transform((data) => ({
        variant_key: data.variant_key,
        registration_mode: isSapi.value ? data.registration_mode : 'whole',
        target_animal_id:
            isSapi.value && data.registration_mode === 'patungan' && data.target_animal_id
                ? Number(data.target_animal_id)
                : null,
        contact_name: data.contact_name,
        contact_phone: data.contact_phone,
        same_address: data.same_address ? 1 : 0,
        primary_address: data.primary_address,
        items: data.items.map((item) => ({
            participant_name: item.participant_name,
            on_behalf_of: item.on_behalf_of || null,
            address: data.same_address ? null : item.address || null,
            share_count: isSapi.value ? Math.max(1, Number(item.share_count || 1)) : 1,
            show_on_board: item.show_on_board ? 1 : 0,
            hide_address_on_board: item.hide_address_on_board ? 1 : 0,
        })),
        payment_plan: data.payment_plan,
        payment_method: data.payment_plan === 'on_site' ? 'on_site' : 'transfer',
        declared_payment_amount:
            data.payment_plan === 'on_site'
                ? null
                : data.declared_payment_amount !== '' && data.declared_payment_amount !== null
                  ? Number(data.declared_payment_amount)
                  : null,
        payment_proof: data.payment_plan === 'on_site' ? null : data.payment_proof,
        notes: data.notes || null,
    })).post('/ajukan-qurban', {
        forceFormData: true,
        preserveScroll: false,
        onSuccess: () => {
            clearProof();
            form.reset(
                'contact_name',
                'contact_phone',
                'primary_address',
                'declared_payment_amount',
                'notes',
                'target_animal_id',
            );
            form.same_address = true;
            form.items = [createBlankItem()];
            form.payment_plan = 'dp';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
    });
};

onBeforeUnmount(() => {
    if (proofPreviewUrl.value) URL.revokeObjectURL(proofPreviewUrl.value);
});
</script>

<template>
    <PublicLayout>
        <Head :title="`Daftar Qurban — ${orgProfile.mosque_name || 'Masjid Ar-Ridlo'}`" />

        <div class="mx-auto max-w-4xl space-y-6 px-4 py-8 sm:px-6">
            <!-- Header Navigation -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <Link
                    href="/info-qurban"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#57534E] hover:text-[#065F46]"
                >
                    <ArrowLeft class="h-4 w-4" />
                    Kembali ke Info Qurban
                </Link>
                <Link
                    href="/cek-qurban"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3.5 py-2 text-xs font-bold text-[#1C1917] hover:bg-[#F5F5F4]"
                >
                    <Search class="h-3.5 w-3.5 text-[#065F46]" />
                    Cek Status Pendaftaran
                </Link>
            </div>

            <!-- Title -->
            <div class="space-y-1.5">
                <span
                    class="inline-flex items-center rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-0.5 text-xs font-bold text-[#065F46]"
                >
                    {{ period?.name ?? 'Layanan Qurban Mandiri' }}
                </span>
                <h1 class="text-2xl font-extrabold tracking-tight text-[#1C1917] sm:text-3xl">
                    Formulir Pendaftaran Qurban
                </h1>
                <p class="text-sm text-[#57534E]">
                    Daftarkan diri sendiri, keluarga, atau rombongan hingga 7 nama sekaligus untuk 1 ekor sapi dengan 1 penanggung jawab.
                </p>
            </div>

            <!-- Flash: Kode Referensi Berhasil -->
            <div
                v-if="submittedRef"
                class="space-y-4 rounded-2xl border border-[#A7F3D0] bg-[#ECFDF5] p-5 sm:p-6"
            >
                <div class="flex items-start gap-3">
                    <CheckCircle2 class="mt-0.5 h-6 w-6 shrink-0 text-[#059669]" />
                    <div class="space-y-1">
                        <h2 class="text-base font-extrabold text-[#065F46]">
                            Pengajuan Qurban Berhasil Dikirim
                        </h2>
                        <p class="text-xs text-[#065F46]/90">
                            Simpan kode referensi berikut untuk memantau proses verifikasi panitia melalui halaman Cek Status.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#A7F3D0] bg-white p-4">
                    <div>
                        <p class="text-[11px] font-bold tracking-wide text-[#57534E] uppercase">
                            Kode Referensi
                        </p>
                        <p class="text-xl font-extrabold tracking-tight text-[#065F46] tabular-nums">
                            {{ submittedRef.code }}
                        </p>
                        <p class="mt-0.5 text-xs text-[#57534E]">
                            {{ submittedRef.variant_name }} • {{ submittedRef.share_count }} bagian • {{ paymentPlanLabel(submittedRef.payment_plan) }} • {{ submittedRef.status_label }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-xs font-bold text-[#1C1917]"
                            @click="copyText(submittedRef.code, 'ref')"
                        >
                            <ClipboardCheck v-if="copySuccessKey === 'ref'" class="h-3.5 w-3.5 text-[#059669]" />
                            <Copy v-else class="h-3.5 w-3.5" />
                            {{ copySuccessKey === 'ref' ? 'Disalin' : 'Salin Kode' }}
                        </button>
                        <Link
                            :href="`/cek-qurban?kode=${encodeURIComponent(submittedRef.code)}`"
                            class="btn-emerald inline-flex min-h-9 items-center gap-1.5 rounded-xl px-3.5 text-xs font-bold"
                        >
                            <Search class="h-3.5 w-3.5" />
                            Cek Status
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Fallback jika hanya flash.success tanpa submitted_qurban_reference -->
            <div
                v-else-if="flash.success"
                class="flex items-start gap-3 rounded-2xl border border-[#A7F3D0] bg-[#ECFDF5] p-4 text-sm text-[#065F46]"
            >
                <CheckCircle2 class="mt-0.5 h-5 w-5 shrink-0 text-[#059669]" />
                <div class="space-y-1">
                    <p class="font-bold">{{ flash.success }}</p>
                    <Link href="/cek-qurban" class="inline-flex items-center gap-1 text-xs font-bold underline">
                        Buka halaman Cek Status Qurban
                    </Link>
                </div>
            </div>

            <!-- Di luar periode Idul Adha -->
            <div
                v-if="!periodActive"
                class="space-y-3 rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] p-6 text-center"
            >
                <AlertCircle class="mx-auto h-8 w-8 text-[#D97706]" />
                <h2 class="text-base font-extrabold text-[#B45309]">
                    Pendaftaran Qurban Belum Dibuka
                </h2>
                <p class="mx-auto max-w-md text-sm text-[#92400E]">
                    Saat ini berada di luar periode aktif Idul Adha
                    <template v-if="activePeriodName"> (periode aktif: <strong>{{ activePeriodName }}</strong>)</template>.
                    Anda tetap dapat mengecek riwayat status pengajuan sebelumnya.
                </p>
                <div class="flex flex-wrap justify-center gap-2 pt-1">
                    <Link
                        href="/cek-qurban"
                        class="btn-emerald inline-flex min-h-10 items-center gap-1.5 rounded-xl px-4 text-xs font-bold"
                    >
                        <Search class="h-4 w-4" />
                        Cek Status Qurban
                    </Link>
                    <Link
                        href="/info-qurban"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-4 text-xs font-bold text-[#1C1917]"
                    >
                        Info Qurban
                    </Link>
                </div>
            </div>

            <!-- Form ditutup admin -->
            <div
                v-else-if="!enabled"
                class="space-y-3 rounded-2xl border border-[#E7E5E4] bg-white p-6 text-center"
            >
                <AlertCircle class="mx-auto h-8 w-8 text-[#78716C]" />
                <h2 class="text-base font-extrabold text-[#1C1917]">
                    Pendaftaran Mandiri Sedang Ditutup
                </h2>
                <p class="mx-auto max-w-md text-sm text-[#57534E]">
                    Panitia sementara menutup formulir pendaftaran online. Silakan hubungi panitia untuk pendaftaran langsung.
                </p>
                <div class="flex flex-wrap justify-center gap-2 pt-1">
                    <a
                        v-if="committeeWaUrl"
                        :href="committeeWaUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn-emerald inline-flex min-h-10 items-center gap-1.5 rounded-xl px-4 text-xs font-bold"
                    >
                        Hubungi Panitia (WhatsApp)
                    </a>
                    <Link
                        href="/cek-qurban"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-4 text-xs font-bold text-[#1C1917]"
                    >
                        Cek Status
                    </Link>
                </div>
            </div>

            <!-- Form Utama -->
            <form v-else class="space-y-6" @submit.prevent="submit">
                <!-- Error Global Form -->
                <div
                    v-if="fieldError('form')"
                    class="flex items-start gap-2.5 rounded-2xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#B91C1C]"
                >
                    <AlertCircle class="mt-0.5 h-5 w-5 shrink-0" />
                    <p class="font-medium">{{ fieldError('form') }}</p>
                </div>

                <!-- Step 1: Pilih Varian Hewan & Mode -->
                <section class="space-y-4 rounded-2xl border border-[#E7E5E4] bg-white p-5 sm:p-6">
                    <div class="border-b border-[#E7E5E4] pb-3">
                        <h2 class="text-base font-extrabold text-[#1C1917]">
                            1. Pilih Varian Hewan Qurban
                        </h2>
                        <p class="text-xs text-[#57534E]">
                            Harga mengikuti ketetapan panitia pada periode {{ period?.name }}.
                        </p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <button
                            v-for="variant in variants"
                            :key="variant.key"
                            type="button"
                            class="flex flex-col items-start gap-1 rounded-xl border p-4 text-left transition"
                            :class="
                                form.variant_key === variant.key
                                    ? 'border-[#065F46] bg-[#ECFDF5] ring-2 ring-[#065F46]/20'
                                    : 'border-[#E7E5E4] bg-[#FAFAF9] hover:border-[#065F46]/40'
                            "
                            @click="form.variant_key = variant.key"
                        >
                            <div class="flex w-full items-center justify-between gap-2">
                                <span class="text-sm font-extrabold text-[#1C1917]">
                                    {{ variant.name }}
                                </span>
                                <span class="rounded-full bg-white px-2 py-0.5 text-[10px] font-bold text-[#57534E] border border-[#E7E5E4]">
                                    {{ variant.animal_kind_label }}
                                </span>
                            </div>

                            <p class="mt-1 text-xs text-[#57534E] tabular-nums">
                                <template v-if="variant.whole_price">
                                    1 ekor: <strong class="text-[#1C1917]">{{ formatRupiah(variant.whole_price) }}</strong>
                                </template>
                                <template v-else>
                                    Harga 1 ekor: konfirmasi panitia
                                </template>
                            </p>

                            <p
                                v-if="variant.max_shares > 1"
                                class="text-xs text-[#065F46] tabular-nums"
                            >
                                <template v-if="variant.effective_share_price">
                                    Patungan 1/{{ variant.max_shares }}: <strong>{{ formatRupiah(variant.effective_share_price) }}</strong>/slot
                                </template>
                                <template v-else>
                                    Patungan hingga {{ variant.max_shares }} bagian
                                </template>
                            </p>
                        </button>
                    </div>
                    <p v-if="fieldError('variant_key')" class="text-xs font-medium text-[#B91C1C]">
                        {{ fieldError('variant_key') }}
                    </p>

                    <!-- Mode Sapi: Patungan vs Utuh -->
                    <div v-if="isSapi" class="space-y-3 pt-2">
                        <label class="block text-xs font-bold text-[#57534E]">
                            Skema Pendaftaran Sapi
                        </label>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label
                                class="flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition"
                                :class="
                                    form.registration_mode === 'patungan'
                                        ? 'border-[#065F46] bg-[#ECFDF5]'
                                        : 'border-[#E7E5E4] bg-[#FAFAF9]'
                                "
                            >
                                <input
                                    v-model="form.registration_mode"
                                    type="radio"
                                    value="patungan"
                                    class="mt-1 accent-[#065F46]"
                                />
                                <div>
                                    <p class="text-sm font-bold text-[#1C1917]">Patungan (per slot)</p>
                                    <p class="text-xs text-[#57534E]">
                                        Gabung bersama jamaah lain dalam 1 ekor sapi.
                                    </p>
                                </div>
                            </label>
                            <label
                                class="flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition"
                                :class="
                                    form.registration_mode === 'whole'
                                        ? 'border-[#065F46] bg-[#ECFDF5]'
                                        : 'border-[#E7E5E4] bg-[#FAFAF9]'
                                "
                            >
                                <input
                                    v-model="form.registration_mode"
                                    type="radio"
                                    value="whole"
                                    class="mt-1 accent-[#065F46]"
                                />
                                <div>
                                    <p class="text-sm font-bold text-[#1C1917]">1 Ekor Utuh (1–{{ maxAllowedItems }} nama)</p>
                                    <p class="text-xs text-[#57534E]">
                                        Dibuatkan 1 kelompok sapi tersendiri (bisa langsung isi 7 nama).
                                    </p>
                                </div>
                            </label>
                        </div>

                        <!-- Pilih sapi patungan kurang slot (opsional) -->
                        <div
                            v-if="form.registration_mode === 'patungan' && sortedIncompleteCows.length > 0"
                            class="space-y-1.5 rounded-xl border border-[#FDE68A] bg-[#FFFBEB] p-3.5"
                        >
                            <label class="flex items-center gap-1.5 text-xs font-bold text-[#B45309]">
                                <Users class="h-3.5 w-3.5" />
                                Pilih Kelompok Sapi yang Masih Kurang Slot (Opsional)
                            </label>
                            <select
                                v-model="form.target_animal_id"
                                class="min-h-10 w-full rounded-xl border border-[#FDE68A] bg-white px-3 text-sm"
                            >
                                <option value="">Otomatis pilihkan panitia</option>
                                <option v-for="cow in sortedIncompleteCows" :key="cow.id" :value="cow.id">
                                    {{ cow.animal_code }} — {{ cow.variant_name }}{{ cow.label ? ` (${cow.label})` : '' }} • sisa {{ cow.remaining_slots }}/{{ cow.max_shares }} slot
                                </option>
                            </select>
                            <p v-if="exceedsTargetCowLimit" class="text-xs font-semibold text-[#B91C1C]">
                                Jumlah bagian ({{ totalShares }}) melebihi sisa slot {{ selectedTargetCow?.animal_code }} ({{ selectedTargetCow?.remaining_slots }} slot).
                            </p>
                        </div>
                    </div>
                </section>

                <!-- Step 2: Penanggung Jawab -->
                <section class="space-y-4 rounded-2xl border border-[#E7E5E4] bg-white p-5 sm:p-6">
                    <div class="border-b border-[#E7E5E4] pb-3">
                        <h2 class="text-base font-extrabold text-[#1C1917]">
                            2. Data Penanggung Jawab (Kontak Utama)
                        </h2>
                        <p class="text-xs text-[#57534E]">
                            Cukup 1 penanggung jawab, 1 nomor WhatsApp aktif, dan 1 bukti bayar untuk seluruh nama dalam pengajuan ini.
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Nama Penanggung Jawab *</label>
                            <input
                                v-model="form.contact_name"
                                type="text"
                                required
                                maxlength="150"
                                placeholder="Contoh: Bpk. Ahmad Fauzi"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                            />
                            <p v-if="fieldError('contact_name')" class="mt-1 text-xs font-medium text-[#B91C1C]">
                                {{ fieldError('contact_name') }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">No. WhatsApp Aktif *</label>
                            <input
                                v-model="form.contact_phone"
                                type="tel"
                                required
                                maxlength="30"
                                placeholder="081234567890"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums"
                            />
                            <p v-if="fieldError('contact_phone')" class="mt-1 text-xs font-medium text-[#B91C1C]">
                                {{ fieldError('contact_phone') }}
                            </p>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">
                            Alamat Utama / Penanggung Jawab *
                        </label>
                        <textarea
                            v-model="form.primary_address"
                            required
                            rows="2"
                            maxlength="500"
                            placeholder="Jalan, RT/RW, Dusun / Kelurahan"
                            class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm"
                        />
                        <p v-if="fieldError('primary_address')" class="mt-1 text-xs font-medium text-[#B91C1C]">
                            {{ fieldError('primary_address') }}
                        </p>
                    </div>

                    <label
                        v-if="isSapi"
                        class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5"
                    >
                        <div>
                            <p class="text-sm font-bold text-[#1C1917]">Alamat semua shohibul qurban sama</p>
                            <p class="text-xs text-[#57534E]">
                                Matikan jika ada peserta dengan alamat berbeda dari penanggung jawab.
                            </p>
                        </div>
                        <input
                            v-model="form.same_address"
                            type="checkbox"
                            class="h-5 w-5 rounded accent-[#065F46]"
                        />
                    </label>
                </section>

                <!-- Step 3: Daftar Shohibul Qurban -->
                <section class="space-y-4 rounded-2xl border border-[#E7E5E4] bg-white p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E7E5E4] pb-3">
                        <div>
                            <h2 class="text-base font-extrabold text-[#1C1917]">
                                3. Daftar Nama Shohibul Qurban
                            </h2>
                            <p class="text-xs text-[#57534E] tabular-nums">
                                Total bagian: <strong>{{ totalShares }}</strong>
                                <template v-if="isSapi"> / {{ variantMaxShares }} slot maksimal</template>
                            </p>
                        </div>

                        <div v-if="isSapi" class="flex flex-wrap gap-2">
                            <button
                                v-if="form.registration_mode === 'whole' && form.items.length < maxAllowedItems"
                                type="button"
                                class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#FDE68A] bg-[#FFFBEB] px-3 text-xs font-bold text-[#B45309]"
                                @click="fillAllWholeSlots"
                            >
                                <Users class="h-3.5 w-3.5" />
                                Isi {{ maxAllowedItems }} Kolom Nama
                            </button>
                            <button
                                type="button"
                                :disabled="form.items.length >= maxAllowedItems || totalShares >= variantMaxShares"
                                class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3 text-xs font-bold text-[#065F46] disabled:opacity-50"
                                @click="addParticipantRow"
                            >
                                <Plus class="h-3.5 w-3.5" />
                                Tambah Nama
                            </button>
                        </div>
                    </div>

                    <div
                        v-if="exceedsVariantLimit"
                        class="flex items-start gap-2 rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-3 text-xs font-semibold text-[#B91C1C]"
                    >
                        <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>Total bagian ({{ totalShares }}) melebihi kapasitas maksimal {{ variantMaxShares }} slot.</span>
                    </div>

                    <div class="space-y-4">
                        <div
                            v-for="(item, idx) in form.items"
                            :key="idx"
                            class="space-y-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-extrabold tracking-wide text-[#065F46] uppercase">
                                    Shohibul Qurban #{{ idx + 1 }}
                                </p>
                                <button
                                    v-if="isSapi && form.items.length > 1"
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-2 py-1 text-[11px] font-bold text-[#B91C1C]"
                                    @click="removeParticipantRow(idx)"
                                >
                                    <Trash2 class="h-3 w-3" />
                                    Hapus
                                </button>
                            </div>

                            <div
                                class="grid gap-3"
                                :class="isSapi ? 'sm:grid-cols-[1.4fr_1.2fr_0.6fr]' : 'sm:grid-cols-2'"
                            >
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-[#57534E]">Nama Lengkap *</label>
                                    <input
                                        v-model="item.participant_name"
                                        type="text"
                                        required
                                        maxlength="150"
                                        placeholder="Nama yang berqurban"
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm"
                                    />
                                    <p
                                        v-if="fieldError(`items.${idx}.participant_name`)"
                                        class="mt-1 text-xs font-medium text-[#B91C1C]"
                                    >
                                        {{ fieldError(`items.${idx}.participant_name`) }}
                                    </p>
                                </div>

                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-[#57534E]">Atas Nama (opsional)</label>
                                    <input
                                        v-model="item.on_behalf_of"
                                        type="text"
                                        maxlength="200"
                                        placeholder="Contoh: Keluarga / Alm. ..."
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm"
                                    />
                                </div>

                                <div v-if="isSapi">
                                    <label class="mb-1 block text-xs font-semibold text-[#57534E]">Bagian</label>
                                    <input
                                        v-model.number="item.share_count"
                                        type="number"
                                        min="1"
                                        :max="maxShareForRow(idx)"
                                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm tabular-nums"
                                    />
                                </div>
                            </div>

                            <div v-if="isSapi && !form.same_address">
                                <label class="mb-1 block text-xs font-semibold text-[#57534E]">
                                    Alamat Peserta #{{ idx + 1 }} *
                                </label>
                                <textarea
                                    v-model="item.address"
                                    required
                                    rows="2"
                                    maxlength="500"
                                    placeholder="Alamat lengkap peserta ini"
                                    class="w-full rounded-xl border border-[#E7E5E4] bg-white p-2.5 text-sm"
                                />
                                <p
                                    v-if="fieldError(`items.${idx}.address`)"
                                    class="mt-1 text-xs font-medium text-[#B91C1C]"
                                >
                                    {{ fieldError(`items.${idx}.address`) }}
                                </p>
                            </div>

                            <div class="flex flex-wrap gap-x-5 gap-y-2 pt-1 text-xs text-[#57534E]">
                                <label class="inline-flex cursor-pointer items-center gap-2">
                                    <input
                                        v-model="item.show_on_board"
                                        type="checkbox"
                                        class="h-4 w-4 rounded accent-[#065F46]"
                                    />
                                    Tampilkan nama di papan publik (jika mati tampil "Hamba Allah")
                                </label>
                                <label
                                    v-if="item.show_on_board"
                                    class="inline-flex cursor-pointer items-center gap-2"
                                >
                                    <input
                                        v-model="item.hide_address_on_board"
                                        type="checkbox"
                                        class="h-4 w-4 rounded accent-[#065F46]"
                                    />
                                    Sembunyikan alamat di papan publik
                                </label>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Step 4: Skema Pembayaran & Bukti -->
                <section class="space-y-4 rounded-2xl border border-[#E7E5E4] bg-white p-5 sm:p-6">
                    <div class="border-b border-[#E7E5E4] pb-3">
                        <h2 class="text-base font-extrabold text-[#1C1917]">
                            4. Pembayaran &amp; Bukti Transfer
                        </h2>
                        <p class="text-xs text-[#57534E]">
                            Bukti pembayaran disimpan secara privat dan hanya dapat dibuka oleh panitia berwenang.
                        </p>
                    </div>

                    <!-- Estimasi Ringkasan -->
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] p-4">
                        <div>
                            <p class="text-xs font-semibold text-[#065F46]">
                                Estimasi Total ({{ selectedVariant?.name ?? '-' }} • {{ totalShares }} bagian)
                            </p>
                            <p class="text-xl font-extrabold text-[#065F46] tabular-nums">
                                {{ estimatedTotal !== null ? formatRupiah(estimatedTotal) : 'Konfirmasi Panitia' }}
                            </p>
                        </div>
                        <div v-if="minDpAmount > 0" class="text-right text-xs text-[#065F46]">
                            <p class="font-semibold">Minimal DP ({{ totalShares }} bagian)</p>
                            <p class="text-sm font-extrabold tabular-nums">{{ formatRupiah(minDpAmount) }}</p>
                        </div>
                    </div>

                    <!-- Pilihan Skema -->
                    <div
                        class="grid gap-3"
                        :class="paymentQris.allow_on_site_payment ? 'sm:grid-cols-3' : 'sm:grid-cols-2'"
                    >
                        <label
                            class="flex cursor-pointer items-start gap-2.5 rounded-xl border p-3.5 transition"
                            :class="
                                form.payment_plan === 'dp'
                                    ? 'border-[#065F46] bg-[#ECFDF5]'
                                    : 'border-[#E7E5E4] bg-[#FAFAF9]'
                            "
                        >
                            <input v-model="form.payment_plan" type="radio" value="dp" class="mt-1 accent-[#065F46]" />
                            <div>
                                <p class="text-sm font-bold text-[#1C1917]">DP / Cicilan</p>
                                <p class="text-[11px] text-[#57534E]">Transfer sebagian dulu &amp; unggah bukti.</p>
                            </div>
                        </label>

                        <label
                            class="flex cursor-pointer items-start gap-2.5 rounded-xl border p-3.5 transition"
                            :class="
                                form.payment_plan === 'full'
                                    ? 'border-[#065F46] bg-[#ECFDF5]'
                                    : 'border-[#E7E5E4] bg-[#FAFAF9]'
                            "
                        >
                            <input v-model="form.payment_plan" type="radio" value="full" class="mt-1 accent-[#065F46]" />
                            <div>
                                <p class="text-sm font-bold text-[#1C1917]">Bayar Lunas</p>
                                <p class="text-[11px] text-[#57534E]">Transfer penuh &amp; unggah bukti.</p>
                            </div>
                        </label>

                        <label
                            v-if="paymentQris.allow_on_site_payment"
                            class="flex cursor-pointer items-start gap-2.5 rounded-xl border p-3.5 transition"
                            :class="
                                form.payment_plan === 'on_site'
                                    ? 'border-[#065F46] bg-[#ECFDF5]'
                                    : 'border-[#E7E5E4] bg-[#FAFAF9]'
                            "
                        >
                            <input v-model="form.payment_plan" type="radio" value="on_site" class="mt-1 accent-[#065F46]" />
                            <div>
                                <p class="text-sm font-bold text-[#1C1917]">Bayar di Tempat</p>
                                <p class="text-[11px] text-[#57534E]">Titip tunai langsung ke panitia masjid.</p>
                            </div>
                        </label>
                    </div>

                    <!-- QRIS & Rekening + Nominal + Upload -->
                    <div v-if="isTransferRequired" class="grid gap-5 md:grid-cols-2">
                        <!-- Info QRIS / Rekening -->
                        <div class="space-y-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-4">
                            <div class="flex items-center gap-2 text-xs font-extrabold text-[#1C1917]">
                                <QrCode class="h-4 w-4 text-[#065F46]" />
                                {{ paymentQris.qris_label || 'Rekening & QRIS Qurban' }}
                            </div>

                            <div
                                v-if="paymentQris.qris_image_url"
                                class="relative mx-auto w-fit overflow-hidden rounded-xl border border-[#E7E5E4] bg-white p-2"
                            >
                                <img
                                    :src="paymentQris.qris_image_url"
                                    alt="QRIS Qurban"
                                    class="h-44 w-44 object-contain"
                                />
                                <button
                                    type="button"
                                    class="absolute right-2 bottom-2 inline-flex items-center gap-1 rounded-lg bg-[#1C1917]/80 px-2 py-1 text-[10px] font-bold text-white"
                                    @click="qrisZoomOpen = true"
                                >
                                    <ZoomIn class="h-3 w-3" /> Perbesar
                                </button>
                            </div>

                            <div
                                v-if="paymentQris.bank_account_info"
                                class="space-y-1.5 rounded-xl border border-[#E7E5E4] bg-white p-3"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-[11px] font-bold text-[#57534E]">Rekening Transfer</p>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 text-[11px] font-bold text-[#065F46]"
                                        @click="copyText(paymentQris.bank_account_info!, 'bank')"
                                    >
                                        <ClipboardCheck v-if="copySuccessKey === 'bank'" class="h-3 w-3" />
                                        <Copy v-else class="h-3 w-3" />
                                        {{ copySuccessKey === 'bank' ? 'Disalin' : 'Salin' }}
                                    </button>
                                </div>
                                <p class="text-xs whitespace-pre-line font-semibold text-[#1C1917]">
                                    {{ paymentQris.bank_account_info }}
                                </p>
                            </div>

                            <p
                                v-if="!paymentQris.qris_image_url && !paymentQris.bank_account_info"
                                class="text-xs text-[#78716C]"
                            >
                                Info QRIS/rekening belum diatur. Silakan konfirmasi nomor rekening kepada panitia.
                            </p>
                        </div>

                        <!-- Nominal & Upload Bukti -->
                        <div class="space-y-4">
                            <div>
                                <div class="mb-1 flex items-center justify-between gap-2">
                                    <label class="text-xs font-semibold text-[#57534E]">
                                        {{ form.payment_plan === 'dp' ? 'Nominal DP yang Ditransfer (Rp) *' : 'Nominal Pembayaran (Rp) *' }}
                                    </label>
                                    <button
                                        v-if="form.payment_plan === 'full' && estimatedTotal !== null"
                                        type="button"
                                        class="text-[11px] font-bold text-[#065F46] hover:underline"
                                        @click="form.declared_payment_amount = estimatedTotal"
                                    >
                                        Isi sesuai estimasi
                                    </button>
                                    <button
                                        v-else-if="form.payment_plan === 'dp' && minDpAmount > 0"
                                        type="button"
                                        class="text-[11px] font-bold text-[#065F46] hover:underline"
                                        @click="form.declared_payment_amount = minDpAmount"
                                    >
                                        Isi minimal DP
                                    </button>
                                </div>
                                <input
                                    v-model.number="form.declared_payment_amount"
                                    type="number"
                                    required
                                    min="0"
                                    max="500000000"
                                    placeholder="Contoh: 500000"
                                    class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums"
                                />
                                <p v-if="form.payment_plan === 'dp' && minDpAmount > 0" class="mt-1 flex items-center gap-1 text-[11px] text-[#78716C]">
                                    <Info class="h-3 w-3 shrink-0" />
                                    Minimal {{ formatRupiah(minDpAmount) }} untuk {{ totalShares }} bagian.
                                </p>
                                <p v-if="fieldError('declared_payment_amount')" class="mt-1 text-xs font-medium text-[#B91C1C]">
                                    {{ fieldError('declared_payment_amount') }}
                                </p>
                            </div>

                            <div class="space-y-2">
                                <label class="block text-xs font-semibold text-[#57534E]">
                                    Unggah Bukti Pembayaran (JPG, PNG, WebP, atau PDF • Maks 4 MB) *
                                </label>
                                <input
                                    ref="proofInputRef"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp,application/pdf"
                                    class="hidden"
                                    @change="onProofChange"
                                />

                                <div
                                    v-if="form.payment_proof"
                                    class="flex items-center justify-between gap-3 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] p-3"
                                >
                                    <div class="flex min-w-0 items-center gap-3">
                                        <img
                                            v-if="proofIsImage && proofPreviewUrl"
                                            :src="proofPreviewUrl"
                                            alt="Pratinjau bukti"
                                            class="h-12 w-12 shrink-0 rounded-lg border border-[#E7E5E4] bg-white object-cover"
                                        />
                                        <div
                                            v-else
                                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg border border-[#E7E5E4] bg-white text-[#065F46]"
                                        >
                                            <FileText class="h-6 w-6" />
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-bold text-[#1C1917]">
                                                {{ form.payment_proof.name }}
                                            </p>
                                            <p class="text-[11px] text-[#57534E] tabular-nums">
                                                {{ formatFileSize(form.payment_proof.size) }}
                                            </p>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        class="rounded-lg border border-[#FECACA] bg-[#FEF2F2] p-1.5 text-[#B91C1C]"
                                        aria-label="Hapus bukti"
                                        @click="clearProof"
                                    >
                                        <X class="h-4 w-4" />
                                    </button>
                                </div>

                                <button
                                    v-else
                                    type="button"
                                    class="flex min-h-24 w-full flex-col items-center justify-center gap-1.5 rounded-xl border border-dashed border-[#A8A29E] bg-[#FAFAF9] p-4 text-center text-xs font-semibold text-[#57534E] hover:border-[#065F46] hover:bg-[#ECFDF5]/40"
                                    @click="proofInputRef?.click()"
                                >
                                    <Upload class="h-5 w-5 text-[#065F46]" />
                                    <span>Klik untuk memilih foto atau PDF bukti transfer</span>
                                </button>

                                <p v-if="localProofError" class="text-xs font-medium text-[#B91C1C]">
                                    {{ localProofError }}
                                </p>
                                <p v-if="fieldError('payment_proof')" class="text-xs font-medium text-[#B91C1C]">
                                    {{ fieldError('payment_proof') }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div
                        v-else
                        class="flex items-start gap-2.5 rounded-xl border border-[#FDE68A] bg-[#FFFBEB] p-3.5 text-xs text-[#92400E]"
                    >
                        <Info class="mt-0.5 h-4 w-4 shrink-0 text-[#D97706]" />
                        <p>
                            Pengajuan akan masuk ke antrean dengan status <strong>Menunggu</strong>. Silakan menyerahkan pembayaran langsung ke meja panitia Masjid {{ orgProfile.mosque_name || 'Ar-Ridlo' }} sambil menyebutkan kode referensi Anda.
                        </p>
                    </div>

                    <!-- Catatan Tambahan -->
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">
                            Catatan untuk Panitia (opsional)
                        </label>
                        <textarea
                            v-model="form.notes"
                            rows="2"
                            maxlength="1000"
                            placeholder="Contoh: Request pemotongan hari ke-2, atau permintaan khusus lainnya."
                            class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm"
                        />
                    </div>
                </section>

                <!-- Tombol Kirim -->
                <div class="flex flex-wrap items-center justify-end gap-3">
                    <Link
                        href="/info-qurban"
                        class="inline-flex min-h-11 items-center rounded-xl border border-[#E7E5E4] bg-white px-5 text-sm font-semibold text-[#57534E] hover:bg-[#F5F5F4]"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing || exceedsVariantLimit || exceedsTargetCowLimit"
                        class="btn-emerald inline-flex min-h-11 items-center gap-2 rounded-xl px-6 text-sm font-extrabold shadow-sm disabled:opacity-60"
                    >
                        <Send class="h-4 w-4" />
                        {{ form.processing ? 'Mengirim Pengajuan...' : 'Kirim Pendaftaran Qurban' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Zoom Modal QRIS -->
        <div v-if="qrisZoomOpen && paymentQris.qris_image_url" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/75" @click="qrisZoomOpen = false" />
            <div class="relative z-10 w-full max-w-md rounded-2xl border border-[#E7E5E4] bg-white p-4 shadow-xl">
                <div class="mb-3 flex items-center justify-between">
                    <p class="text-sm font-extrabold text-[#1C1917]">
                        {{ paymentQris.qris_label || 'QRIS Qurban' }}
                    </p>
                    <button type="button" class="rounded-lg p-1 text-[#57534E]" @click="qrisZoomOpen = false">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <img :src="paymentQris.qris_image_url" alt="QRIS Qurban" class="w-full rounded-xl bg-white object-contain" />
            </div>
        </div>
    </PublicLayout>
</template>