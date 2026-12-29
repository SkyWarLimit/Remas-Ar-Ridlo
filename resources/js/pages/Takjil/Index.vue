<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    Archive,
    CalendarDays,
    Check,
    MapPin,
    Pencil,
    Phone,
    Plus,
    RotateCcw,
    Trash2,
    Truck,
    UserCheck,
    UtensilsCrossed,
    X,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import StatusBadge from '@/components/remas/StatusBadge.vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { formatDate, formatShortDate } from '@/lib/format';

interface PeriodItem {
    id: number;
    name: string;
    is_active: boolean;
    start_date: string | null;
}

interface CalendarDay {
    ramadan_day: number;
    donation_date: string | null;
    donor_count: number;
    verified_count: number;
    pending_count: number;
}

interface TakjilDonationRow {
    id: number;
    period_id: number;
    ramadan_day: number;
    donation_date: string | null;
    donor_name: string;
    phone: string | null;
    address: string | null;
    portion_count: number | null;
    menu_note: string | null;
    delivery_method: 'diantar_donatur' | 'diambil_panitia' | null;
    status: 'pending' | 'verified' | 'rejected';
    source: 'walk_in' | 'self_service';
    reject_reason: string | null;
    created_at: string;
    verified_at: string | null;
    deleted_at: string | null;
    creator: { id: number; name: string } | null;
    verifier: { id: number; name: string } | null;
}

interface Paginator<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: { url: string | null; label: string; active: boolean }[];
}

