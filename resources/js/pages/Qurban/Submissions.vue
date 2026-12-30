<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    Check,
    CheckCircle2,
    Clock,
    Copy,
    ExternalLink,
    FileText,
    MessageCircle,
    Plus,
    Search,
    Trash2,
    Upload,
    Users,
    X,
    XCircle,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { formatDateTime, formatRupiah } from '@/lib/format';

interface PeriodOption {
    id: number;
    name: string;
    type: string;
    is_active: boolean;
}

interface PeriodVariant {
    key: string;
    name: string;
    animal_type: 'sapi' | 'kambing' | 'domba' | string;
    max_shares: number;
    whole_price: number | null;
    share_price: number | null;
}

interface IncompleteCow {
    id: number;
    animal_code: string;
    variant_name: string | null;
    label: string | null;
    max_shares: number;
    shares_used: number;
    remaining_slots: number;
}

interface SubmissionParticipantItem {
    participant_name: string;
    on_behalf_of?: string | null;
    address?: string | null;
    share_count?: number;
    show_on_board?: boolean;
    hide_address_on_board?: boolean;
}

interface SubmissionRecord {
    id: number;
    reference_code: string;
    receipt_code: string | null;
    variant_key: string;
    variant_name: string;
    animal_type: 'sapi' | 'kambing' | 'domba' | string;
    animal_type_label: string;
    registration_mode: 'patungan' | 'whole' | string;
    target_animal_id: number | null;
    target_animal: {
        id: number;
        animal_code: string;
        animal_type: string;
        variant_name: string | null;
        label: string | null;
        max_shares: number;
        status: string;
    } | null;
    contact_name: string;
    contact_phone: string;
    same_address: boolean;
    primary_address: string;
    items: SubmissionParticipantItem[];
    share_count: number;
    estimated_total_amount: number;
    payment_method: string | null;
    payment_plan: 'dp' | 'full' | 'on_site' | string;
    declared_payment_amount: number | null;
    has_payment_proof: boolean;
    payment_proof_url: string | null;
    status: 'pending' | 'verified' | 'rejected' | string;
    status_label: string;
    source: string;
    source_label: string;
    reject_reason: string | null;
    notes: string | null;
    verifier_name: string | null;
    verified_at: string | null;
    created_at: string | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    periods: PeriodOption[];
    selectedPeriod: PeriodOption | null;
    submissions: {
        data: SubmissionRecord[];
        links: PaginationLink[];
        current_page: number;
        last_page: number;
        total: number;
    };
    counts: {
        pending: number;
        verified: number;
        rejected: number;
    };
    incompleteCows: {
        items: IncompleteCow[];
        count: number;
        total_remaining_slots: number;
        wa_offer_message: string;
    };
    periodVariants: PeriodVariant[];
    paymentStatuses: Array<{ value: string; label: string }>;
    filters: {
        period_id: number | null;
        status: string;
        search: string;
    };
    canManage: boolean;
    isAdmin: boolean;
}>();

const selectedPeriodId = ref<string>(props.filters.period_id ? String(props.filters.period_id) : '');
const activeStatus = ref(props.filters.status || 'pending');
const searchQuery = ref(props.filters.search || '');
const copiedOffer = ref(false);

