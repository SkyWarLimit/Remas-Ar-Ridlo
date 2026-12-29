<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    CheckCircle2,
    Clock,
    Edit3,
    MessageCircle,
    Plus,
    RotateCcw,
    Trash2,
    X,
    XCircle,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { formatDate, formatShortDate } from '@/lib/format';

interface TakjilDonation {
    id: number;
    period_id: number;
    ramadan_day: number;
    donation_date: string | null;
    donor_name: string;
    phone: string | null;
    portion_count: number | null;
    menu_note: string | null;
    source: string;
    status: string;
    reject_reason: string | null;
    verified_at: string | null;
    created_at: string;
    deleted_at: string | null;
    creator?: { id: number; name: string } | null;
    verifier?: { id: number; name: string } | null;
}

interface CalendarDay {
    ramadan_day: number;
    donation_date: string | null;
    donor_count: number;
    verified_count: number;
    pending_count: number;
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

const props = defineProps<{
    donations: Paginated<TakjilDonation>;
    calendar: {
        period: { id: number; name: string };
        days: CalendarDay[];
    } | null;
    pendingCount: number;
    periods: Array<{ id: number; name: string; is_active: boolean; start_date: string | null }>;
    activePeriod: { id: number; name: string; is_active: boolean; start_date: string | null } | null;
    filters: {
        period_id: number | null;
        status: string;
        ramadan_day: number | null;
        trashed: string;
    };
    canCreate: boolean;
}>();

const page = usePage();
const user = computed(() => (page.props.auth as Record<string, any> | undefined)?.user ?? null);
const isAdmin = computed(() => user.value?.role === 'system_admin');
const isOperatorOrAdmin = computed(() => user.value?.role === 'operator' || user.value?.role === 'system_admin');

const filterPeriodId = ref<number | string>(props.filters.period_id ?? props.activePeriod?.id ?? '');
const filterStatus = ref<string>(props.filters.status ?? '');
const filterDay = ref<number | null>(props.filters.ramadan_day ?? null);
const filterTrashed = ref<string>(props.filters.trashed ?? '');

watch(
    () => props.filters,
    (next) => {
        filterPeriodId.value = next.period_id ?? props.activePeriod?.id ?? '';
        filterStatus.value = next.status ?? '';
        filterDay.value = next.ramadan_day ?? null;
        filterTrashed.value = next.trashed ?? '';
    },
);

const applyFilters = (overrides: Partial<{ period_id: number | string; status: string; ramadan_day: number | null; trashed: string }> = {}) => {
    const nextDay = overrides.ramadan_day !== undefined ? overrides.ramadan_day : filterDay.value;
    router.get(
        '/takjil',
        {
            period_id: overrides.period_id ?? (filterPeriodId.value || undefined),
            status: overrides.status !== undefined ? (overrides.status || undefined) : (filterStatus.value || undefined),
            ramadan_day: nextDay || undefined,
            trashed: isAdmin.value ? (overrides.trashed !== undefined ? (overrides.trashed || undefined) : (filterTrashed.value || undefined)) : undefined,
        },
        { preserveState: true, preserveScroll: true },
    );
};

const toggleDayFilter = (dayNum: number) => {
    const next = filterDay.value === dayNum ? null : dayNum;
    filterDay.value = next;
    applyFilters({ ramadan_day: next });
};

const dayCellClass = (day: CalendarDay): string => {
    const activeRing = filterDay.value === day.ramadan_day ? 'ring-2 ring-[#D97706] ring-offset-1' : '';
    if (day.donor_count >= 2) {
        return `bg-[#065F46] text-white border-[#065F46] ${activeRing}`;
    }
    if (day.donor_count === 1) {
        return `bg-[#ECFDF5] text-[#065F46] border-[#A7F3D0] ${activeRing}`;
    }
    return `bg-white border-dashed border-[#D6D3D1] text-[#1C1917] hover:border-[#065F46]/50 ${activeRing}`;
};

const waLink = (donation: TakjilDonation): string | null => {
    if (!donation.phone) return null;
    let digits = donation.phone.replace(/\D+/g, '');
    if (!digits) return null;
    if (digits.startsWith('0')) digits = '62' + digits.slice(1);
    else if (digits.startsWith('8')) digits = '62' + digits;
    const text = `Assalamu'alaikum ${donation.donor_name}, terkait donasi takjil hari ke-${donation.ramadan_day} Ramadan di Masjid Ar-Ridlo.`;
    return `https://wa.me/${digits}?text=${encodeURIComponent(text)}`;
};

// Create / Edit Modal
const formModalOpen = ref(false);
const editingId = ref<number | null>(null);

const donationForm = useForm({
    period_id: props.activePeriod?.id ?? 0,
    ramadan_day: 1,
    donation_date: '',
    donor_name: '',
    phone: '',
    portion_count: '' as number | string,
    menu_note: '',
});

const syncDateFromDay = () => {
    const match = props.calendar?.days.find((d) => d.ramadan_day === Number(donationForm.ramadan_day));
    if (match?.donation_date) {
        donationForm.donation_date = match.donation_date;
    }
};

const openCreateModal = () => {
    editingId.value = null;
    donationForm.clearErrors();
    donationForm.reset();
    donationForm.period_id = props.activePeriod?.id ?? 0;
    donationForm.ramadan_day = filterDay.value ?? 1;
    syncDateFromDay();
    formModalOpen.value = true;
};

const openEditModal = (donation: TakjilDonation) => {
    editingId.value = donation.id;
    donationForm.clearErrors();
    donationForm.period_id = donation.period_id;
    donationForm.ramadan_day = donation.ramadan_day;
    donationForm.donation_date = donation.donation_date ?? '';
    donationForm.donor_name = donation.donor_name;
    donationForm.phone = donation.phone ?? '';
    donationForm.portion_count = donation.portion_count ?? '';
    donationForm.menu_note = donation.menu_note ?? '';
    formModalOpen.value = true;
};

const submitForm = () => {
    const request = donationForm.transform((d) => ({
        period_id: d.period_id,
        ramadan_day: Number(d.ramadan_day),
        donation_date: d.donation_date || null,
        donor_name: d.donor_name,
        phone: d.phone.trim() || null,
        portion_count: d.portion_count === '' ? null : Number(d.portion_count),
        menu_note: d.menu_note.trim() || null,
    }));

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            formModalOpen.value = false;
        },
    };

    if (editingId.value) {
        request.put(`/takjil/${editingId.value}`, options);
    } else {
        request.post('/takjil', options);
    }
};