const props = defineProps<{
    donations: Paginator<TakjilDonationRow>;
    calendar: { period: { id: number; name: string }; days: CalendarDay[] } | null;
    pendingCount: number;
    periods: PeriodItem[];
    activePeriod: PeriodItem | null;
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
const isOperatorOrAdmin = computed(() => ['system_admin', 'operator'].includes(user.value?.role ?? ''));

const filterState = ref({
    period_id: props.filters.period_id ?? props.activePeriod?.id ?? '',
    status: props.filters.status ?? '',
    ramadan_day: props.filters.ramadan_day ? String(props.filters.ramadan_day) : '',
    trashed: props.filters.trashed ?? '',
});

const applyFilters = (overrides: Partial<typeof filterState.value> = {}) => {
    filterState.value = { ...filterState.value, ...overrides };
    const query: Record<string, any> = {};
    if (filterState.value.period_id) query.period_id = filterState.value.period_id;
    if (filterState.value.status) query.status = filterState.value.status;
    if (filterState.value.ramadan_day) query.ramadan_day = Number(filterState.value.ramadan_day);
    if (isAdmin.value && filterState.value.trashed) query.trashed = filterState.value.trashed;

    router.get('/takjil', query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const deliveryMethodLabel = (method: string | null) => {
    if (method === 'diantar_donatur') return 'Diantar Donatur';
    if (method === 'diambil_panitia') return 'Diambil Panitia';
    return 'Belum dipilih';
};

const paginationLabel = (label: string) => {
    if (label.toLowerCase().includes('previous')) return '‹ Sebelumnya';
    if (label.toLowerCase().includes('next')) return 'Berikutnya ›';
    return label.replace(/&laquo;|&raquo;/g, '').trim();
};

const dateForDay = (day: number): string => {
    const match = props.calendar?.days?.find((d) => d.ramadan_day === day);
    return match?.donation_date ?? '';
};

// --- Modal Create / Edit ---
const formModalOpen = ref(false);
const editingId = ref<number | null>(null);

const donationForm = useForm({
    period_id: props.activePeriod?.id ?? props.periods[0]?.id ?? 0,
    ramadan_day: 1,
    donation_date: dateForDay(1),
    donor_name: '',
    phone: '',
    address: '',
    portion_count: '' as number | string,
    menu_note: '',
    delivery_method: 'diantar_donatur' as 'diantar_donatur' | 'diambil_panitia',
});

const formErrors = computed(() => donationForm.errors as Record<string, string>);

const openCreateModal = (day = 1) => {
    editingId.value = null;
    donationForm.clearErrors();
    donationForm.period_id = props.activePeriod?.id ?? props.periods[0]?.id ?? 0;
    donationForm.ramadan_day = day;
    donationForm.donation_date = dateForDay(day);
    donationForm.donor_name = '';
    donationForm.phone = '';
    donationForm.address = '';
    donationForm.portion_count = '';
    donationForm.menu_note = '';
    donationForm.delivery_method = 'diantar_donatur';
    formModalOpen.value = true;
};

const openEditModal = (row: TakjilDonationRow) => {
    editingId.value = row.id;
    donationForm.clearErrors();
    donationForm.period_id = row.period_id;
    donationForm.ramadan_day = row.ramadan_day;
    donationForm.donation_date = row.donation_date ? row.donation_date.slice(0, 10) : dateForDay(row.ramadan_day);
    donationForm.donor_name = row.donor_name;
    donationForm.phone = row.phone ?? '';
    donationForm.address = row.address ?? '';
    donationForm.portion_count = row.portion_count ?? '';
    donationForm.menu_note = row.menu_note ?? '';
    donationForm.delivery_method = row.delivery_method ?? 'diantar_donatur';
    formModalOpen.value = true;
};

const onDayChange = () => {
    const suggested = dateForDay(Number(donationForm.ramadan_day));
    if (suggested) donationForm.donation_date = suggested;
};

const submitForm = () => {
    const request = donationForm.transform((d) => ({
        period_id: Number(d.period_id),
        ramadan_day: Number(d.ramadan_day),
        donation_date: d.donation_date || null,
        donor_name: d.donor_name.trim(),
        phone: d.phone.trim(),
        address: d.address.trim(),
        portion_count: d.portion_count === '' ? null : Number(d.portion_count),
        menu_note: d.menu_note.trim(),
        delivery_method: d.delivery_method,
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

// --- Verify / Reject / Archive / Restore ---
const verifyDonation = (row: TakjilDonationRow) => {
    if (!window.confirm(`Verifikasi donatur takjil ${row.donor_name} (Hari ke-${row.ramadan_day})?`)) return;
    router.post(`/takjil/${row.id}/verify`, {}, { preserveScroll: true });
};

const rejectTarget = ref<TakjilDonationRow | null>(null);
const rejectForm = useForm({ reject_reason: '' });

const openRejectModal = (row: TakjilDonationRow) => {
    rejectTarget.value = row;
    rejectForm.clearErrors();
    rejectForm.reject_reason = '';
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

const archiveDonation = (row: TakjilDonationRow) => {
    if (!window.confirm(`Arsipkan donasi takjil ${row.donor_name} (Hari ke-${row.ramadan_day})?`)) return;
    router.delete(`/takjil/${row.id}`, { preserveScroll: true });
};

const restoreDonation = (row: TakjilDonationRow) => {
    router.post(`/takjil/${row.id}/restore`, {}, { preserveScroll: true });
};

const handleKeyDown = (event: KeyboardEvent) => {
    if (event.key === 'Escape') {
        formModalOpen.value = false;
        rejectTarget.value = null;
    }
};

onMounted(() => window.addEventListener('keydown', handleKeyDown));
onBeforeUnmount(() => window.removeEventListener('keydown', handleKeyDown));
</script>

<template>
    <StaffLayout title="Kelola Donatur Takjil">
        <Head title="Kelola Takjil — Remas Ar-Ridlo" />

        <div class="space-y-5">
            <!-- Header -->
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                <div>
                    <h2 class="text-xl font-extrabold tracking-tight text-[#1C1917]">Kelola Donatur Takjil</h2>
                    <p class="mt-0.5 text-sm text-[#57534E]">
                        {{ activePeriod?.name ?? 'Pilih periode Ramadan' }} • Catatan menu, alamat, No. WA, dan metode serah terima hanya tampil di panel pengurus.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        v-if="pendingCount > 0"
                        class="rounded-full border border-[#FDE68A] bg-[#FFFBEB] px-3 py-1.5 text-xs font-extrabold text-[#B45309] tabular-nums"
                    >
                        {{ pendingCount }} Menunggu Verifikasi
                    </span>
                    <button
                        v-if="canCreate"
                        type="button"
                        class="btn-emerald inline-flex min-h-10 items-center gap-1.5 rounded-xl px-4 text-xs font-bold"
                        @click="openCreateModal(filterState.ramadan_day ? Number(filterState.ramadan_day) : 1)"
                    >
                        <Plus class="h-4 w-4" /> Tambah Donatur
                    </button>
                </div>
            </div>

            <!-- Ringkasan Slot 30 Hari -->
            <section v-if="calendar" class="rounded-2xl border border-[#E7E5E4] bg-white p-4">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <p class="inline-flex items-center gap-1.5 text-xs font-bold text-[#1C1917]">
                        <CalendarDays class="h-4 w-4 text-[#065F46]" />
                        Ringkasan Slot 30 Hari (klik untuk filter)
                    </p>
                    <button
                        v-if="filterState.ramadan_day"
                        type="button"
                        class="text-xs font-bold text-[#065F46] hover:underline"
                        @click="applyFilters({ ramadan_day: '' })"
                    >
                        Tampilkan semua hari
                    </button>
                </div>
                <div class="grid grid-cols-6 gap-1.5 sm:grid-cols-10 lg:grid-cols-15">
                    <button
                        v-for="day in calendar.days"
                        :key="day.ramadan_day"
                        type="button"
                        class="flex flex-col items-center rounded-lg border px-1 py-1.5 text-center transition"
                        :class="[
                            filterState.ramadan_day === String(day.ramadan_day)
                                ? 'ring-2 ring-[#D97706] ring-offset-1'
                                : '',
                            day.donor_count >= 2
                                ? 'border-[#065F46] bg-[#065F46] text-white'
                                : day.donor_count === 1
                                    ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]'
                                    : 'border-dashed border-[#E7E5E4] bg-[#FAFAF9] text-[#57534E]',
                        ]"
                        :title="day.donation_date ? `Hari ${day.ramadan_day} (${formatShortDate(day.donation_date)})` : `Hari ${day.ramadan_day}`"
                        @click="applyFilters({ ramadan_day: filterState.ramadan_day === String(day.ramadan_day) ? '' : String(day.ramadan_day) })"
                    >
                        <span class="text-[10px] font-extrabold tabular-nums">H{{ day.ramadan_day }}</span>
                        <span class="text-[9px] font-semibold tabular-nums">{{ day.donor_count }}</span>
                    </button>
                </div>
            </section>

            <!-- Filters -->
            <div class="grid gap-3 rounded-2xl border border-[#E7E5E4] bg-white p-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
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
                <div>
                    <label class="mb-1 block text-[11px] font-bold text-[#57534E]">Status</label>
                    <select
                        v-model="filterState.status"
                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                        @change="applyFilters()"
                    >
                        <option value="">Semua Status</option>
                        <option value="pending">Menunggu</option>
                        <option value="verified">Terverifikasi</option>
                        <option value="rejected">Ditolak</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-[11px] font-bold text-[#57534E]">Hari Ramadan</label>
                    <select
                        v-model="filterState.ramadan_day"
                        class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                        @change="applyFilters()"
                    >
                        <option value="">Semua Hari (1–30)</option>
                        <option v-for="d in 30" :key="d" :value="String(d)">Hari ke-{{ d }}</option>
                    </select>
                </div>
                <div v-if="isAdmin">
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
            </div>

            <!-- Table / Mobile List -->
            <div class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white">
                <div v-if="donations.data.length === 0" class="px-5 py-12 text-center">
                    <UtensilsCrossed class="mx-auto mb-2 h-8 w-8 text-[#78716C]" />
                    <p class="text-sm font-semibold text-[#57534E]">Belum ada donatur takjil sesuai filter.</p>
                </div>

                <!-- Desktop Table -->
                <div v-else class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-[#E7E5E4] bg-[#FAFAF9] text-xs font-bold text-[#57534E] uppercase">
                            <tr>
                                <th class="px-4 py-3">Hari</th>
                                <th class="px-4 py-3">Donatur &amp; Kontak</th>
                                <th class="px-4 py-3">Menu &amp; Porsi (Privat)</th>
                                <th class="px-4 py-3">Serah Terima</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7E5E4]">
                            <tr
                                v-for="row in donations.data"
                                :key="row.id"
                                :class="row.deleted_at ? 'opacity-60' : 'hover:bg-[#FAFAF9]'"
                            >
                                <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                    <p class="font-extrabold text-[#065F46] tabular-nums">Hari ke-{{ row.ramadan_day }}</p>
                                    <p v-if="row.donation_date" class="text-[11px] text-[#57534E] tabular-nums">
                                        {{ formatDate(row.donation_date) }}
                                    </p>
                                </td>
                                <td class="max-w-[260px] px-4 py-3.5 align-top">
                                    <p class="font-bold text-[#1C1917]">{{ row.donor_name }}</p>
                                    <p v-if="row.phone" class="mt-0.5 inline-flex items-center gap-1 text-xs text-[#57534E] tabular-nums">
                                        <Phone class="h-3 w-3 shrink-0" /> {{ row.phone }}
                                    </p>
                                    <p v-if="row.address" class="mt-0.5 flex items-start gap-1 text-xs leading-snug text-[#57534E]">
                                        <MapPin class="mt-0.5 h-3 w-3 shrink-0" />
                                        <span>{{ row.address }}</span>
                                    </p>
                                </td>
                                <td class="max-w-[260px] px-4 py-3.5 align-top">
                                    <p class="text-xs font-extrabold text-[#065F46] tabular-nums">
                                        {{ row.portion_count ?? 0 }} porsi
                                    </p>
                                    <p class="mt-0.5 text-xs text-[#1C1917]">
                                        {{ row.menu_note || '-' }}
                                    </p>
                                    <span class="mt-1 inline-block rounded-full bg-[#F5F5F4] px-2 py-0.5 text-[10px] font-bold text-[#57534E]">
                                        Menu khusus pengurus
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                                        :class="
                                            row.delivery_method === 'diambil_panitia'
                                                ? 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]'
                                                : 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]'
                                        "
                                    >
                                        <Truck v-if="row.delivery_method === 'diambil_panitia'" class="h-3 w-3" />
                                        <UserCheck v-else class="h-3 w-3" />
                                        {{ deliveryMethodLabel(row.delivery_method) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <StatusBadge :value="row.status" />
                                    <p class="mt-1 text-[10px] font-semibold text-[#78716C]">
                                        {{ row.source === 'self_service' ? 'Mandiri' : 'Input Panitia' }}
                                    </p>
                                    <p v-if="row.deleted_at" class="mt-0.5 inline-flex items-center gap-1 text-[10px] font-bold text-[#B91C1C]">
                                        <Archive class="h-3 w-3" /> Diarsipkan
                                    </p>
                                </td>
                                <td class="px-4 py-3.5 text-right align-top">
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        <button
                                            v-if="row.deleted_at && isAdmin"
                                            type="button"
                                            class="inline-flex items-center gap-1 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-1 text-xs font-bold text-[#065F46]"
                                            @click="restoreDonation(row)"
                                        >
                                            <RotateCcw class="h-3.5 w-3.5" /> Pulihkan
                                        </button>
                                        <template v-else-if="isOperatorOrAdmin">
                                            <button
                                                v-if="row.status === 'pending'"
                                                type="button"
                                                class="btn-emerald inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-bold"
                                                @click="verifyDonation(row)"
                                            >
                                                <Check class="h-3.5 w-3.5" /> Setujui
                                            </button>
                                            <button
                                                v-if="row.status === 'pending'"
                                                type="button"
                                                class="inline-flex items-center gap-1 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-2.5 py-1 text-xs font-bold text-[#B91C1C]"
                                                @click="openRejectModal(row)"
                                            >
                                                <X class="h-3.5 w-3.5" /> Tolak
                                            </button>
                                            <button
                                                type="button"
                                                class="inline-flex items-center rounded-lg border border-[#E7E5E4] bg-white p-1.5 text-[#1C1917]"
                                                title="Edit"
                                                @click="openEditModal(row)"
                                            >
                                                <Pencil class="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                class="inline-flex items-center rounded-lg border border-[#FECACA] bg-[#FEF2F2] p-1.5 text-[#B91C1C]"
                                                title="Arsipkan"
                                                @click="archiveDonation(row)"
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

                <!-- Mobile Cards -->
                <div v-if="donations.data.length > 0" class="divide-y divide-[#E7E5E4] md:hidden">
                    <div v-for="row in donations.data" :key="row.id" class="space-y-2 p-4" :class="row.deleted_at ? 'opacity-60' : ''">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-xs font-extrabold text-[#065F46] tabular-nums">Hari ke-{{ row.ramadan_day }}</p>
                                <p class="text-sm font-extrabold text-[#1C1917]">{{ row.donor_name }}</p>
                            </div>
                            <StatusBadge :value="row.status" />
                        </div>
                        <p v-if="row.phone" class="text-xs text-[#57534E] tabular-nums">WA: {{ row.phone }}</p>
                        <p v-if="row.address" class="text-xs text-[#57534E]">Alamat: {{ row.address }}</p>
                        <div class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-2.5 text-xs">
                            <p class="font-bold text-[#065F46] tabular-nums">{{ row.portion_count ?? 0 }} porsi • {{ deliveryMethodLabel(row.delivery_method) }}</p>
                            <p class="mt-0.5 text-[#1C1917]"><strong>Menu (privat):</strong> {{ row.menu_note || '-' }}</p>
                        </div>
                        <div v-if="isOperatorOrAdmin" class="flex flex-wrap gap-2 pt-1">
                            <button v-if="row.deleted_at && isAdmin" type="button" class="inline-flex items-center gap-1 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-1.5 text-xs font-bold text-[#065F46]" @click="restoreDonation(row)">
                                <RotateCcw class="h-3.5 w-3.5" /> Pulihkan
                            </button>
                            <template v-else>
                                <button v-if="row.status === 'pending'" type="button" class="btn-emerald inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-bold" @click="verifyDonation(row)">
                                    <Check class="h-3.5 w-3.5" /> Setujui
                                </button>
                                <button v-if="row.status === 'pending'" type="button" class="inline-flex items-center gap-1 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-3 py-1.5 text-xs font-bold text-[#B91C1C]" @click="openRejectModal(row)">
                                    <X class="h-3.5 w-3.5" /> Tolak
                                </button>
                                <button type="button" class="inline-flex items-center gap-1 rounded-lg border border-[#E7E5E4] bg-white px-3 py-1.5 text-xs font-semibold text-[#1C1917]" @click="openEditModal(row)">
                                    <Pencil class="h-3.5 w-3.5" /> Edit
                                </button>
                                <button type="button" class="inline-flex items-center gap-1 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-3 py-1.5 text-xs font-semibold text-[#B91C1C]" @click="archiveDonation(row)">
                                    <Trash2 class="h-3.5 w-3.5" /> Arsipkan
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Pagination -->
                <div
                    v-if="donations.last_page > 1"
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-[#E7E5E4] px-4 py-3 text-xs text-[#57534E]"
                >
                    <p class="tabular-nums">Menampilkan {{ donations.from ?? 0 }}–{{ donations.to ?? 0 }} dari {{ donations.total }} donatur</p>
                    <div class="flex flex-wrap gap-1">
                        <template v-for="(link, idx) in donations.links" :key="idx">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-scroll
                                class="rounded-lg border px-2.5 py-1 font-semibold"
                                :class="
                                    link.active
                                        ? 'border-[#065F46] bg-[#ECFDF5] text-[#065F46]'
                                        : 'border-[#E7E5E4] bg-white text-[#57534E]'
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
        </div>

        <!-- Modal Tambah / Edit Donatur Takjil -->
        <div v-if="formModalOpen" class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4">
            <div class="absolute inset-0 bg-black/45" @click="formModalOpen = false" />
            <div class="relative z-10 max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-t-3xl border border-[#E7E5E4] bg-white p-5 shadow-xl sm:rounded-2xl sm:p-6">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-base font-extrabold text-[#1C1917]">
                        {{ editingId ? 'Edit Donatur Takjil' : 'Tambah Donatur Takjil (Panitia)' }}
                    </h3>
                    <button type="button" class="rounded-lg p-1 text-[#57534E] hover:bg-[#F5F5F4]" @click="formModalOpen = false">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form class="space-y-3.5" @submit.prevent="submitForm">
                    <div v-if="formErrors.form" class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-3 text-xs font-bold text-[#B91C1C]">
                        {{ formErrors.form }}
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">Hari Ramadan (1–30) *</label>
                            <input
                                v-model.number="donationForm.ramadan_day"
                                type="number"
                                min="1"
                                max="30"
                                required
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums"
                                @change="onDayChange"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">Tanggal Masehi</label>
                            <input
                                v-model="donationForm.donation_date"
                                type="date"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#1C1917]">Nama Donatur / Keluarga *</label>
                        <input
                            v-model="donationForm.donor_name"
                            type="text"
                            required
                            class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                        />
                        <p v-if="formErrors.donor_name" class="mt-1 text-xs text-[#B91C1C]">{{ formErrors.donor_name }}</p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">No. WhatsApp *</label>
                            <input
                                v-model="donationForm.phone"
                                type="tel"
                                required
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums"
                            />
                            <p v-if="formErrors.phone" class="mt-1 text-xs text-[#B91C1C]">{{ formErrors.phone }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#1C1917]">Perkiraan Porsi *</label>
                            <input
                                v-model="donationForm.portion_count"
                                type="number"
                                min="1"
                                required
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums"
                            />
                            <p v-if="formErrors.portion_count" class="mt-1 text-xs text-[#B91C1C]">{{ formErrors.portion_count }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#1C1917]">Alamat Lengkap *</label>
                        <textarea
                            v-model="donationForm.address"
                            rows="2"
                            required
                            class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm"
                        />
                        <p v-if="formErrors.address" class="mt-1 text-xs text-[#B91C1C]">{{ formErrors.address }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#1C1917]">
                            Catatan Menu * <span class="font-normal text-[#78716C]">(khusus pengurus, tidak tampil di publik)</span>
                        </label>
                        <textarea
                            v-model="donationForm.menu_note"
                            rows="2"
                            required
                            class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm"
                        />
                        <p v-if="formErrors.menu_note" class="mt-1 text-xs text-[#B91C1C]">{{ formErrors.menu_note }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-[#1C1917]">Metode Pengantaran / Pengambilan *</label>
                        <div class="grid grid-cols-2 gap-2">
                            <label
                                class="flex cursor-pointer items-center gap-2 rounded-xl border p-3 text-xs font-bold"
                                :class="
                                    donationForm.delivery_method === 'diantar_donatur'
                                        ? 'border-[#065F46] bg-[#ECFDF5] text-[#065F46]'
                                        : 'border-[#E7E5E4] bg-[#FAFAF9] text-[#57534E]'
                                "
                            >
                                <input v-model="donationForm.delivery_method" type="radio" value="diantar_donatur" class="accent-[#065F46]" />
                                Diantar Donatur
                            </label>
                            <label
                                class="flex cursor-pointer items-center gap-2 rounded-xl border p-3 text-xs font-bold"
                                :class="
                                    donationForm.delivery_method === 'diambil_panitia'
                                        ? 'border-[#D97706] bg-[#FFFBEB] text-[#B45309]'
                                        : 'border-[#E7E5E4] bg-[#FAFAF9] text-[#57534E]'
                                "
                            >
                                <input v-model="donationForm.delivery_method" type="radio" value="diambil_panitia" class="accent-[#D97706]" />
                                Diambil Panitia
                            </label>
                        </div>
                        <p v-if="formErrors.delivery_method" class="mt-1 text-xs text-[#B91C1C]">{{ formErrors.delivery_method }}</p>
                    </div>

                    <div class="flex gap-2 pt-2">
                        <button type="button" class="min-h-10 flex-1 rounded-xl border border-[#E7E5E4] text-xs font-bold text-[#57534E]" @click="formModalOpen = false">Batal</button>
                        <button type="submit" :disabled="donationForm.processing" class="btn-emerald min-h-10 flex-1 rounded-xl text-xs font-bold disabled:opacity-60">
                            {{ donationForm.processing ? 'Menyimpan...' : editingId ? 'Simpan Perubahan' : 'Simpan Donatur' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tolak -->
        <div v-if="rejectTarget" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/45" @click="rejectTarget = null" />
            <div class="relative z-10 w-full max-w-md rounded-2xl border border-[#E7E5E4] bg-white p-5 shadow-xl">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-base font-extrabold text-[#B91C1C]">Tolak Pendaftaran Takjil</h3>
                    <button type="button" class="rounded-lg p-1 text-[#57534E]" @click="rejectTarget = null"><X class="h-5 w-5" /></button>
                </div>
                <form class="space-y-4" @submit.prevent="submitReject">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#1C1917]">Alasan Penolakan *</label>
                        <textarea v-model="rejectForm.reject_reason" rows="3" required class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm" />
                        <p v-if="rejectForm.errors.reject_reason" class="mt-1 text-xs text-[#B91C1C]">{{ rejectForm.errors.reject_reason }}</p>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" class="min-h-10 flex-1 rounded-xl border border-[#E7E5E4] text-xs font-bold text-[#57534E]" @click="rejectTarget = null">Batal</button>
                        <button type="submit" :disabled="rejectForm.processing" class="min-h-10 flex-1 rounded-xl border border-[#FECACA] bg-[#FEF2F2] text-xs font-bold text-[#B91C1C]">
                            Tolak
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </StaffLayout>
</template>