const applyFilters = (overrides?: { status?: string; period_id?: string }) => {
    const nextStatus = overrides?.status ?? activeStatus.value;
    const nextPeriod = overrides?.period_id ?? selectedPeriodId.value;
    activeStatus.value = nextStatus;

    router.get(
        '/qurban/pengajuan',
        {
            period_id: nextPeriod || undefined,
            status: nextStatus || 'pending',
            search: searchQuery.value.trim() || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
};

const statusTabs = computed(() => [
    { value: 'pending', label: 'Menunggu', count: props.counts.pending },
    { value: 'verified', label: 'Terverifikasi', count: props.counts.verified },
    { value: 'rejected', label: 'Ditolak', count: props.counts.rejected },
    {
        value: 'all',
        label: 'Semua',
        count: props.counts.pending + props.counts.verified + props.counts.rejected,
    },
]);

const copyWaOffer = async () => {
    const text = props.incompleteCows.wa_offer_message;
    if (!text) return;
    try {
        await navigator.clipboard.writeText(text);
    } catch {
        const el = document.createElement('textarea');
        el.value = text;
        el.setAttribute('readonly', '');
        el.style.position = 'fixed';
        el.style.opacity = '0';
        document.body.appendChild(el);
        el.select();
        document.execCommand('copy');
        document.body.removeChild(el);
    }
    copiedOffer.value = true;
    setTimeout(() => {
        copiedOffer.value = false;
    }, 2000);
};

const waDirectUrl = (submission: SubmissionRecord): string | null => {
    let digits = String(submission.contact_phone ?? '').replace(/\D+/g, '');
    if (!digits) return null;
    if (digits.startsWith('0')) digits = '62' + digits.slice(1);
    else if (digits.startsWith('8')) digits = '62' + digits;
    const msg = `Assalamu'alaikum Bapak/Ibu ${submission.contact_name}, kami dari Panitia Qurban terkait pengajuan ${submission.receipt_code || submission.reference_code}.`;
    return `https://wa.me/${digits}?text=${encodeURIComponent(msg)}`;
};

const paymentPlanLabel = (plan: string): string => {
    if (plan === 'dp') return 'Uang Muka (DP)';
    if (plan === 'full') return 'Lunas';
    if (plan === 'on_site') return 'Bayar di Tempat';
    return plan;
};

const paymentMethodLabel = (method: string | null): string => {
    if (method === 'transfer') return 'Transfer / QRIS';
    if (method === 'on_site') return 'Tunai di Masjid';
    return '-';
};

const cleanPageLabel = (label: string): string =>
    label
        .replace(/&laquo;\s*Previous/i, 'Sebelumnya')
        .replace(/Next\s*&raquo;/i, 'Berikutnya')
        .replace(/«\s*Previous/i, 'Sebelumnya')
        .replace(/Next\s*»/i, 'Berikutnya')
        .replace(/&laquo;/g, '«')
        .replace(/&raquo;/g, '»');

// --- Modal Preview Bukti Pembayaran ---
const previewSubmission = ref<SubmissionRecord | null>(null);

// --- Modal Verifikasi & Alokasi ---
const verifyTarget = ref<SubmissionRecord | null>(null);
const verifyForm = useForm({
    allocation_mode: 'auto' as 'auto' | 'existing' | 'new',
    target_animal_id: '' as string | number,
    animal_label: '',
    slaughter_date: '',
    payment_status: '',
    declared_payment_amount: '' as string | number,
});

const verifyErrors = computed(() => verifyForm.errors as Record<string, string>);

const eligibleExistingCows = computed(() => {
    if (!verifyTarget.value) return [];
    if (verifyTarget.value.animal_type !== 'sapi' || verifyTarget.value.registration_mode === 'whole') {
        return [];
    }
    return props.incompleteCows.items.filter((cow) => cow.remaining_slots >= verifyTarget.value!.share_count);
});

const openVerifyModal = (submission: SubmissionRecord) => {
    verifyTarget.value = submission;
    verifyForm.reset();
    verifyForm.clearErrors();
    verifyForm.allocation_mode = submission.registration_mode === 'whole' ? 'new' : 'auto';
    verifyForm.target_animal_id = '';
    verifyForm.animal_label = '';
    verifyForm.slaughter_date = '';
    verifyForm.payment_status = '';
    verifyForm.declared_payment_amount = submission.declared_payment_amount ?? '';
};

const closeVerifyModal = () => {
    verifyTarget.value = null;
    verifyForm.clearErrors();
};

const submitVerify = () => {
    if (!verifyTarget.value) return;
    verifyForm
        .transform((data) => ({
            allocation_mode: data.allocation_mode,
            target_animal_id: data.allocation_mode === 'existing' && data.target_animal_id ? Number(data.target_animal_id) : null,
            animal_label: data.allocation_mode === 'new' ? data.animal_label || null : null,
            slaughter_date: data.allocation_mode === 'new' ? data.slaughter_date || null : null,
            payment_status: data.payment_status || null,
            declared_payment_amount:
                data.declared_payment_amount === '' ? null : Number(data.declared_payment_amount),
        }))
        .post(`/qurban/pengajuan/${verifyTarget.value.id}/verify`, {
            preserveScroll: true,
            onSuccess: () => closeVerifyModal(),
        });
};

// --- Modal Tolak ---
const rejectTarget = ref<SubmissionRecord | null>(null);
const rejectForm = useForm({
    reject_reason: '',
});
const rejectErrors = computed(() => rejectForm.errors as Record<string, string>);

const openRejectModal = (submission: SubmissionRecord) => {
    rejectTarget.value = submission;
    rejectForm.reset();
    rejectForm.clearErrors();
};

const closeRejectModal = () => {
    rejectTarget.value = null;
    rejectForm.clearErrors();
};

const submitReject = () => {
    if (!rejectTarget.value) return;
    rejectForm.post(`/qurban/pengajuan/${rejectTarget.value.id}/reject`, {
        preserveScroll: true,
        onSuccess: () => closeRejectModal(),
    });
};

// --- Arsip (Admin) ---
const archiveSubmission = (submission: SubmissionRecord) => {
    if (!window.confirm(`Arsipkan pengajuan ${submission.reference_code}?`)) return;
    router.delete(`/qurban/pengajuan/${submission.id}`, {
        preserveScroll: true,
    });
};

// --- Modal Input Walk-In Panitia ---
interface WalkInParticipantDraft {
    participant_name: string;
    on_behalf_of: string;
    address: string;
    share_count: number;
    show_on_board: boolean;
    hide_address_on_board: boolean;
}

const makeEmptyParticipant = (): WalkInParticipantDraft => ({
    participant_name: '',
    on_behalf_of: '',
    address: '',
    share_count: 1,
    show_on_board: true,
    hide_address_on_board: false,
});

const showWalkInModal = ref(false);
const walkInProofInput = ref<HTMLInputElement | null>(null);

const walkInForm = useForm({
    period_id: props.selectedPeriod?.id ?? ('' as string | number),
    variant_key: props.periodVariants[0]?.key ?? '',
    registration_mode: 'patungan' as 'patungan' | 'whole',
    target_animal_id: '' as string | number,
    contact_name: '',
    contact_phone: '',
    same_address: true,
    primary_address: '',
    items: [makeEmptyParticipant()] as WalkInParticipantDraft[],
    payment_plan: 'on_site' as 'dp' | 'full' | 'on_site',
    payment_method: 'on_site' as 'transfer' | 'on_site',
    declared_payment_amount: '' as string | number,
    payment_proof: null as File | null,
    notes: '',
    auto_verify: true,
    allocation_mode: 'auto' as 'auto' | 'existing' | 'new',
    payment_status: '',
    animal_label: '',
    slaughter_date: '',
});

const walkInErrors = computed(() => walkInForm.errors as Record<string, string>);

const selectedWalkInVariant = computed(
    () => props.periodVariants.find((v) => v.key === walkInForm.variant_key) ?? null,
);

const isWalkInSapi = computed(() => selectedWalkInVariant.value?.animal_type === 'sapi');

const walkInMaxItems = computed(() => (isWalkInSapi.value ? 7 : 1));

const walkInTotalShares = computed(() => {
    if (!isWalkInSapi.value) return 1;
    if (walkInForm.registration_mode === 'whole') {
        return selectedWalkInVariant.value?.max_shares || 7;
    }
    return walkInForm.items.reduce((sum, item) => sum + Math.max(1, Number(item.share_count) || 1), 0);
});

const walkInEstimatedTotal = computed(() => {
    const v = selectedWalkInVariant.value;
    if (!v) return 0;
    if (!isWalkInSapi.value || walkInForm.registration_mode === 'whole') {
        return Number(v.whole_price ?? 0);
    }
    return Number(v.share_price ?? 0) * walkInTotalShares.value;
});

const eligibleWalkInCows = computed(() => {
    if (!isWalkInSapi.value || walkInForm.registration_mode === 'whole') return [];
    return props.incompleteCows.items.filter((cow) => cow.remaining_slots >= walkInTotalShares.value);
});

watch(
    () => walkInForm.variant_key,
    () => {
        if (!isWalkInSapi.value) {
            walkInForm.registration_mode = 'whole';
            if (walkInForm.items.length > 1) {
                walkInForm.items = [walkInForm.items[0]];
            }
            walkInForm.items[0].share_count = 1;
            if (walkInForm.allocation_mode === 'existing') {
                walkInForm.allocation_mode = 'new';
            }
        }
    },
);

watch(
    () => walkInForm.registration_mode,
    (mode) => {
        if (mode === 'whole') {
            walkInForm.items.forEach((item) => {
                item.share_count = 1;
            });
            if (walkInForm.allocation_mode === 'existing') {
                walkInForm.allocation_mode = 'new';
            }
        }
    },
);

const openWalkInModal = () => {
    walkInForm.reset();
    walkInForm.clearErrors();
    walkInForm.period_id = props.selectedPeriod?.id ?? '';
    walkInForm.variant_key = props.periodVariants[0]?.key ?? '';
    walkInForm.registration_mode =
        props.periodVariants[0]?.animal_type === 'sapi' ? 'patungan' : 'whole';
    walkInForm.same_address = true;
    walkInForm.items = [makeEmptyParticipant()];
    walkInForm.payment_plan = 'on_site';
    walkInForm.payment_method = 'on_site';
    walkInForm.auto_verify = true;
    walkInForm.allocation_mode = 'auto';
    if (walkInProofInput.value) walkInProofInput.value.value = '';
    showWalkInModal.value = true;
};

const closeWalkInModal = () => {
    showWalkInModal.value = false;
    walkInForm.clearErrors();
};

const addWalkInParticipant = () => {
    if (walkInForm.items.length >= walkInMaxItems.value) return;
    walkInForm.items.push(makeEmptyParticipant());
};

const removeWalkInParticipant = (index: number) => {
    if (walkInForm.items.length <= 1) return;
    walkInForm.items.splice(index, 1);
};

const onWalkInProofChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    walkInForm.payment_proof = input.files?.[0] ?? null;
};

const submitWalkIn = () => {
    walkInForm
        .transform((data) => ({
            ...data,
            period_id: Number(data.period_id),
            target_animal_id:
                data.auto_verify && data.allocation_mode === 'existing' && data.target_animal_id
                    ? Number(data.target_animal_id)
                    : null,
            declared_payment_amount:
                data.declared_payment_amount === '' ? null : Number(data.declared_payment_amount),
            payment_status: data.auto_verify && data.payment_status ? data.payment_status : null,
            animal_label: data.auto_verify && data.allocation_mode === 'new' ? data.animal_label || null : null,
            slaughter_date: data.auto_verify && data.allocation_mode === 'new' ? data.slaughter_date || null : null,
            items: data.items.map((item) => ({
                participant_name: item.participant_name,
                on_behalf_of: item.on_behalf_of || null,
                address: data.same_address ? null : item.address,
                share_count: isWalkInSapi.value && data.registration_mode === 'patungan' ? Number(item.share_count) || 1 : 1,
                show_on_board: Boolean(item.show_on_board),
                hide_address_on_board: Boolean(item.hide_address_on_board),
            })),
        }))
        .post('/qurban/pengajuan', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => closeWalkInModal(),
        });
};
</script>

