<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    ArrowRightLeft,
    Eye,
    EyeOff,
    MapPin,
    Pencil,
    Phone,
    Trash2,
    UserPlus,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import {
    formatDate,
    formatKg,
    formatRupiah,
    qurbanAnimalStatusClass,
    qurbanAnimalStatusLabel,
    qurbanAnimalTypeLabel,
    qurbanPaymentStatusClass,
    qurbanPaymentStatusLabel,
} from '@/lib/format';

interface ParticipantItem {
    id: number;
    qurban_animal_id: number;
    participant_name: string;
    on_behalf_of: string | null;
    phone: string;
    address: string;
    share_count: number;
    payment_amount: number | null;
    payment_status: string;
    show_on_board: boolean;
    hide_address_on_board: boolean;
    notes: string | null;
    creator: { id: number; name: string } | null;
}

interface AnimalDetail {
    id: number;
    period_id: number;
    animal_code: string;
    animal_type: string;
    variant_name?: string | null;
    max_shares: number;
    label: string | null;
    estimated_weight_kg: string | number | null;
    price_amount: number | null;
    slaughter_date: string | null;
    status: string;
    notes: string | null;
    period: { id: number; name: string; type: string; is_active: boolean } | null;
    creator: { id: number; name: string } | null;
    participants: ParticipantItem[];
}

interface CowMoveOption {
    id: number;
    animal_code: string;
    variant_name: string;
    label: string | null;
    max_shares: number;
    shares_used: number;
    remaining_slots: number;
}

interface OptionItem {
    value: string;
    label: string;
    max_shares?: number;
}

const props = defineProps<{
    animal: AnimalDetail;
    sharesUsed: number;
    sharesRemaining: number;
    availableCowsForMove?: CowMoveOption[];
    animalTypes: OptionItem[];
    animalStatuses: OptionItem[];
    paymentStatuses: OptionItem[];
    canUpdate: boolean;
    canDelete: boolean;
    canManageParticipants: boolean;
}>();

const progressPercent = computed(() => {
    if (props.animal.max_shares <= 0) return 0;
    return Math.min(100, Math.round((props.sharesUsed / props.animal.max_shares) * 100));
});

const isAnimalFinalized = computed(() =>
    ['cancelled', 'slaughtered', 'distributed'].includes(props.animal.status),
);

const cowMoveOptions = computed<CowMoveOption[]>(() => props.availableCowsForMove ?? []);

const canShowMoveButton = computed(
    () => props.canManageParticipants && !isAnimalFinalized.value && cowMoveOptions.value.length > 0,
);

const dateInputValue = (val: string | null | undefined): string => {
    if (!val) return '';
    return String(val).slice(0, 10);
};

// --- Edit Animal Modal ---
const showEditAnimalModal = ref(false);
const animalForm = useForm({
    animal_type: props.animal.animal_type,
    animal_code: props.animal.animal_code,
    label: props.animal.label ?? '',
    estimated_weight_kg: props.animal.estimated_weight_kg !== null ? String(props.animal.estimated_weight_kg) : '',
    price_amount: props.animal.price_amount !== null ? String(props.animal.price_amount) : '',
    slaughter_date: dateInputValue(props.animal.slaughter_date),
    status: props.animal.status,
    notes: props.animal.notes ?? '',
});

const animalFormError = computed(() => (animalForm.errors as Record<string, string | undefined>).form);

const openEditAnimal = () => {
    animalForm.clearErrors();
    animalForm.animal_type = props.animal.animal_type;
    animalForm.animal_code = props.animal.animal_code;
    animalForm.label = props.animal.label ?? '';
    animalForm.estimated_weight_kg = props.animal.estimated_weight_kg !== null ? String(props.animal.estimated_weight_kg) : '';
    animalForm.price_amount = props.animal.price_amount !== null ? String(props.animal.price_amount) : '';
    animalForm.slaughter_date = dateInputValue(props.animal.slaughter_date);
    animalForm.status = props.animal.status;
    animalForm.notes = props.animal.notes ?? '';
    showEditAnimalModal.value = true;
};