const formErrors = computed(() => donationForm.errors as Record<string, string>);

// Verify / Reject / Soft Delete / Restore
const verifyDonation = (donation: TakjilDonation) => {
    router.post(`/takjil/${donation.id}/verify`, {}, { preserveScroll: true });
};

const rejectTarget = ref<TakjilDonation | null>(null);
const rejectForm = useForm({ reject_reason: '' });

const openRejectModal = (donation: TakjilDonation) => {
    rejectForm.clearErrors();
    rejectForm.reject_reason = '';
    rejectTarget.value = donation;
};

const submitReject = () => {
    if (!rejectTarget.value) return;
    rejectForm.post(`/takjil/${rejectTarget.value.id}/reject`, {
        preserveScroll: true,
        onSuccess: () => {
            rejectTarget.value = null;
        },
    });
};

const deleteTarget = ref<TakjilDonation | null>(null);
const isDeleting = ref(false);

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    isDeleting.value = true;
    router.delete(`/takjil/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            deleteTarget.value = null;
        },
    });
};

const restoreDonation = (donation: TakjilDonation) => {
    router.post(`/takjil/${donation.id}/restore`, {}, { preserveScroll: true });
};

const onKeyDown = (e: KeyboardEvent) => {
    if (e.key === 'Escape') {
        formModalOpen.value = false;
        rejectTarget.value = null;
        deleteTarget.value = null;
    }
};

onMounted(() => window.addEventListener('keydown', onKeyDown));
onUnmounted(() => window.removeEventListener('keydown', onKeyDown));
</script>

<template>
    <StaffLayout title="Kelola Takjil">
        <Head title="Kelola Takjil — Remas Ar-Ridlo" />

        <div class="space-y-6">
            <!-- Header Controls -->
            <div class="flex flex-col justify-between gap-4 rounded-2xl border border-[#E7E5E4] bg-white p-4 sm:flex-row sm:items-center sm:p-5">
                <div class="flex flex-wrap items-center gap-3">
                    <select
                        v-model="filterPeriodId"
                        class="min-h-10 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm font-bold outline-none focus:border-[#065F46]"
                        @change="applyFilters({ period_id: filterPeriodId, ramadan_day: null })"
                    >
                        <option v-for="p in periods" :key="p.id" :value="p.id">
                            {{ p.name }}{{ p.is_active ? ' (Aktif)' : '' }}
                        </option>
                    </select>

                    <button
                        type="button"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border px-3 text-xs font-bold transition"
                        :class="
                            filterStatus === 'pending'
                                ? 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]'
                                : 'border-[#E7E5E4] bg-white text-[#57534E] hover:bg-[#F5F5F4]'
                        "
                        @click="
                            filterStatus = filterStatus === 'pending' ? '' : 'pending';
                            applyFilters({ status: filterStatus });
                        "
                    >
                        <Clock class="h-3.5 w-3.5" />
                        Menunggu ({{ pendingCount }})
                    </button>
                </div>

                <button
                    v-if="canCreate && activePeriod"
                    type="button"
                    class="btn-emerald inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl px-4 text-sm font-bold shadow-sm"
                    @click="openCreateModal"
                >
                    <Plus class="h-4 w-4" />
                    Tambah Donatur Manual
                </button>
            </div>

            <!-- Interactive Mini 30-Day Calendar -->
            <section v-if="calendar" class="space-y-3 rounded-2xl border border-[#E7E5E4] bg-white p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <CalendarDays class="h-4 w-4 text-[#065F46]" />
                        <h2 class="text-sm font-bold text-[#1C1917]">Mini Kalender 30 Hari</h2>
                        <span class="text-xs text-[#78716C]">(klik tanggal untuk memfilter)</span>
                    </div>
                    <button
                        v-if="filterDay"
                        type="button"
                        class="inline-flex items-center gap-1 rounded-full bg-[#FFFBEB] px-2.5 py-0.5 text-xs font-bold text-[#B45309] ring-1 ring-[#FDE68A]"
                        @click="toggleDayFilter(filterDay)"
                    >
                        Hari ke-{{ filterDay }}
                        <X class="h-3 w-3" />
                    </button>
                </div>

                <div class="grid grid-cols-5 gap-1.5 sm:grid-cols-6 md:grid-cols-10">
                    <button
                        v-for="day in calendar.days"
                        :key="day.ramadan_day"
                        type="button"
                        class="flex flex-col items-start justify-between rounded-xl border p-2 text-left transition"
                        :class="dayCellClass(day)"
                        @click="toggleDayFilter(day.ramadan_day)"
                    >
                        <div class="flex w-full items-center justify-between">
                            <span class="text-[11px] font-extrabold tabular-nums">H{{ day.ramadan_day }}</span>
                            <span
                                v-if="day.donor_count >= 2"
                                class="rounded-full bg-[#F59E0B] px-1 text-[9px] font-extrabold text-white tabular-nums"
                            >
                                {{ day.donor_count }}x
                            </span>
                            <span
                                v-else-if="day.pending_count > 0"
                                class="h-1.5 w-1.5 rounded-full bg-[#D97706]"
                            />
                        </div>
                        <span
                            class="mt-1 text-[9px] tabular-nums"
                            :class="day.donor_count >= 2 ? 'text-emerald-100' : 'text-[#78716C]'"
                        >
                            {{ day.donation_date ? formatShortDate(day.donation_date) : `D${day.ramadan_day}` }}
                        </span>
                    </button>
                </div>
            </section>

            <!-- Status / Trashed Filter Bar -->
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap gap-2">
                    <select
                        v-model="filterStatus"
                        class="min-h-10 rounded-xl border border-[#E7E5E4] bg-white px-3 text-xs font-semibold outline-none focus:border-[#065F46]"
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
                        class="min-h-10 rounded-xl border border-[#E7E5E4] bg-white px-3 text-xs font-semibold outline-none focus:border-[#065F46]"
                        @change="applyFilters({ trashed: filterTrashed })"
                    >
                        <option value="">Aktif Saja</option>
                        <option value="with">Termasuk Arsip</option>
                        <option value="only">Hanya Arsip</option>
                    </select>
                </div>

                <p class="text-xs font-medium text-[#57534E] tabular-nums">
                    Total {{ donations.total }} entri donatur
                </p>
            </div>

            <!-- List / Table of Donations -->
            <div class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white">
                <div v-if="donations.data.length === 0" class="px-6 py-12 text-center">
                    <CalendarDays class="mx-auto mb-2 h-8 w-8 text-[#A8A29E]" />
                    <p class="text-sm font-semibold text-[#57534E]">Belum ada donatur takjil pada filter ini.</p>
                </div>

                <!-- Desktop Table -->
                <div v-else class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-[#E7E5E4] bg-[#FAFAF9] text-xs font-bold text-[#57534E] uppercase">
                            <tr>
                                <th class="px-4 py-3">Hari / Tanggal</th>
                                <th class="px-4 py-3">Donatur &amp; Kontak</th>
                                <th class="px-4 py-3">Porsi &amp; Menu</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7E5E4]">
                            <tr
                                v-for="donation in donations.data"
                                :key="donation.id"
                                :class="donation.deleted_at ? 'bg-[#FEF2F2]/40 opacity-80' : 'hover:bg-[#FAFAF9]/70'"
                            >
                                <td class="px-4 py-3.5 align-top whitespace-nowrap tabular-nums">
                                    <p class="font-extrabold text-[#065F46]">Hari ke-{{ donation.ramadan_day }}</p>
                                    <p class="text-xs text-[#78716C]">
                                        {{ donation.donation_date ? formatDate(donation.donation_date) : '-' }}
                                    </p>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <p class="font-bold text-[#1C1917]">{{ donation.donor_name }}</p>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-[#57534E]">
                                        <span>{{ donation.source === 'manual' ? 'Manual' : 'Mandiri' }}</span>
                                        <span v-if="donation.phone" class="tabular-nums">• {{ donation.phone }}</span>
                                        <a
                                            v-if="waLink(donation)"
                                            :href="waLink(donation)!"
                                            target="_blank"
                                            rel="noopener"
                                            class="inline-flex items-center gap-0.5 font-semibold text-[#065F46] hover:underline"
                                        >
                                            <MessageCircle class="h-3 w-3" /> WA
                                        </a>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 align-top text-xs text-[#57534E]">
                                    <p v-if="donation.portion_count" class="font-bold text-[#1C1917] tabular-nums">
                                        {{ donation.portion_count }} porsi
                                    </p>
                                    <p>{{ donation.menu_note || 'Menu belum dicatat' }}</p>
                                    <p v-if="donation.status === 'rejected' && donation.reject_reason" class="mt-1 font-medium text-[#B91C1C]">
                                        Alasan: {{ donation.reject_reason }}
                                    </p>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <StatusBadge :value="donation.status" />
                                    <p v-if="donation.deleted_at" class="mt-1 text-[10px] font-bold text-[#B91C1C]">Diarsipkan</p>
                                </td>
                                <td class="px-4 py-3.5 text-right align-top">
                                    <div v-if="isOperatorOrAdmin" class="inline-flex items-center gap-1.5">
                                        <template v-if="!donation.deleted_at">
                                            <button
                                                v-if="donation.status === 'pending'"
                                                type="button"
                                                class="rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] p-1.5 text-[#065F46] hover:bg-[#D1FAE5]"
                                                title="Verifikasi"
                                                @click="verifyDonation(donation)"
                                            >
                                                <CheckCircle2 class="h-4 w-4" />
                                            </button>
                                            <button
                                                v-if="donation.status === 'pending'"
                                                type="button"
                                                class="rounded-lg border border-[#FECACA] bg-[#FEF2F2] p-1.5 text-[#B91C1C] hover:bg-[#FEE2E2]"
                                                title="Tolak"
                                                @click="openRejectModal(donation)"
                                            >
                                                <XCircle class="h-4 w-4" />
                                            </button>
                                            <button
                                                type="button"
                                                class="rounded-lg border border-[#E7E5E4] bg-white p-1.5 text-[#57534E] hover:text-[#1C1917]"
                                                title="Edit"
                                                @click="openEditModal(donation)"
                                            >
                                                <Edit3 class="h-4 w-4" />
                                            </button>
                                            <button
                                                type="button"
                                                class="rounded-lg border border-[#FECACA] bg-[#FEF2F2] p-1.5 text-[#B91C1C] hover:bg-[#FEE2E2]"
                                                title="Arsipkan"
                                                @click="deleteTarget = donation"
                                            >
                                                <Trash2 class="h-4 w-4" />
                                            </button>
                                        </template>
                                        <button
                                            v-else-if="isAdmin"
                                            type="button"
                                            class="inline-flex items-center gap-1 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-1.5 text-xs font-bold text-[#065F46]"
                                            @click="restoreDonation(donation)"
                                        >
                                            <RotateCcw class="h-3.5 w-3.5" />
                                            Pulihkan
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Stacked Cards -->
                <div v-if="donations.data.length > 0" class="divide-y divide-[#E7E5E4] md:hidden">
                    <div v-for="donation in donations.data" :key="donation.id" class="space-y-2.5 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-xs font-extrabold text-[#065F46] tabular-nums">
                                    Hari ke-{{ donation.ramadan_day }}
                                    <span v-if="donation.donation_date" class="font-normal text-[#78716C]">
                                        • {{ formatShortDate(donation.donation_date) }}
                                    </span>
                                </p>
                                <p class="font-bold text-[#1C1917]">{{ donation.donor_name }}</p>
                            </div>
                            <StatusBadge :value="donation.status" />
                        </div>
                        <p class="text-xs text-[#57534E]">
                            <span v-if="donation.portion_count" class="font-bold text-[#1C1917] tabular-nums">{{ donation.portion_count }} porsi • </span>
                            {{ donation.menu_note || 'Menu belum dicatat' }}
                        </p>
                        <div v-if="isOperatorOrAdmin" class="flex flex-wrap gap-2 pt-1">
                            <template v-if="!donation.deleted_at">
                                <button
                                    v-if="donation.status === 'pending'"
                                    type="button"
                                    class="btn-emerald flex-1 rounded-xl py-2 text-xs font-bold"
                                    @click="verifyDonation(donation)"
                                >
                                    Verifikasi
                                </button>
                                <button
                                    v-if="donation.status === 'pending'"
                                    type="button"
                                    class="flex-1 rounded-xl border border-[#FECACA] bg-[#FEF2F2] py-2 text-xs font-bold text-[#B91C1C]"
                                    @click="openRejectModal(donation)"
                                >
                                    Tolak
                                </button>
                                <button
                                    type="button"
                                    class="rounded-xl border border-[#E7E5E4] px-3 py-2 text-xs font-semibold"
                                    @click="openEditModal(donation)"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3 py-2 text-xs font-semibold text-[#B91C1C]"
                                    @click="deleteTarget = donation"
                                >
                                    Arsip
                                </button>
                            </template>
                            <button
                                v-else-if="isAdmin"
                                type="button"
                                class="flex-1 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] py-2 text-xs font-bold text-[#065F46]"
                                @click="restoreDonation(donation)"
                            >
                                Pulihkan
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <div
                v-if="donations.last_page > 1"
                class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E7E5E4] bg-white px-4 py-3 text-xs"
            >
                <p class="font-medium text-[#57534E] tabular-nums">
                    Menampilkan {{ donations.from ?? 0 }}–{{ donations.to ?? 0 }} dari {{ donations.total }} entri
                </p>
                <div class="flex items-center gap-2">
                    <Link
                        v-if="donations.prev_page_url"
                        :href="donations.prev_page_url"
                        preserve-scroll
                        class="rounded-xl border border-[#E7E5E4] px-3.5 py-2 font-semibold text-[#1C1917] hover:bg-[#F5F5F4]"
                    >
                        Sebelumnya
                    </Link>
                    <span class="px-2 font-bold text-[#065F46] tabular-nums">
                        {{ donations.current_page }} / {{ donations.last_page }}
                    </span>
                    <Link
                        v-if="donations.next_page_url"
                        :href="donations.next_page_url"
                        preserve-scroll
                        class="rounded-xl border border-[#E7E5E4] px-3.5 py-2 font-semibold text-[#1C1917] hover:bg-[#F5F5F4]"
                    >
                        Berikutnya
                    </Link>
                </div>
            </div>
        </div>

        <!-- Modal Tambah / Edit Donatur -->
        <div v-if="formModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="formModalOpen = false" />
            <div class="relative z-10 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-extrabold text-[#1C1917]">
                        {{ editingId ? 'Edit Donatur Takjil' : 'Tambah Donatur Takjil' }}
                    </h3>
                    <button type="button" class="rounded-lg p-1 hover:bg-[#F5F5F4]" @click="formModalOpen = false">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form class="space-y-4" @submit.prevent="submitForm">
                    <div
                        v-if="formErrors.form"
                        class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3 py-2 text-xs font-medium text-[#B91C1C]"
                    >
                        {{ formErrors.form }}
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-bold">Hari Ramadan (1–30) *</label>
                            <input
                                v-model="donationForm.ramadan_day"
                                type="number"
                                min="1"
                                max="30"
                                required
                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] px-3 text-sm tabular-nums outline-none focus:border-[#065F46]"
                                @change="syncDateFromDay"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold">Tanggal (opsional)</label>
                            <input
                                v-model="donationForm.donation_date"
                                type="date"
                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] px-3 text-sm outline-none focus:border-[#065F46]"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold">Nama Donatur / Keluarga *</label>
                        <input
                            v-model="donationForm.donor_name"
                            type="text"
                            required
                            class="min-h-11 w-full rounded-xl border border-[#E7E5E4] px-3.5 text-sm outline-none focus:border-[#065F46]"
                        />
                        <p v-if="donationForm.errors.donor_name" class="mt-1 text-xs text-[#DC2626]">
                            {{ donationForm.errors.donor_name }}
                        </p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-bold">No. WhatsApp</label>
                            <input
                                v-model="donationForm.phone"
                                type="tel"
                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] px-3 text-sm tabular-nums outline-none focus:border-[#065F46]"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold">Jumlah Porsi</label>
                            <input
                                v-model="donationForm.portion_count"
                                type="number"
                                min="1"
                                class="min-h-11 w-full rounded-xl border border-[#E7E5E4] px-3 text-sm tabular-nums outline-none focus:border-[#065F46]"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold">Catatan Menu</label>
                        <textarea
                            v-model="donationForm.menu_note"
                            rows="2"
                            placeholder="Contoh: Nasi kotak / kolak & kurma"
                            class="w-full rounded-xl border border-[#E7E5E4] px-3.5 py-2 text-sm outline-none focus:border-[#065F46]"
                        />
                    </div>

                    <div class="flex gap-2">
                        <button
                            type="button"
                            class="min-h-11 flex-1 rounded-xl border border-[#E7E5E4] text-sm font-semibold text-[#57534E]"
                            @click="formModalOpen = false"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="btn-emerald min-h-11 flex-1 rounded-xl text-sm font-bold disabled:opacity-60"
                            :disabled="donationForm.processing"
                        >
                            {{ donationForm.processing ? 'Menyimpan...' : 'Simpan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tolak -->
        <div v-if="rejectTarget" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="rejectTarget = null" />
            <div class="relative z-10 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-extrabold text-[#1C1917]">Tolak Donatur Takjil</h3>
                    <button type="button" class="rounded-lg p-1 hover:bg-[#F5F5F4]" @click="rejectTarget = null">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <form class="space-y-4" @submit.prevent="submitReject">
                    <div>
                        <label class="mb-1 block text-xs font-bold">Alasan Penolakan *</label>
                        <textarea
                            v-model="rejectForm.reject_reason"
                            rows="3"
                            required
                            minlength="3"
                            class="w-full rounded-xl border border-[#E7E5E4] px-3.5 py-2 text-sm outline-none focus:border-[#B91C1C]"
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
                            Tolak
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Arsipkan -->
        <div v-if="deleteTarget" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="deleteTarget = null" />
            <div class="relative z-10 w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-extrabold text-[#1C1917]">Arsipkan Entri Takjil?</h3>
                <p class="mt-2 text-sm text-[#57534E]">
                    Donasi atas nama <strong>{{ deleteTarget.donor_name }}</strong> (Hari ke-{{ deleteTarget.ramadan_day }}) akan diarsipkan.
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
                        Ya, Arsipkan
                    </button>
                </div>
            </div>
        </div>
    </StaffLayout>
</template>