<template>
    <StaffLayout>
        <Head title="Antrean Pengajuan Qurban" />

        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <Link
                        :href="selectedPeriod ? `/qurban?period_id=${selectedPeriod.id}` : '/qurban'"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#57534E] hover:text-[#065F46]"
                    >
                        <ArrowLeft class="h-3.5 w-3.5" />
                        Kembali ke Data Hewan Qurban
                    </Link>
                    <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-[#1C1917]">
                        Antrean Pengajuan Qurban
                    </h1>
                    <p class="mt-1 text-sm text-[#57534E]">
                        Verifikasi pendaftaran mandiri jamaah, pratinjau bukti transfer privat, alokasi slot sapi pintar, dan input walk-in panitia.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <select
                        v-if="periods.length > 0"
                        v-model="selectedPeriodId"
                        class="min-h-10 rounded-xl border border-[#E7E5E4] bg-white px-3 text-sm font-medium text-[#1C1917] outline-none focus:border-[#065F46]"
                        @change="applyFilters({ period_id: selectedPeriodId })"
                    >
                        <option v-for="period in periods" :key="period.id" :value="String(period.id)">
                            {{ period.name }}{{ period.is_active ? ' (Aktif)' : '' }}
                        </option>
                    </select>

                    <button
                        v-if="canManage && selectedPeriod && periodVariants.length > 0"
                        type="button"
                        class="btn-emerald inline-flex min-h-10 items-center gap-2 rounded-xl px-4 text-sm font-bold shadow-sm transition"
                        @click="openWalkInModal"
                    >
                        <Plus class="h-4 w-4" />
                        Input Walk-In
                    </button>
                </div>
            </div>

            <!-- Banner Sapi Patungan Kurang Slot -->
            <section
                v-if="incompleteCows.count > 0"
                class="flex flex-col gap-3 rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] p-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex items-start gap-3">
                    <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0 text-[#B45309]" />
                    <div class="text-sm text-[#1C1917]">
                        <p class="font-bold text-[#B45309]">
                            {{ incompleteCows.count }} sapi patungan masih memiliki {{ incompleteCows.total_remaining_slots }} slot kosong
                        </p>
                        <p class="mt-0.5 text-xs text-[#57534E]">
                            Tawarkan sisa slot kepada jamaah atau peserta kambing sebelum penutupan penyembelihan.
                        </p>
                    </div>
                </div>
                <button
                    v-if="incompleteCows.wa_offer_message"
                    type="button"
                    class="inline-flex min-h-9 shrink-0 items-center justify-center gap-1.5 rounded-xl border border-[#FDE68A] bg-white px-3.5 text-xs font-bold text-[#B45309] transition hover:bg-[#FEF3C7]"
                    @click="copyWaOffer"
                >
                    <Check v-if="copiedOffer" class="h-3.5 w-3.5 text-[#059669]" />
                    <Copy v-else class="h-3.5 w-3.5" />
                    {{ copiedOffer ? 'Pesan WA Tersalin' : 'Salin Pesan WA Penawaran' }}
                </button>
            </section>

            <!-- Belum Ada Periode -->
            <section
                v-if="!selectedPeriod"
                class="rounded-2xl border border-[#E7E5E4] bg-white p-8 text-center"
            >
                <p class="text-sm font-semibold text-[#1C1917]">Belum ada periode Idul Adha.</p>
                <p class="mt-1 text-xs text-[#57534E]">Buat dan aktifkan periode Idul Adha di menu Periode terlebih dahulu.</p>
            </section>

            <template v-else>
                <!-- Tabs & Pencarian -->
                <div class="flex flex-col gap-3 rounded-2xl border border-[#E7E5E4] bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="tab in statusTabs"
                            :key="tab.value"
                            type="button"
                            class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border px-3 text-xs font-bold transition"
                            :class="
                                activeStatus === tab.value
                                    ? 'border-[#065F46] bg-[#ECFDF5] text-[#065F46]'
                                    : 'border-[#E7E5E4] bg-[#FAFAF9] text-[#57534E] hover:bg-[#F5F5F4]'
                            "
                            @click="applyFilters({ status: tab.value })"
                        >
                            {{ tab.label }}
                            <span
                                class="rounded-full px-1.5 py-0.5 text-[10px] tabular-nums"
                                :class="activeStatus === tab.value ? 'bg-[#065F46] text-white' : 'bg-[#E7E5E4] text-[#57534E]'"
                            >
                                {{ tab.count }}
                            </span>
                        </button>
                    </div>

                    <form class="flex w-full gap-2 sm:w-auto" @submit.prevent="applyFilters()">
                        <div class="relative flex-1 sm:w-64">
                            <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-[#78716C]" />
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Cari kode, nama, atau no. WA..."
                                class="min-h-9 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] pr-3 pl-9 text-xs outline-none focus:border-[#065F46]"
                            />
                        </div>
                        <button
                            type="submit"
                            class="min-h-9 rounded-xl border border-[#E7E5E4] bg-white px-3 text-xs font-semibold text-[#1C1917] hover:bg-[#F5F5F4]"
                        >
                            Cari
                        </button>
                    </form>
                </div>

                <!-- Error Global Verify/Reject -->
                <div
                    v-if="verifyErrors.verify || rejectErrors.reject"
                    class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm font-medium text-[#B91C1C]"
                >
                    {{ verifyErrors.verify || rejectErrors.reject }}
                </div>

                <!-- List Pengajuan -->
                <div v-if="submissions.data.length === 0" class="rounded-2xl border border-[#E7E5E4] bg-white p-10 text-center">
                    <Clock class="mx-auto mb-2.5 h-8 w-8 text-[#78716C]" />
                    <p class="text-sm font-bold text-[#1C1917]">Tidak ada pengajuan pada filter ini.</p>
                    <p class="mt-1 text-xs text-[#57534E]">Ubah tab status atau kata kunci pencarian.</p>
                </div>

                <div v-else class="space-y-4">
                    <article
                        v-for="sub in submissions.data"
                        :key="sub.id"
                        class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white shadow-sm"
                    >
                        <div class="space-y-4 p-5">
                            <!-- Baris Header Kartu -->
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <StatusBadge :value="sub.status" :label="sub.status_label" />
                                        <span class="rounded-full border border-[#E7E5E4] bg-[#FAFAF9] px-2.5 py-0.5 text-[11px] font-semibold text-[#57534E]">
                                            {{ sub.source_label }}
                                        </span>
                                        <span class="rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-0.5 text-[11px] font-bold text-[#065F46]">
                                            {{ sub.variant_name }} · {{ sub.registration_mode === 'whole' ? '1 Ekor Utuh' : `Patungan (${sub.share_count} slot)` }}
                                        </span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 pt-1">
                                        <p class="text-base font-extrabold tracking-wide text-[#1C1917] tabular-nums">
                                            {{ sub.receipt_code || sub.reference_code }}
                                        </p>
                                        <span v-if="sub.receipt_code" class="text-xs text-[#78716C] tabular-nums">
                                            Ref: {{ sub.reference_code }}
                                        </span>
                                        <span class="text-xs text-[#78716C] tabular-nums">
                                            {{ formatDateTime(sub.created_at) }}
                                        </span>
                                    </div>
                                </div>

                                <div class="text-right">
                                    <p class="text-[11px] font-semibold text-[#78716C] uppercase">Estimasi Total</p>
                                    <p class="text-lg font-extrabold text-[#1C1917] tabular-nums">
                                        {{ formatRupiah(sub.estimated_total_amount) }}
                                    </p>
                                    <p class="text-xs font-semibold text-[#065F46]">
                                        {{ paymentPlanLabel(sub.payment_plan) }}
                                        <span v-if="sub.declared_payment_amount !== null && sub.declared_payment_amount > 0" class="tabular-nums">
                                            · {{ formatRupiah(sub.declared_payment_amount) }}
                                        </span>
                                    </p>
                                </div>
                            </div>

                            <!-- Penanggung Jawab & Pembayaran -->
                            <dl class="grid gap-3 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5 text-xs sm:grid-cols-3">
                                <div>
                                    <dt class="font-medium text-[#78716C]">Penanggung Jawab</dt>
                                    <dd class="mt-0.5 font-bold text-[#1C1917]">{{ sub.contact_name }}</dd>
                                    <dd class="mt-0.5 flex items-center gap-2 text-[#57534E] tabular-nums">
                                        <span>{{ sub.contact_phone }}</span>
                                        <a
                                            v-if="waDirectUrl(sub)"
                                            :href="waDirectUrl(sub)!"
                                            target="_blank"
                                            rel="noopener"
                                            class="inline-flex items-center gap-0.5 font-bold text-[#065F46] hover:underline"
                                        >
                                            <MessageCircle class="h-3 w-3" />
                                            WA
                                        </a>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="font-medium text-[#78716C]">
                                        Alamat Utama
                                        <span class="ml-1 rounded bg-[#E7E5E4] px-1.5 py-0.5 text-[10px] font-semibold text-[#57534E]">
                                            {{ sub.same_address ? 'Sama semua' : 'Berbeda per nama' }}
                                        </span>
                                    </dt>
                                    <dd class="mt-0.5 text-[#1C1917]">{{ sub.primary_address }}</dd>
                                </div>
                                <div>
                                    <dt class="font-medium text-[#78716C]">Metode &amp; Bukti Bayar</dt>
                                    <dd class="mt-0.5 font-semibold text-[#1C1917]">{{ paymentMethodLabel(sub.payment_method) }}</dd>
                                    <dd class="mt-1">
                                        <button
                                            v-if="sub.has_payment_proof && sub.payment_proof_url"
                                            type="button"
                                            class="inline-flex items-center gap-1 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-1 text-[11px] font-bold text-[#065F46] hover:bg-[#D1FAE5]"
                                            @click="previewSubmission = sub"
                                        >
                                            <FileText class="h-3.5 w-3.5" />
                                            Lihat Bukti Bayar
                                        </button>
                                        <span v-else class="text-[#78716C]">Belum ada unggahan bukti</span>
                                    </dd>
                                </div>
                            </dl>

                            <!-- Daftar Shohibul Qurban -->
                            <div>
                                <p class="mb-2 flex items-center gap-1.5 text-xs font-bold tracking-wide text-[#57534E] uppercase">
                                    <Users class="h-3.5 w-3.5" />
                                    Daftar Shohibul Qurban ({{ sub.items.length }} nama)
                                </p>
                                <div class="grid gap-2 sm:grid-cols-2">
                                    <div
                                        v-for="(item, idx) in sub.items"
                                        :key="idx"
                                        class="rounded-xl border border-[#E7E5E4] bg-white px-3 py-2 text-xs"
                                    >
                                        <div class="flex items-start justify-between gap-2">
                                            <p class="font-bold text-[#1C1917]">
                                                {{ idx + 1 }}. {{ item.participant_name }}
                                            </p>
                                            <span
                                                v-if="sub.animal_type === 'sapi' && sub.registration_mode === 'patungan'"
                                                class="shrink-0 rounded-full bg-[#ECFDF5] px-2 py-0.5 text-[10px] font-bold text-[#065F46] tabular-nums"
                                            >
                                                {{ item.share_count || 1 }} slot
                                            </span>
                                        </div>
                                        <p v-if="item.on_behalf_of" class="mt-0.5 text-[#57534E]">
                                            a.n. {{ item.on_behalf_of }}
                                        </p>
                                        <p v-if="!sub.same_address && item.address" class="mt-0.5 text-[#78716C]">
                                            {{ item.address }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Catatan / Alasan Tolak / Hasil Alokasi -->
                            <p v-if="sub.notes" class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 py-2 text-xs text-[#57534E]">
                                <strong>Catatan:</strong> {{ sub.notes }}
                            </p>

                            <div
                                v-if="sub.status === 'rejected' && sub.reject_reason"
                                class="flex items-start gap-2 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3 py-2.5 text-xs text-[#B91C1C]"
                            >
                                <XCircle class="mt-0.5 h-4 w-4 shrink-0" />
                                <span><strong>Alasan Penolakan:</strong> {{ sub.reject_reason }}</span>
                            </div>

                            <div
                                v-if="sub.status === 'verified' && sub.target_animal"
                                class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3.5 py-2.5 text-xs text-[#065F46]"
                            >
                                <span class="flex items-center gap-1.5 font-semibold">
                                    <CheckCircle2 class="h-4 w-4" />
                                    Dialokasikan ke <strong>{{ sub.target_animal.animal_code }}</strong>
                                    <span v-if="sub.target_animal.label">({{ sub.target_animal.label }})</span>
                                    <span v-if="sub.verifier_name"> · oleh {{ sub.verifier_name }}</span>
                                </span>
                                <Link
                                    :href="`/qurban/${sub.target_animal.id}`"
                                    class="inline-flex items-center gap-1 font-bold underline"
                                >
                                    Buka Hewan
                                    <ExternalLink class="h-3 w-3" />
                                </Link>
                            </div>

                            <!-- Tombol Aksi -->
                            <div
                                v-if="canManage || isAdmin"
                                class="flex flex-wrap items-center justify-end gap-2 border-t border-[#E7E5E4] pt-3"
                            >
                                <button
                                    v-if="canManage && sub.status === 'pending'"
                                    type="button"
                                    class="btn-emerald inline-flex min-h-9 items-center gap-1.5 rounded-xl px-4 text-xs font-bold shadow-sm transition"
                                    @click="openVerifyModal(sub)"
                                >
                                    <CheckCircle2 class="h-3.5 w-3.5" />
                                    Verifikasi &amp; Alokasi
                                </button>
                                <button
                                    v-if="canManage && sub.status === 'pending'"
                                    type="button"
                                    class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-4 text-xs font-bold text-[#B91C1C] transition hover:bg-[#FEE2E2]"
                                    @click="openRejectModal(sub)"
                                >
                                    <XCircle class="h-3.5 w-3.5" />
                                    Tolak
                                </button>
                                <button
                                    v-if="isAdmin"
                                    type="button"
                                    class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3 text-xs font-semibold text-[#57534E] transition hover:border-[#FECACA] hover:text-[#B91C1C]"
                                    @click="archiveSubmission(sub)"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                    Arsipkan
                                </button>
                            </div>
                        </div>
                    </article>

                    <!-- Pagination -->
                    <nav v-if="submissions.last_page > 1" class="flex flex-wrap items-center justify-center gap-1.5 pt-2">
                        <template v-for="(link, idx) in submissions.links" :key="idx">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-scroll
                                preserve-state
                                class="inline-flex min-h-9 items-center rounded-xl border px-3 text-xs font-semibold transition"
                                :class="
                                    link.active
                                        ? 'border-[#065F46] bg-[#065F46] text-white'
                                        : 'border-[#E7E5E4] bg-white text-[#57534E] hover:bg-[#F5F5F4]'
                                "
                            >
                                {{ cleanPageLabel(link.label) }}
                            </Link>
                            <span
                                v-else
                                class="inline-flex min-h-9 items-center rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-xs text-[#78716C] opacity-60"
                            >
                                {{ cleanPageLabel(link.label) }}
                            </span>
                        </template>
                    </nav>
                </div>
            </template>
        </div>

        <!-- Modal Pratinjau Bukti Pembayaran -->
        <div
            v-if="previewSubmission"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="previewSubmission = null"
        >
            <div class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-[#E7E5E4] px-5 py-3.5">
                    <div>
                        <p class="text-sm font-bold text-[#1C1917]">
                            Bukti Pembayaran — {{ previewSubmission.reference_code }}
                        </p>
                        <p class="text-xs text-[#57534E]">{{ previewSubmission.contact_name }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a
                            v-if="previewSubmission.payment_proof_url"
                            :href="previewSubmission.payment_proof_url"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex min-h-8 items-center gap-1 rounded-lg border border-[#E7E5E4] bg-[#FAFAF9] px-2.5 text-xs font-semibold text-[#065F46]"
                        >
                            <ExternalLink class="h-3.5 w-3.5" />
                            Tab Baru
                        </a>
                        <button
                            type="button"
                            class="rounded-lg p-1.5 text-[#57534E] hover:bg-[#F5F5F4]"
                            @click="previewSubmission = null"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>
                </div>
                <div class="flex-1 overflow-auto bg-[#FAFAF9] p-4">
                    <iframe
                        v-if="previewSubmission.payment_proof_url"
                        :src="previewSubmission.payment_proof_url"
                        class="h-[65vh] w-full rounded-xl border border-[#E7E5E4] bg-white"
                        title="Bukti pembayaran qurban"
                    />
                </div>
            </div>
        </div>

        <!-- Modal Verifikasi & Alokasi -->
        <div
            v-if="verifyTarget"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="closeVerifyModal"
        >
            <form
                class="w-full max-w-lg space-y-4 rounded-2xl border border-[#E7E5E4] bg-white p-5 shadow-xl"
                @submit.prevent="submitVerify"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-[#1C1917]">Verifikasi &amp; Alokasi Hewan</h2>
                        <p class="text-xs text-[#57534E]">
                            {{ verifyTarget.reference_code }} · {{ verifyTarget.contact_name }} ({{ verifyTarget.variant_name }}, {{ verifyTarget.share_count }} slot)
                        </p>
                    </div>
                    <button type="button" class="rounded-lg p-1 text-[#57534E] hover:bg-[#F5F5F4]" @click="closeVerifyModal">
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <div v-if="verifyErrors.verify" class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3 py-2 text-xs text-[#B91C1C]">
                    {{ verifyErrors.verify }}
                </div>

                <div class="space-y-3 text-sm">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#1C1917]">Mode Alokasi</label>
                        <select
                            v-model="verifyForm.allocation_mode"
                            class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                        >
                            <option value="auto">Otomatis (isi sapi kosong atau buat baru)</option>
                            <option
                                v-if="eligibleExistingCows.length > 0"
                                value="existing"
                            >
                                Masukkan ke sapi patungan yang sudah ada
                            </option>
                            <option value="new">Buat hewan baru</option>
                        </select>
                    </div>

                    <div v-if="verifyForm.allocation_mode === 'existing'">
                        <label class="mb-1 block text-xs font-bold text-[#1C1917]">Pilih Sapi Tujuan</label>
                        <select
                            v-model="verifyForm.target_animal_id"
                            required
                            class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                        >
                            <option value="">-- Pilih sapi dengan slot cukup --</option>
                            <option v-for="cow in eligibleExistingCows" :key="cow.id" :value="cow.id">
                                {{ cow.animal_code }} {{ cow.label ? `(${cow.label})` : '' }} — sisa {{ cow.remaining_slots }}/{{ cow.max_shares }} slot
                            </option>
                        </select>
                        <p v-if="verifyForm.errors.target_animal_id" class="mt-1 text-xs text-[#B91C1C]">
                            {{ verifyForm.errors.target_animal_id }}
                        </p>
                    </div>

                    <div v-if="verifyForm.allocation_mode === 'new'" class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">Label Hewan (opsional)</label>
                            <input
                                v-model="verifyForm.animal_label"
                                type="text"
                                maxlength="120"
                                placeholder="Mis. Sapi Blok B"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">Tanggal Sembelih (opsional)</label>
                            <input
                                v-model="verifyForm.slaughter_date"
                                type="date"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                            />
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">Status Pembayaran</label>
                            <select
                                v-model="verifyForm.payment_status"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                            >
                                <option value="">Ikuti rencana pengajuan</option>
                                <option v-for="st in paymentStatuses" :key="st.value" :value="st.value">
                                    {{ st.label }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">Nominal Diterima (Rp)</label>
                            <input
                                v-model="verifyForm.declared_payment_amount"
                                type="number"
                                min="0"
                                placeholder="0"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums"
                            />
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t border-[#E7E5E4] pt-3">
                    <button
                        type="button"
                        class="min-h-10 rounded-xl border border-[#E7E5E4] bg-white px-4 text-xs font-semibold text-[#57534E]"
                        @click="closeVerifyModal"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="btn-emerald inline-flex min-h-10 items-center gap-1.5 rounded-xl px-5 text-xs font-bold disabled:opacity-60"
                        :disabled="verifyForm.processing"
                    >
                        <CheckCircle2 class="h-4 w-4" />
                        {{ verifyForm.processing ? 'Memproses...' : 'Konfirmasi Verifikasi' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Modal Tolak Pengajuan -->
        <div
            v-if="rejectTarget"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="closeRejectModal"
        >
            <form
                class="w-full max-w-md space-y-4 rounded-2xl border border-[#E7E5E4] bg-white p-5 shadow-xl"
                @submit.prevent="submitReject"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-[#1C1917]">Tolak Pengajuan</h2>
                        <p class="text-xs text-[#57534E]">{{ rejectTarget.reference_code }} · {{ rejectTarget.contact_name }}</p>
                    </div>
                    <button type="button" class="rounded-lg p-1 text-[#57534E] hover:bg-[#F5F5F4]" @click="closeRejectModal">
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-bold text-[#1C1917]">
                        Alasan Penolakan <span class="text-[#DC2626]">*</span>
                    </label>
                    <textarea
                        v-model="rejectForm.reject_reason"
                        rows="3"
                        required
                        maxlength="500"
                        placeholder="Mis. Bukti transfer tidak terbaca atau nominal belum sesuai."
                        class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm outline-none focus:border-[#B91C1C]"
                    />
                    <p v-if="rejectErrors.reject_reason || rejectErrors.reject" class="mt-1 text-xs text-[#B91C1C]">
                        {{ rejectErrors.reject_reason || rejectErrors.reject }}
                    </p>
                </div>

                <div class="flex justify-end gap-2 border-t border-[#E7E5E4] pt-3">
                    <button
                        type="button"
                        class="min-h-10 rounded-xl border border-[#E7E5E4] bg-white px-4 text-xs font-semibold text-[#57534E]"
                        @click="closeRejectModal"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-[#B91C1C] px-5 text-xs font-bold text-white hover:bg-[#991B1B] disabled:opacity-60"
                        :disabled="rejectForm.processing"
                    >
                        <XCircle class="h-4 w-4" />
                        {{ rejectForm.processing ? 'Menyimpan...' : 'Tolak Pengajuan' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Modal Input Walk-In Panitia -->
        <div
            v-if="showWalkInModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="closeWalkInModal"
        >
            <form
                class="flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white shadow-xl"
                @submit.prevent="submitWalkIn"
            >
                <div class="flex items-center justify-between border-b border-[#E7E5E4] px-5 py-4">
                    <div>
                        <h2 class="text-base font-extrabold text-[#1C1917]">Input Pendaftaran Qurban (Walk-In)</h2>
                        <p class="text-xs text-[#57534E]">Periode: {{ selectedPeriod?.name }}</p>
                    </div>
                    <button type="button" class="rounded-lg p-1.5 text-[#57534E] hover:bg-[#F5F5F4]" @click="closeWalkInModal">
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <div class="flex-1 space-y-5 overflow-y-auto p-5 text-sm">
                    <div v-if="walkInErrors.form" class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3 py-2 text-xs text-[#B91C1C]">
                        {{ walkInErrors.form }}
                    </div>

                    <!-- Varian & Mode -->
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">Varian Hewan *</label>
                            <select
                                v-model="walkInForm.variant_key"
                                required
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                            >
                                <option v-for="v in periodVariants" :key="v.key" :value="v.key">
                                    {{ v.name }} ({{ v.whole_price ? formatRupiah(v.whole_price) : 'Harga belum diset' }})
                                </option>
                            </select>
                            <p v-if="walkInForm.errors.variant_key" class="mt-1 text-xs text-[#B91C1C]">
                                {{ walkInForm.errors.variant_key }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">Jenis Pendaftaran *</label>
                            <select
                                v-model="walkInForm.registration_mode"
                                :disabled="!isWalkInSapi"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm disabled:opacity-60"
                            >
                                <option v-if="isWalkInSapi" value="patungan">Patungan (per slot/bagian)</option>
                                <option value="whole">1 Ekor Utuh</option>
                            </select>
                        </div>
                    </div>

                    <!-- Kontak Penanggung Jawab -->
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">Nama Penanggung Jawab *</label>
                            <input
                                v-model="walkInForm.contact_name"
                                type="text"
                                required
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                            />
                            <p v-if="walkInForm.errors.contact_name" class="mt-1 text-xs text-[#B91C1C]">
                                {{ walkInForm.errors.contact_name }}
                            </p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">No. WhatsApp *</label>
                            <input
                                v-model="walkInForm.contact_phone"
                                type="tel"
                                required
                                placeholder="0812xxxxxxxx"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums"
                            />
                            <p v-if="walkInForm.errors.contact_phone" class="mt-1 text-xs text-[#B91C1C]">
                                {{ walkInForm.errors.contact_phone }}
                            </p>
                        </div>
                    </div>

                    <!-- Alamat -->
                    <div class="space-y-2">
                        <label class="mb-1 block text-xs font-bold text-[#1C1917]">Alamat Utama *</label>
                        <textarea
                            v-model="walkInForm.primary_address"
                            rows="2"
                            required
                            class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm"
                        />
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-[#57534E]">
                            <input v-model="walkInForm.same_address" type="checkbox" class="rounded border-[#E7E5E4]" />
                            Alamat sama untuk seluruh nama shohibul qurban
                        </label>
                    </div>

                    <!-- Daftar Peserta -->
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-bold text-[#1C1917] uppercase">
                                Nama Shohibul Qurban ({{ walkInForm.items.length }}/{{ walkInMaxItems }})
                            </p>
                            <button
                                v-if="walkInForm.items.length < walkInMaxItems"
                                type="button"
                                class="inline-flex items-center gap-1 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-1 text-xs font-bold text-[#065F46]"
                                @click="addWalkInParticipant"
                            >
                                <Plus class="h-3.5 w-3.5" />
                                Tambah Nama
                            </button>
                        </div>

                        <div
                            v-for="(item, idx) in walkInForm.items"
                            :key="idx"
                            class="space-y-2.5 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3"
                        >
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-[#57534E]">Peserta #{{ idx + 1 }}</span>
                                <button
                                    v-if="walkInForm.items.length > 1"
                                    type="button"
                                    class="text-xs font-semibold text-[#B91C1C] hover:underline"
                                    @click="removeWalkInParticipant(idx)"
                                >
                                    Hapus
                                </button>
                            </div>
                            <div class="grid gap-2.5 sm:grid-cols-2">
                                <input
                                    v-model="item.participant_name"
                                    type="text"
                                    required
                                    placeholder="Nama lengkap *"
                                    class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-white px-3 text-xs"
                                />
                                <input
                                    v-model="item.on_behalf_of"
                                    type="text"
                                    placeholder="Atas nama (opsional)"
                                    class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-white px-3 text-xs"
                                />
                            </div>
                            <div v-if="isWalkInSapi && walkInForm.registration_mode === 'patungan'" class="flex items-center gap-2 text-xs">
                                <span class="text-[#57534E]">Jumlah slot:</span>
                                <input
                                    v-model.number="item.share_count"
                                    type="number"
                                    min="1"
                                    max="7"
                                    class="min-h-8 w-20 rounded-lg border border-[#E7E5E4] bg-white px-2 text-xs tabular-nums"
                                />
                            </div>
                            <input
                                v-if="!walkInForm.same_address"
                                v-model="item.address"
                                type="text"
                                required
                                placeholder="Alamat peserta ini *"
                                class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-white px-3 text-xs"
                            />
                            <div class="flex flex-wrap gap-4 text-[11px] text-[#57534E]">
                                <label class="inline-flex items-center gap-1.5">
                                    <input v-model="item.show_on_board" type="checkbox" class="rounded border-[#E7E5E4]" />
                                    Tampilkan nama di papan publik
                                </label>
                                <label class="inline-flex items-center gap-1.5">
                                    <input v-model="item.hide_address_on_board" type="checkbox" class="rounded border-[#E7E5E4]" />
                                    Sembunyikan alamat di publik
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Pembayaran -->
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">Skema Bayar *</label>
                            <select
                                v-model="walkInForm.payment_plan"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-xs"
                            >
                                <option value="on_site">Bayar di Tempat</option>
                                <option value="dp">Uang Muka (DP)</option>
                                <option value="full">Lunas</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">Metode</label>
                            <select
                                v-model="walkInForm.payment_method"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-xs"
                            >
                                <option value="on_site">Tunai di Masjid</option>
                                <option value="transfer">Transfer / QRIS</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">Nominal Dibayar (Rp)</label>
                            <input
                                v-model="walkInForm.declared_payment_amount"
                                type="number"
                                min="0"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-xs tabular-nums"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 flex items-center gap-1.5 text-xs font-bold text-[#1C1917]">
                            <Upload class="h-3.5 w-3.5" />
                            Bukti Pembayaran (opsional, maks. 4 MB)
                        </label>
                        <input
                            ref="walkInProofInput"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp,.pdf"
                            class="block w-full text-xs text-[#57534E] file:mr-3 file:rounded-lg file:border-0 file:bg-[#ECFDF5] file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-[#065F46]"
                            @change="onWalkInProofChange"
                        />
                        <p v-if="walkInForm.errors.payment_proof" class="mt-1 text-xs text-[#B91C1C]">
                            {{ walkInForm.errors.payment_proof }}
                        </p>
                    </div>

                    <!-- Auto Verifikasi Walk-In -->
                    <div class="space-y-3 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5]/60 p-3.5">
                        <label class="inline-flex items-center gap-2 text-xs font-bold text-[#065F46]">
                            <input v-model="walkInForm.auto_verify" type="checkbox" class="rounded border-[#A7F3D0]" />
                            Langsung verifikasi &amp; alokasikan ke hewan qurban
                        </label>

                        <div v-if="walkInForm.auto_verify" class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#1C1917]">Mode Alokasi</label>
                                <select
                                    v-model="walkInForm.allocation_mode"
                                    class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-white px-3 text-xs"
                                >
                                    <option value="auto">Otomatis</option>
                                    <option v-if="eligibleWalkInCows.length > 0" value="existing">Pilih sapi yang ada</option>
                                    <option value="new">Buat hewan baru</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-[#1C1917]">Status Bayar</label>
                                <select
                                    v-model="walkInForm.payment_status"
                                    class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-white px-3 text-xs"
                                >
                                    <option value="">Otomatis</option>
                                    <option v-for="st in paymentStatuses" :key="st.value" :value="st.value">
                                        {{ st.label }}
                                    </option>
                                </select>
                            </div>
                            <div v-if="walkInForm.allocation_mode === 'existing'" class="sm:col-span-2">
                                <select
                                    v-model="walkInForm.target_animal_id"
                                    required
                                    class="min-h-9 w-full rounded-lg border border-[#E7E5E4] bg-white px-3 text-xs"
                                >
                                    <option value="">-- Pilih sapi --</option>
                                    <option v-for="cow in eligibleWalkInCows" :key="cow.id" :value="cow.id">
                                        {{ cow.animal_code }} {{ cow.label ? `(${cow.label})` : '' }} — sisa {{ cow.remaining_slots }} slot
                                    </option>
                                </select>
                            </div>
                            <template v-if="walkInForm.allocation_mode === 'new'">
                                <input
                                    v-model="walkInForm.animal_label"
                                    type="text"
                                    placeholder="Label hewan (opsional)"
                                    class="min-h-9 rounded-lg border border-[#E7E5E4] bg-white px-3 text-xs"
                                />
                                <input
                                    v-model="walkInForm.slaughter_date"
                                    type="date"
                                    class="min-h-9 rounded-lg border border-[#E7E5E4] bg-white px-3 text-xs"
                                />
                            </template>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#1C1917]">Catatan (opsional)</label>
                        <textarea
                            v-model="walkInForm.notes"
                            rows="2"
                            maxlength="1000"
                            class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-2.5 text-xs"
                        />
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#E7E5E4] bg-[#FAFAF9] px-5 py-3.5">
                    <div class="text-xs">
                        <span class="text-[#57534E]">Estimasi total: </span>
                        <strong class="text-sm font-extrabold text-[#065F46] tabular-nums">
                            {{ formatRupiah(walkInEstimatedTotal) }}
                        </strong>
                    </div>
                    <div class="flex gap-2">
                        <button
                            type="button"
                            class="min-h-10 rounded-xl border border-[#E7E5E4] bg-white px-4 text-xs font-semibold text-[#57534E]"
                            @click="closeWalkInModal"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="btn-emerald inline-flex min-h-10 items-center gap-1.5 rounded-xl px-5 text-xs font-bold disabled:opacity-60"
                            :disabled="walkInForm.processing"
                        >
                            <Check class="h-4 w-4" />
                            {{ walkInForm.processing ? 'Menyimpan...' : 'Simpan Pengajuan' }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </StaffLayout>
</template>