const submitUpdateAnimal = () => {
    animalForm.put(`/qurban/${props.animal.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            showEditAnimalModal.value = false;
        },
    });
};

const deleteAnimal = () => {
    if (!window.confirm(`Arsipkan hewan qurban ${props.animal.animal_code}? Data peserta tetap aman di dalam arsip.`)) {
        return;
    }
    router.delete(`/qurban/${props.animal.id}`);
};

// --- Participant Modal (Add & Edit) ---
const showParticipantModal = ref(false);
const editingParticipant = ref<ParticipantItem | null>(null);

const participantForm = useForm({
    participant_name: '',
    on_behalf_of: '',
    phone: '',
    address: '',
    share_count: 1,
    payment_amount: '',
    payment_status: 'unpaid',
    show_on_board: true,
    hide_address_on_board: false,
    notes: '',
});

const participantFormError = computed(
    () => (participantForm.errors as Record<string, string | undefined>).participant,
);

const maxShareForModal = computed(() => {
    const base = editingParticipant.value
        ? props.sharesRemaining + editingParticipant.value.share_count
        : props.sharesRemaining;
    return Math.max(1, Math.min(props.animal.max_shares, base));
});

const openAddParticipant = () => {
    editingParticipant.value = null;
    participantForm.clearErrors();
    participantForm.participant_name = '';
    participantForm.on_behalf_of = '';
    participantForm.phone = '';
    participantForm.address = '';
    participantForm.share_count = 1;
    participantForm.payment_amount = '';
    participantForm.payment_status = 'unpaid';
    participantForm.show_on_board = true;
    participantForm.hide_address_on_board = false;
    participantForm.notes = '';
    showParticipantModal.value = true;
};

const openEditParticipant = (p: ParticipantItem) => {
    editingParticipant.value = p;
    participantForm.clearErrors();
    participantForm.participant_name = p.participant_name;
    participantForm.on_behalf_of = p.on_behalf_of ?? '';
    participantForm.phone = p.phone;
    participantForm.address = p.address;
    participantForm.share_count = p.share_count;
    participantForm.payment_amount = p.payment_amount !== null ? String(p.payment_amount) : '';
    participantForm.payment_status = p.payment_status;
    participantForm.show_on_board = Boolean(p.show_on_board);
    participantForm.hide_address_on_board = Boolean(p.hide_address_on_board);
    participantForm.notes = p.notes ?? '';
    showParticipantModal.value = true;
};

const submitParticipant = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showParticipantModal.value = false;
        },
    };

    if (editingParticipant.value) {
        participantForm.put(`/qurban/${props.animal.id}/peserta/${editingParticipant.value.id}`, options);
    } else {
        participantForm.post(`/qurban/${props.animal.id}/peserta`, options);
    }
};

const deleteParticipant = (p: ParticipantItem) => {
    if (!window.confirm(`Hapus ${p.participant_name} (${p.share_count} bagian) dari hewan ${props.animal.animal_code}?`)) {
        return;
    }
    router.delete(`/qurban/${props.animal.id}/peserta/${p.id}`, {
        preserveScroll: true,
    });
};

// --- Move Participant Modal (e.g. Kambing/Domba -> Slot Sapi) ---
const showMoveModal = ref(false);
const movingParticipant = ref<ParticipantItem | null>(null);

const moveForm = useForm({
    target_animal_id: '' as number | string,
    cancel_empty_source: false,
    note: '',
});

const moveFormError = computed(() => (moveForm.errors as Record<string, string | undefined>).move);

const willSourceBecomeEmpty = computed(
    () => Boolean(movingParticipant.value && props.animal.participants.length === 1),
);

const eligibleCowsCount = computed(() => {
    if (!movingParticipant.value) return 0;
    const needed = movingParticipant.value.share_count;
    return cowMoveOptions.value.filter((cow) => cow.remaining_slots >= needed).length;
});

const openMoveModal = (p: ParticipantItem) => {
    movingParticipant.value = p;
    moveForm.clearErrors();
    const firstFit = cowMoveOptions.value.find((cow) => cow.remaining_slots >= p.share_count);
    moveForm.target_animal_id = firstFit ? firstFit.id : '';
    moveForm.cancel_empty_source = false;
    moveForm.note = '';
    showMoveModal.value = true;
};

const submitMove = () => {
    if (!movingParticipant.value || !moveForm.target_animal_id) return;

    moveForm.post(`/qurban/${props.animal.id}/peserta/${movingParticipant.value.id}/pindah`, {
        preserveScroll: true,
        onSuccess: () => {
            showMoveModal.value = false;
            movingParticipant.value = null;
        },
    });
};
</script>

<template>
    <StaffLayout :title="`Detail Qurban — ${animal.animal_code}`">
        <Head :title="`${animal.animal_code} — Kelola Qurban`" />

        <div class="space-y-5">
            <Link
                :href="`/qurban?period_id=${animal.period_id}`"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#57534E] hover:text-[#065F46]"
            >
                <ArrowLeft class="h-3.5 w-3.5" />
                Kembali ke Daftar Qurban
            </Link>

            <!-- Animal Summary Card -->
            <section class="space-y-4 rounded-2xl border border-[#E7E5E4] bg-white p-5">
                <div class="flex flex-col justify-between gap-3 border-b border-[#E7E5E4] pb-4 sm:flex-row sm:items-start">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-2xl font-extrabold tracking-tight text-[#1C1917] tabular-nums">
                                {{ animal.animal_code }}
                            </h2>
                            <span class="rounded-full border border-[#E7E5E4] bg-[#F5F5F4] px-2.5 py-0.5 text-xs font-bold text-[#1C1917]">
                                {{ animal.variant_name || qurbanAnimalTypeLabel(animal.animal_type) }}
                            </span>
                            <span
                                v-if="animal.variant_name && animal.variant_name.toLowerCase() !== qurbanAnimalTypeLabel(animal.animal_type).toLowerCase()"
                                class="rounded-full border border-[#E7E5E4] bg-white px-2.5 py-0.5 text-[11px] font-semibold text-[#57534E]"
                            >
                                {{ qurbanAnimalTypeLabel(animal.animal_type) }}
                            </span>
                            <span
                                class="rounded-full border px-2.5 py-0.5 text-xs font-bold"
                                :class="qurbanAnimalStatusClass(animal.status)"
                            >
                                {{ qurbanAnimalStatusLabel(animal.status) }}
                            </span>
                        </div>
                        <p v-if="animal.label" class="text-sm font-medium text-[#57534E]">{{ animal.label }}</p>
                        <p class="text-xs text-[#78716C]">
                            Periode: <strong>{{ animal.period?.name || '-' }}</strong>
                            <template v-if="animal.creator"> • Dicatat oleh {{ animal.creator.name }}</template>
                        </p>
                    </div>

                    <div v-if="canUpdate || canDelete" class="flex flex-wrap gap-2">
                        <button
                            v-if="canUpdate"
                            type="button"
                            class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#E7E5E4] bg-white px-3.5 text-xs font-bold text-[#1C1917] hover:border-[#065F46]/40 hover:text-[#065F46]"
                            @click="openEditAnimal"
                        >
                            <Pencil class="h-3.5 w-3.5" />
                            Edit Hewan
                        </button>
                        <button
                            v-if="canDelete"
                            type="button"
                            class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3.5 text-xs font-bold text-[#B91C1C]"
                            @click="deleteAnimal"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                            Arsipkan
                        </button>
                    </div>
                </div>

                <!-- Mini KPI Grid -->
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <div class="rounded-xl bg-[#FAFAF9] p-3.5">
                        <p class="text-[11px] font-bold text-[#78716C] uppercase">Slot Terisi</p>
                        <p class="mt-1 text-lg font-extrabold text-[#1C1917] tabular-nums">
                            {{ sharesUsed }} / {{ animal.max_shares }} bagian
                        </p>
                    </div>
                    <div class="rounded-xl bg-[#FAFAF9] p-3.5">
                        <p class="text-[11px] font-bold text-[#78716C] uppercase">Sisa Slot</p>
                        <p
                            class="mt-1 text-lg font-extrabold tabular-nums"
                            :class="sharesRemaining === 0 ? 'text-[#065F46]' : 'text-[#B45309]'"
                        >
                            {{ sharesRemaining }} bagian
                        </p>
                    </div>
                    <div class="rounded-xl bg-[#FAFAF9] p-3.5">
                        <p class="text-[11px] font-bold text-[#78716C] uppercase">Perkiraan Bobot</p>
                        <p class="mt-1 text-lg font-extrabold text-[#1C1917] tabular-nums">
                            {{ animal.estimated_weight_kg !== null ? formatKg(animal.estimated_weight_kg) : '-' }}
                        </p>
                    </div>
                    <div class="rounded-xl bg-[#FAFAF9] p-3.5">
                        <p class="text-[11px] font-bold text-[#78716C] uppercase">Harga (Privat)</p>
                        <p class="mt-1 text-lg font-extrabold text-[#1C1917] tabular-nums">
                            {{ animal.price_amount !== null ? formatRupiah(animal.price_amount) : '-' }}
                        </p>
                    </div>
                    <div class="rounded-xl bg-[#FAFAF9] p-3.5">
                        <p class="text-[11px] font-bold text-[#78716C] uppercase">Tanggal Sembelih</p>
                        <p class="mt-1 text-lg font-extrabold text-[#1C1917] tabular-nums">
                            {{ formatDate(animal.slaughter_date) }}
                        </p>
                    </div>
                </div>

                <div class="h-2 w-full overflow-hidden rounded-full bg-[#F5F5F4]">
                    <div
                        class="h-full rounded-full transition-all"
                        :class="sharesRemaining === 0 ? 'bg-[#059669]' : 'bg-[#D97706]'"
                        :style="{ width: `${progressPercent}%` }"
                    />
                </div>

                <div v-if="animal.notes" class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-xs text-[#57534E]">
                    <strong class="text-[#1C1917]">Catatan Internal:</strong> {{ animal.notes }}
                </div>
            </section>

            <!-- Participants Section -->
            <section class="overflow-hidden rounded-2xl border border-[#E7E5E4] bg-white">
                <div class="flex flex-col justify-between gap-3 border-b border-[#E7E5E4] px-5 py-4 sm:flex-row sm:items-center">
                    <div>
                        <h3 class="text-base font-extrabold text-[#1C1917]">
                            Daftar Shohibul Qurban ({{ animal.participants.length }})
                        </h3>
                        <p class="text-xs text-[#57534E]">
                            Nomor WA, nominal pembayaran, status bayar, dan catatan bersifat privat pengurus.
                        </p>
                    </div>

                    <button
                        v-if="canManageParticipants"
                        type="button"
                        :disabled="sharesRemaining === 0 || animal.status === 'cancelled'"
                        class="btn-emerald inline-flex min-h-9 w-fit items-center gap-1.5 rounded-xl px-4 text-xs font-bold disabled:opacity-50"
                        @click="openAddParticipant"
                    >
                        <UserPlus class="h-4 w-4" />
                        Tambah Peserta
                    </button>
                </div>

                <div
                    v-if="animal.status === 'cancelled'"
                    class="border-b border-[#FECACA] bg-[#FEF2F2] px-5 py-2.5 text-xs font-medium text-[#B91C1C]"
                >
                    Hewan ini berstatus dibatalkan sehingga tidak dapat menerima peserta baru.
                </div>

                <div v-if="animal.participants.length === 0" class="px-5 py-12 text-center">
                    <p class="text-sm font-semibold text-[#57534E]">Belum ada shohibul qurban tercatat pada hewan ini.</p>
                </div>

                <!-- Desktop Table -->
                <div v-else class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-[#E7E5E4] bg-[#FAFAF9] text-xs font-bold text-[#57534E] uppercase">
                            <tr>
                                <th class="px-5 py-3">Shohibul Qurban</th>
                                <th class="px-4 py-3">Kontak &amp; Alamat (Privat)</th>
                                <th class="px-4 py-3">Bagian</th>
                                <th class="px-4 py-3">Pembayaran</th>
                                <th class="px-4 py-3">Privasi Publik</th>
                                <th v-if="canManageParticipants" class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7E5E4]">
                            <tr v-for="p in animal.participants" :key="p.id" class="hover:bg-[#FAFAF9]/70">
                                <td class="px-5 py-3.5 align-top">
                                    <p class="font-bold text-[#1C1917]">{{ p.participant_name }}</p>
                                    <p v-if="p.on_behalf_of" class="text-xs text-[#57534E]">a.n. {{ p.on_behalf_of }}</p>
                                    <p v-if="p.notes" class="mt-1 text-[11px] text-[#78716C] italic">{{ p.notes }}</p>
                                </td>
                                <td class="px-4 py-3.5 align-top text-xs text-[#57534E]">
                                    <p class="flex items-center gap-1 font-semibold text-[#1C1917] tabular-nums">
                                        <Phone class="h-3 w-3 shrink-0 text-[#065F46]" />
                                        {{ p.phone }}
                                    </p>
                                    <p class="mt-0.5 flex items-start gap-1">
                                        <MapPin class="mt-0.5 h-3 w-3 shrink-0 text-[#78716C]" />
                                        <span>{{ p.address }}</span>
                                    </p>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <span class="rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-0.5 text-xs font-bold text-[#065F46] tabular-nums">
                                        {{ p.share_count }} bag.
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <p class="text-xs font-bold text-[#1C1917] tabular-nums">
                                        {{ p.payment_amount !== null ? formatRupiah(p.payment_amount) : '-' }}
                                    </p>
                                    <span
                                        class="mt-1 inline-flex rounded-full border px-2 py-0.5 text-[10px] font-bold"
                                        :class="qurbanPaymentStatusClass(p.payment_status)"
                                    >
                                        {{ qurbanPaymentStatusLabel(p.payment_status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 align-top text-[11px]">
                                    <div class="flex flex-col gap-1">
                                        <span
                                            class="inline-flex w-fit items-center gap-1 rounded-full px-2 py-0.5 font-semibold"
                                            :class="p.show_on_board ? 'bg-[#ECFDF5] text-[#065F46]' : 'bg-[#F5F5F4] text-[#57534E]'"
                                        >
                                            <Eye v-if="p.show_on_board" class="h-3 w-3" />
                                            <EyeOff v-else class="h-3 w-3" />
                                            {{ p.show_on_board ? 'Nama Tampil' : 'Hamba Allah' }}
                                        </span>
                                        <span
                                            v-if="p.show_on_board"
                                            class="inline-flex w-fit rounded-full px-2 py-0.5 font-semibold"
                                            :class="!p.hide_address_on_board ? 'bg-[#ECFDF5] text-[#065F46]' : 'bg-[#F5F5F4] text-[#57534E]'"
                                        >
                                            {{ p.hide_address_on_board ? 'Alamat Disembunyikan' : 'Alamat Tampil' }}
                                        </span>
                                    </div>
                                </td>
                                <td v-if="canManageParticipants" class="px-5 py-3.5 text-right align-top">
                                    <div class="inline-flex gap-1.5">
                                        <button
                                            v-if="canShowMoveButton"
                                            type="button"
                                            class="rounded-lg border border-[#FDE68A] bg-[#FFFBEB] p-1.5 text-[#B45309] hover:bg-[#FEF3C7]"
                                            title="Pindahkan peserta ke slot sapi"
                                            aria-label="Pindahkan peserta ke slot sapi"
                                            @click="openMoveModal(p)"
                                        >
                                            <ArrowRightLeft class="h-3.5 w-3.5" />
                                        </button>
                                        <button
                                            type="button"
                                            class="rounded-lg border border-[#E7E5E4] bg-white p-1.5 text-[#57534E] hover:text-[#065F46]"
                                            aria-label="Edit peserta"
                                            @click="openEditParticipant(p)"
                                        >
                                            <Pencil class="h-3.5 w-3.5" />
                                        </button>
                                        <button
                                            type="button"
                                            class="rounded-lg border border-[#FECACA] bg-[#FEF2F2] p-1.5 text-[#B91C1C]"
                                            aria-label="Hapus peserta"
                                            @click="deleteParticipant(p)"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Cards -->
                <div v-if="animal.participants.length > 0" class="divide-y divide-[#E7E5E4] md:hidden">
                    <div v-for="p in animal.participants" :key="p.id" class="space-y-2.5 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-bold text-[#1C1917]">{{ p.participant_name }}</p>
                                <p v-if="p.on_behalf_of" class="text-xs text-[#57534E]">a.n. {{ p.on_behalf_of }}</p>
                            </div>
                            <span class="shrink-0 rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-0.5 text-xs font-bold text-[#065F46] tabular-nums">
                                {{ p.share_count }} bag.
                            </span>
                        </div>
                        <div class="space-y-0.5 text-xs text-[#57534E]">
                            <p class="font-semibold text-[#1C1917] tabular-nums">{{ p.phone }}</p>
                            <p>{{ p.address }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                class="rounded-full border px-2 py-0.5 text-[10px] font-bold"
                                :class="qurbanPaymentStatusClass(p.payment_status)"
                            >
                                {{ qurbanPaymentStatusLabel(p.payment_status) }}
                            </span>
                            <span v-if="p.payment_amount !== null" class="text-xs font-bold text-[#1C1917] tabular-nums">
                                {{ formatRupiah(p.payment_amount) }}
                            </span>
                            <span class="rounded-full bg-[#F5F5F4] px-2 py-0.5 text-[10px] font-semibold text-[#57534E]">
                                {{ p.show_on_board ? (p.hide_address_on_board ? 'Nama tampil • Alamat sembunyi' : 'Nama & alamat tampil') : 'Hamba Allah' }}
                            </span>
                        </div>
                        <div v-if="canManageParticipants" class="flex flex-wrap gap-2 pt-1">
                            <button
                                v-if="canShowMoveButton"
                                type="button"
                                class="inline-flex min-h-8 items-center gap-1 rounded-lg border border-[#FDE68A] bg-[#FFFBEB] px-3 text-xs font-semibold text-[#B45309]"
                                @click="openMoveModal(p)"
                            >
                                <ArrowRightLeft class="h-3 w-3" /> Pindah ke Sapi
                            </button>
                            <button
                                type="button"
                                class="inline-flex min-h-8 items-center gap-1 rounded-lg border border-[#E7E5E4] bg-white px-3 text-xs font-semibold text-[#1C1917]"
                                @click="openEditParticipant(p)"
                            >
                                <Pencil class="h-3 w-3" /> Edit
                            </button>
                            <button
                                type="button"
                                class="inline-flex min-h-8 items-center gap-1 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-3 text-xs font-semibold text-[#B91C1C]"
                                @click="deleteParticipant(p)"
                            >
                                <Trash2 class="h-3 w-3" /> Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Modal Edit Hewan -->
        <div v-if="showEditAnimalModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/45" @click="showEditAnimalModal = false" />
            <div class="relative z-10 max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-[#E7E5E4] bg-white p-5 shadow-xl">
                <div class="mb-4 flex items-center justify-between border-b border-[#E7E5E4] pb-3">
                    <h3 class="text-base font-extrabold text-[#1C1917]">Edit Hewan {{ animal.animal_code }}</h3>
                    <button type="button" class="rounded-lg p-1 text-[#57534E]" @click="showEditAnimalModal = false">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form class="space-y-3.5" @submit.prevent="submitUpdateAnimal">
                    <div v-if="animalFormError" class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-3 text-xs font-medium text-[#B91C1C]">
                        {{ animalFormError }}
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Jenis Hewan *</label>
                            <select v-model="animalForm.animal_type" required class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm">
                                <option v-for="t in animalTypes" :key="t.value" :value="t.value">
                                    {{ t.label }} (maks {{ t.max_shares }} bagian)
                                </option>
                            </select>
                            <p v-if="animalForm.errors.animal_type" class="mt-1 text-xs text-[#B91C1C]">{{ animalForm.errors.animal_type }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Kode Hewan *</label>
                            <input
                                v-model="animalForm.animal_code"
                                type="text"
                                maxlength="40"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm uppercase"
                            />
                            <p v-if="animalForm.errors.animal_code" class="mt-1 text-xs text-[#B91C1C]">{{ animalForm.errors.animal_code }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Label</label>
                        <input
                            v-model="animalForm.label"
                            type="text"
                            maxlength="120"
                            class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                        />
                        <p v-if="animalForm.errors.label" class="mt-1 text-xs text-[#B91C1C]">{{ animalForm.errors.label }}</p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Perkiraan Bobot (kg)</label>
                            <input
                                v-model="animalForm.estimated_weight_kg"
                                type="number"
                                step="0.01"
                                min="1"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Harga Hewan (Rp • Privat)</label>
                            <input
                                v-model="animalForm.price_amount"
                                type="number"
                                min="0"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums"
                            />
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Tanggal Sembelih</label>
                            <input
                                v-model="animalForm.slaughter_date"
                                type="date"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Status *</label>
                            <select v-model="animalForm.status" required class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm">
                                <option v-for="s in animalStatuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Catatan Internal</label>
                        <textarea
                            v-model="animalForm.notes"
                            rows="2"
                            class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm"
                        />
                    </div>

                    <div class="flex justify-end gap-2 border-t border-[#E7E5E4] pt-4">
                        <button
                            type="button"
                            class="min-h-10 rounded-xl border border-[#E7E5E4] bg-white px-4 text-xs font-semibold text-[#57534E]"
                            @click="showEditAnimalModal = false"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="animalForm.processing"
                            class="btn-emerald min-h-10 rounded-xl px-5 text-xs font-bold disabled:opacity-60"
                        >
                            {{ animalForm.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tambah / Edit Peserta -->
        <div v-if="showParticipantModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/45" @click="showParticipantModal = false" />
            <div class="relative z-10 max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-[#E7E5E4] bg-white p-5 shadow-xl">
                <div class="mb-4 flex items-center justify-between border-b border-[#E7E5E4] pb-3">
                    <h3 class="text-base font-extrabold text-[#1C1917]">
                        {{ editingParticipant ? 'Edit Shohibul Qurban' : 'Tambah Shohibul Qurban' }}
                    </h3>
                    <button type="button" class="rounded-lg p-1 text-[#57534E]" @click="showParticipantModal = false">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form class="space-y-3.5" @submit.prevent="submitParticipant">
                    <div v-if="participantFormError" class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-3 text-xs font-medium text-[#B91C1C]">
                        {{ participantFormError }}
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Nama Shohibul Qurban *</label>
                        <input
                            v-model="participantForm.participant_name"
                            type="text"
                            required
                            maxlength="150"
                            placeholder="Nama lengkap pekurban"
                            class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                        />
                        <p v-if="participantForm.errors.participant_name" class="mt-1 text-xs text-[#B91C1C]">{{ participantForm.errors.participant_name }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Atas Nama / Bin / Binti (opsional)</label>
                        <input
                            v-model="participantForm.on_behalf_of"
                            type="text"
                            maxlength="200"
                            placeholder="Contoh: Bpk. Fulan bin Fulan sekeluarga"
                            class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm"
                        />
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">No. WhatsApp / HP * (Privat)</label>
                            <input
                                v-model="participantForm.phone"
                                type="text"
                                required
                                maxlength="30"
                                placeholder="0812xxxxxxxx"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums"
                            />
                            <p v-if="participantForm.errors.phone" class="mt-1 text-xs text-[#B91C1C]">{{ participantForm.errors.phone }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">
                                Jumlah Bagian * (maks {{ maxShareForModal }})
                            </label>
                            <input
                                v-model.number="participantForm.share_count"
                                type="number"
                                required
                                min="1"
                                :max="maxShareForModal"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums"
                            />
                            <p v-if="participantForm.errors.share_count" class="mt-1 text-xs text-[#B91C1C]">{{ participantForm.errors.share_count }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Alamat *</label>
                        <textarea
                            v-model="participantForm.address"
                            required
                            rows="2"
                            maxlength="500"
                            placeholder="Alamat lengkap / RT RW"
                            class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm"
                        />
                        <p v-if="participantForm.errors.address" class="mt-1 text-xs text-[#B91C1C]">{{ participantForm.errors.address }}</p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Nominal Bayar (Rp • Privat)</label>
                            <input
                                v-model="participantForm.payment_amount"
                                type="number"
                                min="0"
                                class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm tabular-nums"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#57534E]">Status Pembayaran *</label>
                            <select v-model="participantForm.payment_status" required class="min-h-10 w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] px-3 text-sm">
                                <option v-for="ps in paymentStatuses" :key="ps.value" :value="ps.value">{{ ps.label }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-2 rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5">
                        <p class="text-[11px] font-bold tracking-wider text-[#78716C] uppercase">Pengaturan Privasi Publik</p>
                        <label class="flex cursor-pointer items-start gap-2.5">
                            <input v-model="participantForm.show_on_board" type="checkbox" class="mt-0.5 h-4 w-4 rounded accent-[#065F46]" />
                            <span class="text-xs text-[#1C1917]">
                                <strong>Tampilkan nama di papan publik</strong>
                                <span class="block text-[11px] text-[#57534E]">Jika tidak dicentang, tampil sebagai "Hamba Allah" (alamat otomatis ikut disembunyikan).</span>
                            </span>
                        </label>
                        <label
                            class="flex cursor-pointer items-start gap-2.5"
                            :class="{ 'opacity-50': !participantForm.show_on_board }"
                        >
                            <input
                                v-model="participantForm.hide_address_on_board"
                                type="checkbox"
                                :disabled="!participantForm.show_on_board"
                                class="mt-0.5 h-4 w-4 rounded accent-[#065F46]"
                            />
                            <span class="text-xs text-[#1C1917]">
                                <strong>Sembunyikan alamat di papan publik</strong>
                                <span class="block text-[11px] text-[#57534E]">Hanya nama yang tampil, tanpa alamat RT/RW.</span>
                            </span>
                        </label>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Catatan Internal (Privat)</label>
                        <textarea
                            v-model="participantForm.notes"
                            rows="2"
                            maxlength="1000"
                            class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm"
                        />
                    </div>

                    <div class="flex justify-end gap-2 border-t border-[#E7E5E4] pt-4">
                        <button
                            type="button"
                            class="min-h-10 rounded-xl border border-[#E7E5E4] bg-white px-4 text-xs font-semibold text-[#57534E]"
                            @click="showParticipantModal = false"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="participantForm.processing"
                            class="btn-emerald min-h-10 rounded-xl px-5 text-xs font-bold disabled:opacity-60"
                        >
                            {{ participantForm.processing ? 'Menyimpan...' : editingParticipant ? 'Simpan Perubahan' : 'Simpan Peserta' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Pindah Peserta ke Slot Sapi -->
        <div v-if="showMoveModal && movingParticipant" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/45" @click="showMoveModal = false" />
            <div class="relative z-10 max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-[#E7E5E4] bg-white p-5 shadow-xl">
                <div class="mb-4 flex items-center justify-between border-b border-[#E7E5E4] pb-3">
                    <div>
                        <h3 class="text-base font-extrabold text-[#1C1917]">Pindahkan Peserta ke Slot Sapi</h3>
                        <p class="text-xs text-[#57534E]">
                            Dari <strong>{{ animal.animal_code }}</strong> ({{ animal.variant_name || qurbanAnimalTypeLabel(animal.animal_type) }})
                        </p>
                    </div>
                    <button type="button" class="rounded-lg p-1 text-[#57534E]" @click="showMoveModal = false">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form class="space-y-4" @submit.prevent="submitMove">
                    <div v-if="moveFormError" class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-3 text-xs font-medium text-[#B91C1C]">
                        {{ moveFormError }}
                    </div>

                    <div class="rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3.5 text-xs">
                        <p class="font-bold text-[#1C1917]">{{ movingParticipant.participant_name }}</p>
                        <p v-if="movingParticipant.on_behalf_of" class="text-[#57534E]">
                            a.n. {{ movingParticipant.on_behalf_of }}
                        </p>
                        <p class="mt-1 text-[#57534E] tabular-nums">
                            Memindahkan <strong>{{ movingParticipant.share_count }} bagian</strong>
                            <template v-if="movingParticipant.payment_amount !== null">
                                • Tercatat bayar {{ formatRupiah(movingParticipant.payment_amount) }}
                            </template>
                        </p>
                    </div>

                    <div v-if="eligibleCowsCount === 0" class="rounded-xl border border-[#FDE68A] bg-[#FFFBEB] p-3 text-xs text-[#B45309]">
                        Belum ada sapi patungan yang memiliki sisa minimal {{ movingParticipant.share_count }} slot untuk peserta ini.
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[#57534E]">Pilih Sapi Tujuan *</label>
                        <div class="max-h-56 space-y-2 overflow-y-auto pr-1">
                            <label
                                v-for="cow in cowMoveOptions"
                                :key="cow.id"
                                class="flex cursor-pointer items-start justify-between gap-2 rounded-xl border p-3 text-xs transition"
                                :class="[
                                    cow.remaining_slots < movingParticipant.share_count
                                        ? 'cursor-not-allowed border-[#E7E5E4] bg-[#F5F5F4] opacity-60'
                                        : moveForm.target_animal_id === cow.id
                                          ? 'border-[#065F46] bg-[#ECFDF5]'
                                          : 'border-[#E7E5E4] bg-white hover:border-[#065F46]/40',
                                ]"
                            >
                                <div class="flex items-start gap-2.5">
                                    <input
                                        v-model="moveForm.target_animal_id"
                                        type="radio"
                                        :value="cow.id"
                                        :disabled="cow.remaining_slots < movingParticipant.share_count"
                                        class="mt-0.5 h-4 w-4 accent-[#065F46]"
                                    />
                                    <div>
                                        <p class="font-extrabold text-[#1C1917] tabular-nums">
                                            {{ cow.animal_code }}
                                            <span class="font-semibold text-[#065F46]">• {{ cow.variant_name }}</span>
                                        </p>
                                        <p v-if="cow.label" class="text-[11px] text-[#57534E]">{{ cow.label }}</p>
                                        <p class="mt-0.5 text-[11px] text-[#78716C] tabular-nums">
                                            Terisi {{ cow.shares_used }} / {{ cow.max_shares }} bagian
                                        </p>
                                    </div>
                                </div>
                                <span
                                    class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold tabular-nums"
                                    :class="
                                        cow.remaining_slots < movingParticipant.share_count
                                            ? 'bg-[#E7E5E4] text-[#78716C]'
                                            : 'border border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]'
                                    "
                                >
                                    {{
                                        cow.remaining_slots < movingParticipant.share_count
                                            ? 'Slot kurang'
                                            : `Sisa ${cow.remaining_slots}`
                                    }}
                                </span>
                            </label>
                        </div>
                        <p v-if="moveForm.errors.target_animal_id" class="mt-1 text-xs text-[#B91C1C]">
                            {{ moveForm.errors.target_animal_id }}
                        </p>
                    </div>

                    <div
                        v-if="willSourceBecomeEmpty"
                        class="space-y-2 rounded-xl border border-[#FDE68A] bg-[#FFFBEB] p-3.5"
                    >
                        <p class="flex items-center gap-1.5 text-xs font-bold text-[#B45309]">
                            <AlertTriangle class="h-4 w-4 shrink-0" />
                            Hewan asal {{ animal.animal_code }} akan kosong tanpa peserta
                        </p>
                        <label class="flex cursor-pointer items-start gap-2.5 text-xs text-[#1C1917]">
                            <input
                                v-model="moveForm.cancel_empty_source"
                                type="checkbox"
                                class="mt-0.5 h-4 w-4 rounded accent-[#065F46]"
                            />
                            <span>
                                Otomatis tandai hewan asal <strong>{{ animal.animal_code }}</strong> sebagai <strong>Dibatalkan</strong>.
                            </span>
                        </label>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#57534E]">Catatan Perpindahan (opsional)</label>
                        <textarea
                            v-model="moveForm.note"
                            rows="2"
                            maxlength="300"
                            placeholder="Contoh: Atas persetujuan jamaah, dialihkan dari kambing ke slot sapi kurang 1."
                            class="w-full rounded-xl border border-[#E7E5E4] bg-[#FAFAF9] p-3 text-sm"
                        />
                        <p v-if="moveForm.errors.note" class="mt-1 text-xs text-[#B91C1C]">{{ moveForm.errors.note }}</p>
                    </div>

                    <p class="text-[11px] text-[#78716C]">
                        Setelah dipindahkan, silakan periksa kembali nominal bayar &amp; status bayar peserta di halaman sapi tujuan bila ada selisih biaya.
                    </p>

                    <div class="flex justify-end gap-2 border-t border-[#E7E5E4] pt-4">
                        <button
                            type="button"
                            class="min-h-10 rounded-xl border border-[#E7E5E4] bg-white px-4 text-xs font-semibold text-[#57534E]"
                            @click="showMoveModal = false"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="moveForm.processing || !moveForm.target_animal_id || eligibleCowsCount === 0"
                            class="btn-emerald min-h-10 rounded-xl px-5 text-xs font-bold disabled:opacity-50"
                        >
                            {{ moveForm.processing ? 'Memindahkan...' : 'Pindahkan Peserta' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </StaffLayout>
</template>